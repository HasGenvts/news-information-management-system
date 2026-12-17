<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_generated_from_title_and_kept_unique(): void
    {
        $first = Article::makeSlug('Hello World');
        Article::create([
            'title' => 'Hello World',
            'slug' => $first,
            'content' => '正文内容足够长，用于测试。',
            'author' => '作者',
            'category_id' => Category::create(['name' => '栏目', 'slug' => 'c1'])->id,
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->assertSame('hello-world', $first);
        $this->assertSame('hello-world-2', Article::makeSlug('Hello World'));
    }

    public function test_slug_falls_back_to_readable_token_when_title_has_no_ascii(): void
    {
        $slug = Article::makeSlug('中文标题');

        $this->assertNotSame('', $slug);
        $this->assertStringStartsWith('news-', $slug);
        $this->assertNotSame('article', $slug);
    }

    public function test_excerpt_falls_back_to_content(): void
    {
        $article = new Article([
            'excerpt' => '',
            'content' => '  这是正文，用来生成摘要。  ',
        ]);

        $this->assertSame('这是正文，用来生成摘要。', $article->excerpt_text);
    }

    public function test_is_published_respects_status_and_time(): void
    {
        $published = new Article(['status' => Article::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);
        $draft = new Article(['status' => Article::STATUS_DRAFT, 'published_at' => now()->subMinute()]);
        $future = new Article(['status' => Article::STATUS_PUBLISHED, 'published_at' => now()->addDay()]);

        $this->assertTrue($published->isPublished());
        $this->assertFalse($draft->isPublished());
        $this->assertFalse($future->isPublished());
    }

    public function test_published_scope_excludes_drafts_and_future(): void
    {
        $category = Category::create(['name' => '栏目', 'slug' => 'c2']);

        foreach ([
            ['status' => 'published', 'published_at' => now()->subDay(), 'slug' => 'a1'],
            ['status' => 'draft', 'published_at' => now()->subDay(), 'slug' => 'a2'],
            ['status' => 'published', 'published_at' => now()->addDay(), 'slug' => 'a3'],
        ] as $row) {
            Article::create($row + [
                'title' => '标题'.$row['slug'],
                'content' => '正文内容足够长，用于测试。',
                'author' => '作者',
                'category_id' => $category->id,
            ]);
        }

        $this->assertSame(['a1'], Article::published()->pluck('slug')->all());
    }
}