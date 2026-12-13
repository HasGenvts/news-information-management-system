<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('articles')->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Category::makeSlug($data['name']);
        $data['sort'] ??= 0;

        Category::create($data);

        return back()->with('status', '栏目「'.$data['name'].'」已创建。');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        if ($data['name'] !== $category->name) {
            $data['slug'] = Category::makeSlug($data['name'], $category->id);
        }

        $category->update($data);

        return back()->with('status', '栏目已更新。');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->articles()->exists()) {
            return back()->withErrors(['category' => '栏目「'.$category->name.'」下还有文章，先转移或删除文章再删除栏目。']);
        }

        $name = $category->name;
        $category->delete();

        return back()->with('status', '栏目「'.$name.'」已删除。');
    }
}