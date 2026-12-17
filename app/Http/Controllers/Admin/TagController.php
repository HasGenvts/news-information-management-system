<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        $tags = Tag::withCount('articles')->orderByDesc('articles_count')->orderBy('name')->get();

        return view('admin.tags.index', [
            'tags' => $tags,
            'unusedCount' => $tags->where('articles_count', 0)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
        ], [
            'name.required' => '标签名不能为空。',
            'name.max' => '标签名最多 40 个字。',
        ]);

        $name = trim($data['name']);

        if (Tag::where('name', $name)->exists()) {
            return back()->withErrors(['name' => '标签「'.$name.'」已存在。']);
        }

        Tag::create(['name' => $name, 'slug' => $this->uniqueSlug($name)]);

        return back()->with('status', '标签「'.$name.'」已创建。');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
        ], [
            'name.required' => '标签名不能为空。',
            'name.max' => '标签名最多 40 个字。',
        ]);

        $name = trim($data['name']);
        $duplicate = Tag::where('name', $name)->whereKeyNot($tag->id)->exists();

        if ($duplicate) {
            return back()->withErrors(['name' => '标签「'.$name.'」已存在，请改用合并。']);
        }

        $old = $tag->name;
        $tag->update(['name' => $name, 'slug' => $this->uniqueSlug($name, $tag->id)]);

        return back()->with('status', '标签「'.$old.'」已改名为「'.$name.'」。');
    }

    /** 合并：把当前标签下的文章全部挂到目标标签，然后删掉当前标签。 */
    public function merge(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:tags,id'],
        ], [
            'target_id.required' => '请选择要合并到的标签。',
            'target_id.exists' => '目标标签不存在。',
        ]);

        if ((int) $data['target_id'] === $tag->id) {
            return back()->withErrors(['target_id' => '不能合并到自己。']);
        }

        $target = Tag::findOrFail($data['target_id']);
        $target->articles()->syncWithoutDetaching($tag->articles()->pluck('articles.id')->all());
        $tag->articles()->detach();

        $name = $tag->name;
        $tag->delete();

        return back()->with('status', '标签「'.$name.'」已合并到「'.$target->name.'」。');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $name = $tag->name;
        $tag->articles()->detach();
        $tag->delete();

        return back()->with('status', '标签「'.$name.'」已删除。');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'tag-'.Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;

        while (Tag::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
