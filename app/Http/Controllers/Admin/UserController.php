<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        return view('admin.users.index', [
            'users' => User::with('role')
                ->when($keyword !== '', fn ($query) => LikeSearch::apply($query, ['name', 'email'], $keyword))
                ->orderBy('id')
                ->paginate(12)
                ->withQueryString(),
            'roles' => Role::orderBy('id')->get(),
            'keyword' => $keyword,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->validated('name'),
            'email' => strtolower($request->validated('email')),
            'password' => $request->validated('password'),
            'role_id' => $request->validated('role_id'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', '账号已创建。');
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

        return back()->with('status', '账号已更新。');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => '不能删除当前登录的账号。']);
        }

        if ($user->isAdmin() && User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->count() <= 1) {
            return back()->withErrors(['user' => '至少要保留一个超级管理员。']);
        }

        $user->delete();

        return back()->with('status', '账号已删除。');
    }
}