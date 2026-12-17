<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 细粒度权限：perm:users.manage 或 perm:articles.edit,articles.delete（任一命中即可）。
 * 超级管理员由 Role::hasPermission 直接放行。
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, '账号不可用。');
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, '没有执行该操作的权限。');
    }
}
