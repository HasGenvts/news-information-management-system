<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleDailyView;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $trend = ArticleDailyView::trend(14);
        $max = max(1, max($trend));

        $publishedThisWeek = Article::where('status', Article::STATUS_PUBLISHED)
            ->where('published_at', '>=', now()->subDays(7))
            ->count();

        $commentsThisWeek = Comment::where('created_at', '>=', now()->subDays(7))->count();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => '文章总数', 'value' => Article::count(), 'hint' => '已发布 '.Article::published()->count().' 篇'],
                ['label' => '待审评论', 'value' => Comment::where('is_approved', false)->count(), 'hint' => '其中命中敏感词 '.Comment::where('is_flagged', true)->count().' 条'],
                ['label' => '订阅用户', 'value' => Subscriber::count(), 'hint' => '近 7 天新增 '.Subscriber::where('created_at', '>=', now()->subDays(7))->count().' 人'],
                ['label' => '近 7 天', 'value' => array_sum(array_slice($trend, -7, 7, true)), 'hint' => '本周发文 '.$publishedThisWeek.' 篇 · 新评论 '.$commentsThisWeek.' 条'],
            ],
            'trend' => $trend,
            'trendMax' => $max,
            'recent' => Article::with('category')->latest('updated_at')->take(6)->get(),
            'pendingComments' => Comment::with('article')->where('is_approved', false)->latest()->take(5)->get(),
            'topViewed' => Article::published()->orderByDesc('views')->take(5)->get(),
            'collections' => Collection::withCount('articles')->orderBy('sort')->take(4)->get(),
            'categories' => Category::withCount('articles')->orderBy('sort')->get(),
            'trashCount' => Article::onlyTrashed()->count() + Comment::onlyTrashed()->count(),
        ]);
    }
}
