<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriberController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Setting::flag('subscribe_enabled'), 404);

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:120'],
        ], [
            'email.required' => '请填写邮箱。',
            'email.email' => '邮箱格式不正确。',
            'email.max' => '邮箱过长。',
        ]);

        $subscriber = Subscriber::subscribe($data['email']);

        return back()->with('status', '订阅成功，新文章会第一时间发到 '.$subscriber->email.'。');
    }

    public function unsubscribe(string $token): View
    {
        $ok = Subscriber::unsubscribeByToken($token);

        return view('public.unsubscribe', ['ok' => $ok]);
    }
}
