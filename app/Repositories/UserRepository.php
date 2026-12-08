<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Repository User - Menangani interaksi PDO tabel `users` untuk modul Autentikasi JWT
 */
class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? DB::connection()->getPdo();
    }

    /**
     * Mengambil data user berdasarkan ID (tanpa password untuk keamanan)
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /**
     * Mengambil data lengkap user berdasarkan email (termasuk hash password untuk verifikasi login)
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name, email, password, role, created_at FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /**
     * Memeriksa apakah email sudah terdaftar
     */
    public function existsByEmail(string $email): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Menyimpan user baru dan mengembalikan ID yang baru dibuat
     */
    public function create(string $name, string $email, string $hashedPassword, string $role = 'user'): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            INSERT INTO users (name, email, password, role, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $email, $hashedPassword, $role, $now, $now]);

        return (int)$this->db->lastInsertId();
    }
}
