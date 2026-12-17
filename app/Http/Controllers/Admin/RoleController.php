<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('id')->get();
        $editing = $request->integer('role') ? $roles->firstWhere('id', $request->integer('role')) : null;

        return view('admin.roles.index', [
            'roles' => $roles,
            'groups' => Permission::grouped(),
            'editing' => $editing ?? $roles->first(),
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

        $role = Role::create($data);
        AuditLog::record('role.create', $role, '新建角色 '.$role->name);

        return back()->with('status', '角色已创建，接着在右侧给它勾权限。');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role->update($data);
        AuditLog::record('role.update', $role, '修改角色名称 / 说明：'.$role->name);

        return back()->with('status', '角色信息已更新。');
    }

    /** 权限矩阵保存：一次提交当前角色的全部权限点。 */
    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $permissionIds = $data['permissions'] ?? [];

        if ($role->slug === 'admin') {
            // 超管始终拥有全部权限，避免把自己锁在门外
            $permissionIds = Permission::pluck('id')->all();
        }

        DB::transaction(fn () => $role->permissions()->sync($permissionIds));

        AuditLog::record(
            'role.permissions',
            $role,
            '更新「'.$role->name.'」权限：'.count($permissionIds).' 项'
        );

        return back()->with('status', '「'.$role->name.'」的权限已保存，相关账号下次请求立即生效。');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => '该角色下还有账号，先转移账号再删除。']);
        }

        if ($role->isBuiltIn()) {
            return back()->withErrors(['role' => '内置角色不能删除。']);
        }

        $name = $role->name;
        $role->permissions()->detach();
        $role->delete();

        AuditLog::record('role.delete', null, '删除角色 '.$name);

        return back()->with('status', '角色已删除。');
    }
}
