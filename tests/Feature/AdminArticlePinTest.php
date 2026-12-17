<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminArticlePinTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_pin_and_unpin_article(): void
    {
        $article = $this->article(['slug' => 'pin-me']);
        $editor = $this->editor();

        $this->actingAs($editor)
            ->patch(route('admin.articles.pin', $article))
            ->assertRedirect();

        $article->refresh();
        $this->assertTrue($article->is_pinned);
        $this->assertNotNull($article->pinned_at);

        $this->actingAs($editor)
            ->patch(route('admin.articles.pin', $article))
            ->assertRedirect();

        $article->refresh();
        $this->assertFalse($article->is_pinned);
        $this->assertNull($article->pinned_at);
    }

    public function test_pinned_article_sorts_first_on_home_and_becomes_featured(): void
    {
        $old = $this->article([
            'slug' => 'old-pinned',
            'title' => '很久以前但被置顶的文章',
            'published_at' => now()->subDays(30),
            'is_pinned' => true,
            'pinned_at' => now()->subDay(),
        ]);

        $fresh = $this->article([
            'slug' => 'fresh-normal',
            'title' => '刚发布但没置顶的文章',
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->get('/');
        $response->assertOk();

        // 置顶优先成为头条，哪怕发布时间更早
        $response->assertSeeInOrder([$old->title, $fresh->title]);
        $response->assertSee('置顶');
    }

    public function test_pinned_articles_sort_first_in_admin_list(): void
    {
        $normal = $this->article([
            'slug' => 'normal',
            'title' => '普通文章',
            'updated_at' => now(),
        ]);

        $pinned = $this->article([
            'slug' => 'pinned',
            'title' => '置顶文章',
            'is_pinned' => true,
            'pinned_at' => now()->subHour(),
            'updated_at' => now()->subDay(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.articles.index'))
            ->assertOk()
            ->assertSeeInOrder([$pinned->title, $normal->title]);
    }

    public function test_saving_form_with_pinned_checkbox_sets_flag(): void
    {
        $category = $this->category();

        $this->actingAs($this->editor())->post(route('admin.articles.store'), [
            'title' => '通过表单置顶的文章',
            'category_id' => $category->id,
            'author' => '编辑部',
            'content' => '<p>这是一段足够长的富文本正文，用于验证置顶保存。</p>',
            'status' => 'published',
            'is_pinned' => '1',
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', '通过表单置顶的文章')->firstOrFail();
        $this->assertTrue($article->is_pinned);
        $this->assertNotNull($article->pinned_at);
    }

    public function test_rich_text_content_is_sanitized_on_save(): void
    {
        $category = $this->category();

        $this->actingAs($this->editor())->post(route('admin.articles.store'), [
            'title' => '带脚本的投稿',
            'category_id' => $category->id,
            'author' => '编辑部',
            'content' => '<h2>小标题</h2><p>正文内容足够长了吧。</p><script>alert(1)</script>',
            'status' => 'published',
        ])->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', '带脚本的投稿')->firstOrFail();

        $this->assertStringContainsString('<h2>小标题</h2>', $article->content);
        $this->assertStringNotContainsString('<script', $article->content);
    }
}
