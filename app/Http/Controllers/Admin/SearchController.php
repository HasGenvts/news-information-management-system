<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Tag;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 后台 ⌘K 全局搜索：文章、账号、标签各取前 5 条。
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 40);

        if ($keyword === '') {
            return response()->json(['groups' => []]);
        }

        $articles = Article::query()
            ->when(true, fn ($query) => LikeSearch::apply($query, ['title'], $keyword))
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['id', 'title', 'slug'])
            ->map(fn (Article $article) => [
                'label' => $article->title,
                'hint' => '文章',
                'url' => route('admin.articles.edit', $article->id),
            ]);

        $users = User::query()
            ->when(true, fn ($query) => LikeSearch::apply($query, ['name', 'email'], $keyword))
            ->limit(5)
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user) => [
                'label' => $user->name.' · '.$user->email,
                'hint' => '账号',
                'url' => route('admin.users.index', ['q' => $user->email]),
            ]);

        $tags = Tag::query()
            ->when(true, fn ($query) => LikeSearch::apply($query, ['name'], $keyword))
            ->limit(5)
            ->get(['id', 'name', 'slug'])
            ->map(fn (Tag $tag) => [
                'label' => '#'.$tag->name,
                'hint' => '标签',
                'url' => route('admin.tags.index'),
            ]);

        return response()->json([
            'groups' => array_values(array_filter([
                ['name' => '文章', 'items' => $articles],
                ['name' => '账号', 'items' => $users],
                ['name' => '标签', 'items' => $tags],
            ], fn ($group) => $group['items']->isNotEmpty())),
        ]);
    }
}
