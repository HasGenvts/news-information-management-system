<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannedWord;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpsController extends Controller
{
    public function subscribers(): View
    {
        return view('admin.subscribers.index', [
            'subscribers' => Subscriber::latest()->paginate(20),
            'total' => Subscriber::count(),
            'recent' => Subscriber::where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function destroySubscriber(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('status', '订阅者已移除。');
    }

    public function bannedWords(): View
    {
        return view('admin.banned.index', [
            'words' => BannedWord::orderByDesc('hits')->orderBy('word')->get(),
        ]);
    }

    public function storeBannedWord(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'max:60'],
        ], [
            'word.required' => '敏感词不能为空。',
        ]);

        $word = trim($data['word']);

        if (BannedWord::where('word', $word)->exists()) {
            return back()->withErrors(['word' => '「'.$word.'」已经在列表里了。']);
        }

        BannedWord::create(['word' => $word, 'is_active' => true]);

        return back()->with('status', '敏感词「'.$word.'」已加入。');
    }

    public function toggleBannedWord(BannedWord $bannedWord): RedirectResponse
    {
        $bannedWord->update(['is_active' => ! $bannedWord->is_active]);

        return back()->with('status', '「'.$bannedWord->word.'」已'.($bannedWord->is_active ? '启用' : '停用').'。');
    }

    public function destroyBannedWord(BannedWord $bannedWord): RedirectResponse
    {
        $bannedWord->delete();

        return back()->with('status', '敏感词已删除。');
    }
}
