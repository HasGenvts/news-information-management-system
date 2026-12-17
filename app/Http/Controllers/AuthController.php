<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => '请输入账号邮箱。',
            'email.email' => '邮箱格式不正确。',
            'password.required' => '请输入密码。',
        ]);

        // 只允许启用状态的后台账号登录，停用后立即失去入口。
        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => '账号或密码不正确，或该账号已被停用。',
            ]);
        }

        if (! $request->user()->isStaff()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => '该账号没有后台权限。',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('login_at', now()->timestamp);

        $user = $request->user();
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return redirect()->intended(route('admin.dashboard'))
            ->with('status', '登录成功，欢迎回来，'.$request->user()->name.'。');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', '已安全退出。');
    }
}