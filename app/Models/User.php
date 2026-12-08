<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model Entity User
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Membuat instance User dari associative array (PDO row)
     */
    public static function fromArray(array $data): self
    {
        $user = new self();
        $user->id = isset($data['id']) ? (int)$data['id'] : null;
        $user->name = (string)($data['name'] ?? '');
        $user->email = (string)($data['email'] ?? '');
        $user->password = (string)($data['password'] ?? '');
        $user->role = (string)($data['role'] ?? 'user');
        $user->created_at = $data['created_at'] ?? null;
        $user->updated_at = $data['updated_at'] ?? null;

        return $user;
    }

    /**
     * Konversi data aman user (tanpa password) ke array
     */
    public function toSafeArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role ?? 'user',
            'created_at' => $this->created_at,
        ];
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? 'user') === 'admin';
    }
}
