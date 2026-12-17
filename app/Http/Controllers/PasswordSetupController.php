<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * 管理员生成的一次性设密链接（签名 24 小时有效），让新账号自己设密码。
 */
class PasswordSetupController extends Controller
{
    public function edit(Request $request, User $user): View
    {
        return view('auth.password-set', [
            'user' => $user,
            'action' => $request->fullUrl(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ], [
            'password.required' => '请设置新密码。',
            'password.min' => '密码至少 8 位。',
            'password.confirmed' => '两次输入的密码不一致。',
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'force_logout_at' => now(),
        ])->save();

        AuditLog::record('user.password_set', $user, '用户通过一次性链接设置密码');

        return redirect()->route('login')->with('status', '密码已设置，可以用新密码登录了。');
    }
}
