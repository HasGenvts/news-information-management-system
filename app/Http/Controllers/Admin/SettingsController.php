<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** 可配置项：前台文案、首页模块开关、评论策略。 */
    private const FIELDS = [
        'site_name', 'site_notice', 'home_per_page',
        'home_show_hero', 'home_show_popular', 'home_show_comments', 'home_show_tags',
        'home_show_subscribe', 'subscribe_enabled', 'comment_require_approval',
    ];

    private const BOOLEAN_FIELDS = [
        'home_show_hero', 'home_show_popular', 'home_show_comments', 'home_show_tags',
        'home_show_subscribe', 'subscribe_enabled', 'comment_require_approval',
    ];

    public function index(): View
    {
        return view('admin.settings.index', [
            'values' => Setting::allValues(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'site_notice' => ['nullable', 'string', 'max:200'],
            'home_per_page' => ['required', 'integer', 'min:3', 'max:24'],
        ], [
            'site_name.required' => '站点名称不能为空。',
            'home_per_page.min' => '每页至少 3 篇。',
            'home_per_page.max' => '每页最多 24 篇。',
        ]);

        foreach (self::FIELDS as $key) {
            if (in_array($key, self::BOOLEAN_FIELDS, true)) {
                Setting::put($key, $request->boolean($key) ? '1' : '0');
                continue;
            }

            Setting::put($key, (string) $request->input($key, Setting::DEFAULTS[$key] ?? ''));
        }

        return back()->with('status', '站点设置已保存，前台立即生效。');
    }
}
