<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = ['superadmin', 'admin', 'teknisi', 'user'];

    protected $fillable = ['username', 'name', 'role', 'password', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'must_change_password' => 'boolean'];
    }

    public function roleLabel(): string
    {
        return ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'teknisi' => 'Teknisi', 'user' => 'User'][$this->role] ?? $this->role;
    }
}
