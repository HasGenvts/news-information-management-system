<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    /** 审计动作的中文名，页面和筛选都用这一份映射。 */
    public const LABELS = [
        'user.create' => '新建账号',
        'user.update' => '修改账号',
        'user.delete' => '删除账号',
        'user.enable' => '启用账号',
        'user.disable' => '停用账号',
        'user.force_logout' => '强制下线',
        'user.reset_link' => '生成重置密码链接',
        'user.password_set' => '用户自助设置密码',
        'role.create' => '新建角色',
        'role.update' => '修改角色',
        'role.delete' => '删除角色',
        'role.permissions' => '调整角色权限',
        'article.trash' => '文章移入回收站',
        'article.force_delete' => '彻底删除文章',
        'article.restore' => '恢复文章',
        'comment.delete' => '删除评论',
        'comment.force_delete' => '彻底删除评论',
        'settings.update' => '保存站点设置',
    ];

    public function index(Request $request): View
    {
        $action = (string) $request->query('action', '');
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        $logs = AuditLog::query()
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $keyword).'%';
                $query->where(function ($inner) use ($like) {
                    $inner->whereRaw("description LIKE ? ESCAPE '\\'", [$like])
                        ->orWhereRaw("actor_name LIKE ? ESCAPE '\\'", [$like]);
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'action' => $action,
            'keyword' => $keyword,
            'labels' => self::LABELS,
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
