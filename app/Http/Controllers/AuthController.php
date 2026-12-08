<?php

namespace App\Http\Controllers;

use App\Core\JwtHelper;
use App\Repositories\UserRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/**
 * AuthController - Menangani autentikasi JWT untuk Web dan JSON API
 * (Login, Register, Logout, dan Profile /api/auth/me)
 */
class AuthController extends Controller
{
    private UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    /**
     * Menampilkan halaman form login web
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($this->hasValidSessionOrCookie($request)) {
            return redirect('/');
        }

        return view('auth.login', [
            'title' => 'Masuk ke Sistem - Kost Griya Mandiri',
            'old' => $request->session()->get('old_input', []),
        ]);
    }

    /**
     * Memproses login web & menyimpan JWT ke session + cookie HttpOnly
     */
    public function login(Request $request): RedirectResponse
    {
        $email = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');

        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($password === '') {
            $errors[] = 'Password wajib diisi.';
        }

        if (!empty($errors)) {
            return redirect('/login')
                ->with('flash_error', implode('<br>', $errors))
                ->with('old_input', ['email' => $email]);
        }

        $user = $this->userRepo->findByEmail($email);
        if (!$user || !password_verify($password, (string)$user['password'])) {
            return redirect('/login')
                ->with('flash_error', 'Email atau password salah.')
                ->with('old_input', ['email' => $email]);
        }

        $token = $this->issueTokenForUser($user);
        $safeUser = $this->sanitizeUser($user);

        $request->session()->regenerate();
        $request->session()->put('jwt_token', $token);
        $request->session()->put('auth_user', $safeUser);

        $cookieName = (string)config('jwt.cookie_name', 'jwt_token');
        $ttlMinutes = max(1, (int)ceil((int)config('jwt.ttl', 3600) / 60));

        return redirect('/')
            ->with('flash_success', 'Selamat datang kembali, <strong>' . htmlspecialchars($safeUser['name']) . '</strong>!')
            ->withCookie(cookie($cookieName, $token, $ttlMinutes, '/', null, false, true, false, 'Lax'));
    }

    /**
     * Menampilkan halaman form registrasi web
     */
    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($this->hasValidSessionOrCookie($request)) {
            return redirect('/');
        }

        return view('auth.register', [
            'title' => 'Daftar Akun Baru - Kost Griya Mandiri',
            'old' => $request->session()->get('old_input', []),
        ]);
    }

    /**
     * Memproses registrasi akun baru melalui web
     */
    public function register(Request $request): RedirectResponse
    {
        $name = trim((string)$request->input('name', ''));
        $email = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');
        $passwordConfirmation = (string)$request->input('password_confirmation', '');

        $errors = $this->validateRegistration($name, $email, $password, $passwordConfirmation, true);

        if (!empty($errors)) {
            return redirect('/register')
                ->with('flash_error', implode('<br>', $errors))
                ->with('old_input', ['name' => $name, 'email' => $email]);
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $this->userRepo->create($name, $email, $hashedPassword, 'user');

        return redirect('/login')
            ->with('flash_success', 'Registrasi akun berhasil. Silakan login menggunakan email dan password Anda.');
    }

    /**
     * Logout web: hapus token JWT di session dan cookie
     */
    public function logout(Request $request): RedirectResponse
    {
        $cookieName = (string)config('jwt.cookie_name', 'jwt_token');

        $request->session()->forget(['jwt_token', 'auth_user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('flash_success', 'Anda telah keluar dari sistem.')
            ->withCookie(Cookie::forget($cookieName));
    }

    /**
     * API Endpoint: POST /api/auth/login
     */
    public function apiLogin(Request $request): JsonResponse
    {
        $email = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');

        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($password === '') {
            $errors[] = 'Password wajib diisi.';
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi login gagal.',
                'errors' => $errors,
            ], 422);
        }

        $user = $this->userRepo->findByEmail($email);
        if (!$user || !password_verify($password, (string)$user['password'])) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $token = $this->issueTokenForUser($user);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int)config('jwt.ttl', 3600),
            'user' => $this->sanitizeUser($user),
        ], 200);
    }

    /**
     * API Endpoint: POST /api/auth/register
     */
    public function apiRegister(Request $request): JsonResponse
    {
        $name = trim((string)$request->input('name', ''));
        $email = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');
        $hasConfirmation = $request->has('password_confirmation');
        $passwordConfirmation = (string)$request->input('password_confirmation', '');

        $errors = $this->validateRegistration($name, $email, $password, $passwordConfirmation, $hasConfirmation);

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi registrasi gagal.',
                'errors' => $errors,
            ], 422);
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $userId = $this->userRepo->create($name, $email, $hashedPassword, 'user');
        $user = $this->userRepo->findById($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat akun pengguna.',
            ], 500);
        }

        $token = $this->issueTokenForUser($user);

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int)config('jwt.ttl', 3600),
            'user' => $this->sanitizeUser($user),
        ], 201);
    }

    /**
     * API Endpoint: GET /api/auth/me (Protected by AuthMiddleware:api)
     */
    public function apiMe(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');

        if (!is_array($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'user' => $this->sanitizeUser($user),
        ], 200);
    }

    private function issueTokenForUser(array $user): string
    {
        return JwtHelper::sign([
            'sub' => (int)$user['id'],
            'name' => (string)$user['name'],
            'email' => (string)$user['email'],
            'role' => (string)($user['role'] ?? 'user'),
        ]);
    }

    private function sanitizeUser(array $user): array
    {
        return [
            'id' => (int)$user['id'],
            'name' => (string)$user['name'],
            'email' => (string)$user['email'],
            'role' => (string)($user['role'] ?? 'user'),
            'created_at' => $user['created_at'] ?? null,
        ];
    }

    private function validateRegistration(
        string $name,
        string $email,
        string $password,
        string $passwordConfirmation,
        bool $requireConfirmation
    ): array {
        $errors = [];

        if ($name === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->userRepo->existsByEmail($email)) {
            $errors[] = 'Email sudah terdaftar, silakan gunakan email lain.';
        }

        if ($password === '' || strlen($password) < 6) {
            $errors[] = 'Password minimal terdiri dari 6 karakter.';
        } elseif ($requireConfirmation && $password !== $passwordConfirmation) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        return $errors;
    }

    private function hasValidSessionOrCookie(Request $request): bool
    {
        $cookieName = (string)config('jwt.cookie_name', 'jwt_token');
        $token = $request->session()->get('jwt_token');
        if (!is_string($token) || $token === '') {
            $token = $request->cookie($cookieName);
        }

        $payload = JwtHelper::verify(is_string($token) ? $token : null);
        if ($payload === null) {
            return false;
        }

        $userId = (int)($payload['sub'] ?? 0);
        return $userId > 0 && $this->userRepo->findById($userId) !== null;
    }
}
