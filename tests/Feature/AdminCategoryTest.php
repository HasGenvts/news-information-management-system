<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_with_unique_slug(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => '财经观察',
            'description' => '宏观经济',
            'sort' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => '财经观察', 'sort' => 2]);
    }

    public function test_duplicate_names_get_distinct_slugs(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => '同一个名字']);
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => '同一个名字']);

        $slugs = Category::pluck('slug');
        $this->assertCount(2, $slugs->unique());
    }

    public function test_category_name_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_rename_category(): void
    {
        $admin = $this->admin();
        $category = $this->category('旧栏目名');

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => '新栏目名',
            'description' => '换了说明',
            'sort' => 5,
        ])->assertRedirect();

        $category->refresh();
        $this->assertSame('新栏目名', $category->name);
        $this->assertSame(5, (int) $category->sort);
    }

    public function test_category_with_articles_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $category = $this->category('有文章的栏目');
        $this->article(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $admin = $this->admin();
        $category = $this->category('空栏目');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_editor_cannot_manage_categories(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/categories')->assertForbidden();
        $this->actingAs($editor)->post(route('admin.categories.store'), ['name' => '越权栏目'])->assertForbidden();
    }
}