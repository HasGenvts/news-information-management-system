<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount('users')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.unique' => '这个角色标识已经存在。',
            'slug.alpha_dash' => '角色标识只能包含字母、数字、下划线和连字符。',
        ]);

        Role::create($data);

        return back()->with('status', '角色已创建。');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role->update($data);

        return back()->with('status', '角色已更新。');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => '该角色下还有账号，先转移账号再删除。']);
        }

        if (in_array($role->slug, ['admin', 'editor'], true)) {
            return back()->withErrors(['role' => '内置角色不能删除。']);
        }

        $role->delete();

        return back()->with('status', '角色已删除。');
    }
}