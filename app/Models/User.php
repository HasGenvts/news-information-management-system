<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_EDITOR = 'editor';

    protected $fillable = [
        'name', 'email', 'password', 'role_id', 'is_active',
        'last_login_at', 'last_login_ip', 'force_logout_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'force_logout_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function hasPermission(string $key): bool
    {
        return (bool) $this->role?->hasPermission($key);
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === self::ROLE_ADMIN;
    }

    public function isEditor(): bool
    {
        return $this->role?->slug === self::ROLE_EDITOR;
    }

    /**
     * 后台人员：超级管理员与栏目编辑都能进后台，权限差别在具体动作上。
     */
    public function isStaff(): bool
    {
        return in_array($this->role?->slug, [self::ROLE_ADMIN, self::ROLE_EDITOR], true);
    }
}