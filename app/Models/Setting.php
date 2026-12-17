<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** 默认值集中在这里，后台设置页和前台读取共用一份。 */
    public const DEFAULTS = [
        'site_name' => '新闻信息管理系统',
        'site_notice' => '',
        'home_per_page' => '6',
        'home_show_hero' => '1',
        'home_show_popular' => '1',
        'home_show_comments' => '1',
        'home_show_tags' => '1',
        'home_show_subscribe' => '1',
        'subscribe_enabled' => '1',
        'comment_require_approval' => '1',
    ];

    public static function get(string $key, ?string $default = null): string
    {
        $fallback = $default ?? (self::DEFAULTS[$key] ?? '');

        return (string) (self::query()->where('key', $key)->value('value') ?? $fallback);
    }

    public static function put(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function flag(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function allValues(): array
    {
        $values = self::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, $values);
    }
}
