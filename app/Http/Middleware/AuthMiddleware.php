<?php

namespace App\Http\Middleware;

use App\Core\JwtHelper;
use App\Models\User;
use App\Repositories\UserRepository;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * AuthMiddleware - Proteksi endpoint API (Bearer JWT -> 401 JSON)
 * dan proteksi halaman Web (Session/Cookie JWT -> redirect /login)
 */
class AuthMiddleware
{
    private UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    public function handle(Request $request, Closure $next, string $mode = 'web'): Response
    {
        if ($mode === 'api' || $request->is('api/*')) {
            return $this->handleApi($request, $next);
        }

        return $this->handleWeb($request, $next);
    }

    private function handleApi(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization')
            ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? null)
            ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);

        $token = JwtHelper::extractBearerToken(is_string($authHeader) ? $authHeader : null);

        if ($token === null) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Header Authorization Bearer token wajib disertakan.',
            ], 401);
        }

        $payload = JwtHelper::verify($token);
        if ($payload === null) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Token JWT tidak valid atau telah kedaluwarsa.',
            ], 401);
        }

        $userId = (int)($payload['sub'] ?? 0);
        $user = $userId > 0 ? $this->userRepo->findById($userId) : null;

        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Pengguna pemilik token tidak ditemukan.',
            ], 401);
        }

        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('auth_user', $user);
        $request->setUserResolver(static fn () => User::fromArray($user));

        return $next($request);
    }

    private function handleWeb(Request $request, Closure $next): Response
    {
        $cookieName = (string)config('jwt.cookie_name', 'jwt_token');

        $token = $request->session()->get('jwt_token');
        if (!is_string($token) || $token === '') {
            $token = $request->cookie($cookieName);
        }

        $payload = JwtHelper::verify(is_string($token) ? $token : null);
        if ($payload === null) {
            $request->session()->forget(['jwt_token', 'auth_user']);
            $request->session()->flash('flash_error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');

            return redirect('/login')->withCookie(Cookie::forget($cookieName));
        }

        $userId = (int)($payload['sub'] ?? 0);
        $user = $userId > 0 ? $this->userRepo->findById($userId) : null;

        if ($user === null) {
            $request->session()->forget(['jwt_token', 'auth_user']);
            $request->session()->flash('flash_error', 'Sesi akun tidak valid. Silakan login kembali.');

            return redirect('/login')->withCookie(Cookie::forget($cookieName));
        }

        $request->session()->put('jwt_token', $token);
        $request->session()->put('auth_user', $user);
        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('auth_user', $user);
        $request->setUserResolver(static fn () => User::fromArray($user));

        View::share('authUser', $user);

        return $next($request);
    }
}
