<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $fillable = ['key', 'label', 'group', 'sort'];

    /** 内置角色的默认权限：admin 为全量，editor 沿用改造前实际能做的操作。 */
    public const DEFAULTS = [
        'admin' => '*',
        'editor' => [
            'articles.view', 'articles.create', 'articles.edit', 'articles.publish',
            'comments.moderate', 'tags.manage', 'collections.manage', 'media.manage',
        ],
    ];

    /** 给新建的内置角色补上默认权限，避免只建角色不给能力。 */
    public static function defaultsFor(string $slug): array
    {
        $keys = static::DEFAULTS[$slug] ?? [];

        if ($keys === '*') {
            return static::pluck('id')->all();
        }

        return static::whereIn('key', $keys)->pluck('id')->all();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** 按分组切好，方便模板直接渲染权限矩阵。 */
    public static function grouped(): array
    {
        $grouped = [];

        foreach (static::orderBy('sort')->orderBy('id')->get() as $permission) {
            $grouped[$permission->group][] = $permission;
        }

        return $grouped;
    }
}
