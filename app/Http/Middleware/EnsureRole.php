<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 按角色 slug 放行：role:admin 或 role:admin,editor。
 * 超管天然拥有全部权限，不需要在每个路由重复列举。
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, '账号不可用。');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        if (! in_array($user->role?->slug, $roles, true)) {
            abort(403, '没有访问该页面的权限。');
        }

        return $next($request);
    }
}