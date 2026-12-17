<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(): View
    {
        $collections = Collection::withCount('articles')->orderBy('sort')->orderBy('id')->get();

        return view('admin.collections.index', [
            'collections' => $collections,
            'articles' => Article::published()->latest('published_at')->take(200)->get(['id', 'title']),
            'editing' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Collection::makeSlug($data['name']);

        $collection = Collection::create($data);
        $collection->articles()->sync($request->input('article_ids', []));

        return back()->with('status', '专题「'.$collection->name.'」已创建。');
    }

    public function edit(Collection $collection): View
    {
        return view('admin.collections.index', [
            'collections' => Collection::withCount('articles')->orderBy('sort')->get(),
            'articles' => Article::published()->latest('published_at')->take(200)->get(['id', 'title']),
            'editing' => $collection->load('articles'),
        ]);
    }

    public function update(Request $request, Collection $collection): RedirectResponse
    {
        $data = $this->validated($request);

        if ($collection->name !== $data['name']) {
            $data['slug'] = Collection::makeSlug($data['name'], $collection->id);
        }

        $collection->update($data);
        $collection->articles()->sync($request->input('article_ids', []));

        return redirect()->route('admin.collections.index')
            ->with('status', '专题「'.$collection->name.'」已更新。');
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        $collection->articles()->detach();
        $collection->delete();

        return back()->with('status', '专题已删除，文章本身不受影响。');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'article_ids' => ['nullable', 'array'],
            'article_ids.*' => ['integer', 'exists:articles,id'],
        ], [
            'name.required' => '专题名称不能为空。',
            'name.max' => '专题名称最多 80 个字。',
        ]);

        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
