<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_create_article_with_tags(): void
    {
        $editor = $this->editor();
        $category = $this->category('科技前沿');

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => '新的科技报道',
            'category_id' => $category->id,
            'author' => '编辑部',
            'content' => '这是一段足够长的正文，用来验证创建流程。',
            'status' => 'published',
            'tags' => '人工智能, 芯片, 人工智能',
        ]);

        $response->assertRedirect(route('admin.articles.index'));

        $article = Article::firstOrFail();
        $this->assertSame('新的科技报道', $article->title);
        $this->assertSame($editor->id, $article->user_id);
        $this->assertNotEmpty($article->slug);
        $this->assertSame(2, $article->tags()->count());
        $this->assertNotNull($article->published_at);
        $this->assertStringContainsString('足够长的正文', $article->excerpt);
    }

    public function test_article_validation_rejects_short_content(): void
    {
        $editor = $this->editor();
        $category = $this->category();

        $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => '标题',
            'category_id' => $category->id,
            'author' => '我',
            'content' => '太短',
            'status' => 'published',
        ])->assertSessionHasErrors('content');

        $this->assertSame(0, Article::count());
    }

    public function test_article_requires_existing_category(): void
    {
        $this->actingAs($this->editor())->post(route('admin.articles.store'), [
            'title' => '标题',
            'category_id' => 9999,
            'author' => '我',
            'content' => '这是一段足够长的正文内容。',
            'status' => 'published',
        ])->assertSessionHasErrors('category_id');
    }

    public function test_editor_can_update_article(): void
    {
        $editor = $this->editor();
        $article = $this->article(['title' => '旧标题']);

        $this->actingAs($editor)->put(route('admin.articles.update', $article), [
            'title' => '新的标题',
            'category_id' => $article->category_id,
            'author' => '编辑部',
            'content' => '更新后的正文内容，长度是够的。',
            'status' => 'draft',
            'tags' => '更新标签',
        ])->assertRedirect(route('admin.articles.index'));

        $article->refresh();
        $this->assertSame('新的标题', $article->title);
        $this->assertSame(Article::STATUS_DRAFT, $article->status);
        $this->assertSame(['更新标签'], $article->tags->pluck('name')->all());
    }

    public function test_slug_is_regenerated_only_when_title_changes(): void
    {
        $editor = $this->editor();
        $article = $this->article(['title' => '原标题']);
        $originalSlug = $article->slug;

        $this->actingAs($editor)->put(route('admin.articles.update', $article), [
            'title' => '原标题',
            'category_id' => $article->category_id,
            'author' => '编辑部',
            'content' => '正文没有改，长度足够。',
            'status' => 'published',
        ]);

        $this->assertSame($originalSlug, $article->fresh()->slug);
    }

    public function test_editor_cannot_delete_article(): void
    {
        $article = $this->article();

        $this->actingAs($this->editor())
            ->delete(route('admin.articles.destroy', $article))
            ->assertForbidden();

        $this->assertDatabaseHas('articles', ['id' => $article->id]);
    }

    public function test_admin_can_delete_article_and_comments_are_removed(): void
    {
        $article = $this->article();
        $comment = $article->comments()->create([
            'nickname' => '路人',
            'content' => '一条评论',
            'is_approved' => true,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.articles.destroy', $article))
            ->assertRedirect(route('admin.articles.index'));

        $this->assertSoftDeleted('articles', ['id' => $article->id]);
        // 评论跟随文章一起软删，前台不可见，但回收站恢复时还能找回来
        $this->assertSoftDeleted('comments', ['id' => $comment->id]);
    }

    public function test_article_list_supports_status_filter(): void
    {
        $this->article(['title' => '已发布一条', 'status' => Article::STATUS_PUBLISHED]);
        $this->article(['title' => '草稿一条', 'status' => Article::STATUS_DRAFT]);

        $this->actingAs($this->editor())
            ->get('/admin/articles?status=draft')
            ->assertOk()
            ->assertSee('草稿一条')
            ->assertDontSee('已发布一条');
    }

    public function test_mass_assignment_does_not_allow_setting_views_or_user_id(): void
    {
        $editor = $this->editor();
        $category = $this->category();

        $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => '尝试越权字段',
            'category_id' => $category->id,
            'author' => '我',
            'content' => '这是一段足够长的正文内容。',
            'status' => 'published',
            'views' => 99999,
            'user_id' => 12345,
        ]);

        $article = Article::firstOrFail();
        $this->assertSame(0, $article->views);
        $this->assertSame($editor->id, $article->user_id);
    }

    public function test_tag_names_are_trimmed_and_limited(): void
    {
        $editor = $this->editor();
        $category = $this->category();

        $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => '标签数量上限',
            'category_id' => $category->id,
            'author' => '我',
            'content' => '这是一段足够长的正文内容。',
            'status' => 'published',
            'tags' => ' a , b , c , d , e , f , g , h , i , j ',
        ]);

        $article = Article::firstOrFail();
        $this->assertSame(8, $article->tags()->count());
        $this->assertSame(8, Tag::count());
    }
}