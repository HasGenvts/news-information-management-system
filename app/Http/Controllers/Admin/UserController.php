<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class UserController extends Controller
{
    private const SORTABLE = ['name', 'email', 'created_at', 'last_login_at'];

    public function index(Request $request): View
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 60);
        $roleSlug = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $sort = (string) $request->query('sort', 'id');
        $direction = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        if (! in_array($sort, self::SORTABLE, true)) {
            $sort = 'id';
        }

        $users = User::with('role')
            ->when($keyword !== '', fn ($query) => LikeSearch::apply($query, ['name', 'email'], $keyword))
            ->when($roleSlug !== '', fn ($query) => $query->whereHas('role', fn ($q) => $q->where('slug', $roleSlug)))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy($sort, $direction)
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(),
            'keyword' => $keyword,
            'roleSlug' => $roleSlug,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'counts' => [
                'all' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
            ],
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => strtolower($request->validated('email')),
            'password' => $request->validated('password'),
            'role_id' => $request->validated('role_id'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('user.create', $user, '新建账号 '.$user->email);

        return back()->with('status', '账号已创建。可以用「重置密码链接」把初始密码交给对方。');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->name = $request->validated('name');
        $user->email = strtolower($request->validated('email'));
        $user->role_id = $request->validated('role_id');
        $user->is_active = $request->boolean('is_active');

        // 密码留空表示不改，改则走 hashed 类型自动哈希。
        if (filled($request->validated('password'))) {
            $user->password = $request->validated('password');
        }

        $user->save();

        AuditLog::record('user.update', $user, '修改账号 '.$user->email.'（角色 / 状态 / 密码）');

        return back()->with('status', '账号已更新。');
    }

    /** 列表里直接启用 / 停用，不必进表单。 */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => '不能停用自己的账号。']);
        }

        if ($user->is_active && $user->isAdmin() && $this->adminCount() <= 1) {
            return back()->withErrors(['user' => '至少要保留一个启用的超级管理员。']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        AuditLog::record($user->is_active ? 'user.enable' : 'user.disable', $user, ($user->is_active ? '启用' : '停用').'账号 '.$user->email);

        return back()->with('status', $user->is_active ? '账号已启用。' : '账号已停用，对方下次请求就会被踢出。');
    }

    /** 强制下线：把下线时间戳打在账号上，旧会话下一次请求即失效。 */
    public function forceLogout(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => '要退出请用右上角的「退出」。']);
        }

        $user->forceFill(['force_logout_at' => now()])->save();
        AuditLog::record('user.force_logout', $user, '强制下线 '.$user->email);

        return back()->with('status', '已强制下线：'.$user->name.' 的旧会话将立即失效。');
    }

    /** 生成 24 小时有效的一次性设密链接，管理员线下发给对方。 */
    public function resetLink(Request $request, User $user): RedirectResponse
    {
        $url = URL::temporarySignedRoute('password.set', now()->addDay(), ['user' => $user->id]);

        AuditLog::record('user.reset_link', $user, '生成重置密码链接 '.$user->email);

        return back()->with('status', '重置密码链接（24 小时有效）：'.$url);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => '不能删除当前登录的账号。']);
        }

        if ($user->isAdmin() && $this->adminCount() <= 1) {
            return back()->withErrors(['user' => '至少要保留一个超级管理员。']);
        }

        $email = $user->email;
        $user->delete();

        AuditLog::record('user.delete', null, '删除账号 '.$email.'（其文章保留）');

        return back()->with('status', '账号已删除，已发布的文章会保留。');
    }

    private function adminCount(): int
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->count();
    }
}
