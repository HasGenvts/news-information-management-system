<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                ['label' => '文章总数', 'value' => Article::count(), 'hint' => '已发布 '.Article::published()->count().' 篇'],
                ['label' => '待审评论', 'value' => Comment::where('is_approved', false)->count(), 'hint' => '审核后才会公开'],
                ['label' => '栏目数', 'value' => Category::count(), 'hint' => '按排序值展示'],
                ['label' => '后台账号', 'value' => User::count(), 'hint' => '含停用账号'],
            ],
            'recent' => Article::with('category')->latest('updated_at')->take(6)->get(),
            'pendingComments' => Comment::with('article')->where('is_approved', false)->latest()->take(5)->get(),
            'topViewed' => Article::published()->orderByDesc('views')->take(5)->get(),
        ]);
    }
}