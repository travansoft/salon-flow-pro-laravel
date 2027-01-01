<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class PlatformAdmin extends Authenticatable
{
    use HasFactory, Notifiable;

    public const RoleAdmin = 'admin';

    public const RoleOperations = 'operations';

    public const RoleLabels = [
        self::RoleAdmin => 'Full admin',
        self::RoleOperations => 'Operations (marketing and trial extensions)',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => self::RoleAdmin,
    ];

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function isOperations(): bool
    {
        return $this->role === self::RoleOperations;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
