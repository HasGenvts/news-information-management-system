<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 强制下线：管理员给账号点「强制下线」后，旧的登录会话在下一次请求就失效。
 * 同时兜住「账号被停用」的情况。
 */
class EnsureSessionFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            return $this->flush($request, '账号已被停用，请联系超级管理员。');
        }

        if ($user->force_logout_at && $request->session()->get('login_at', 0) < $user->force_logout_at->timestamp) {
            return $this->flush($request, '该账号已被管理员强制下线，请重新登录。');
        }

        return $next($request);
    }

    private function flush(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', $message);
    }
}
