<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    protected static function booted(): void
    {
        // 新建内置角色时自动带上默认权限；自定义角色留空，由管理员自行勾选。
        static::created(function (Role $role) {
            $ids = Permission::defaultsFor($role->slug);

            if ($ids !== []) {
                $role->permissions()->syncWithoutDetaching($ids);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** 内置角色不允许删除或改标识，避免代码里的判断失效。 */
    public function isBuiltIn(): bool
    {
        return in_array($this->slug, ['admin', 'editor'], true);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->slug === 'admin') {
            return true;
        }

        return $this->permissions->contains('key', $key);
    }
}