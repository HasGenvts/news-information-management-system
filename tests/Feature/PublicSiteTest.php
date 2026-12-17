<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_only_published_articles(): void
    {
        $this->article(['title' => '已发布的文章标题']);
        $this->article(['title' => '还没发布的草稿标题', 'status' => Article::STATUS_DRAFT]);

        $this->get('/')
            ->assertOk()
            ->assertSee('已发布的文章标题')
            ->assertDontSee('还没发布的草稿标题');
    }

    public function test_draft_article_is_404_for_guests(): void
    {
        $article = $this->article([
            'slug' => 'draft-demo',
            'status' => Article::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $this->get('/article/'.$article->slug)->assertNotFound();
    }

    public function test_future_scheduled_article_is_not_visible(): void
    {
        $article = $this->article([
            'slug' => 'future-demo',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/article/'.$article->slug)->assertNotFound();
        $this->get('/')->assertDontSee($article->title);
    }

    public function test_article_detail_increments_views(): void
    {
        $article = $this->article(['slug' => 'views-demo']);
        $article->forceFill(['views' => 10])->save();

        $this->get('/article/views-demo')->assertOk();
        $this->assertSame(11, $article->fresh()->views);

        // 同一访客重复刷新不再计数（24 小时内只算一次，防刷量）
        $this->get('/article/views-demo');
        $this->assertSame(11, $article->fresh()->views);
    }

    public function test_article_content_is_sanitized_before_output(): void
    {
        $this->article([
            'slug' => 'xss-demo',
            'content' => '<p>普通正文</p><script>alert(1)</script><img src="javascript:alert(2)" onerror="alert(3)">',
        ]);

        $response = $this->get('/article/xss-demo');
        $response->assertOk();
        // 富文本被保留
        $response->assertSee('<p>普通正文</p>', false);
        // 脚本标签、事件属性、javascript: 协议一律不出现
        // 注：布局自带合法的内联 <script>（主题/联想），因此只断言注入载荷本身被清除
        $response->assertDontSee('alert(1)', false);
        $response->assertDontSee('onerror', false);
        $response->assertDontSee('javascript:', false);
    }

    public function test_comment_requires_approval_before_display(): void
    {
        $article = $this->article(['slug' => 'comment-demo']);

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '路人甲',
            'email' => 'reader@example.com',
            'content' => '这条评论需要审核',
        ])->assertRedirect(route('articles.show', $article->slug).'#comments');

        $comment = Comment::firstOrFail();
        $this->assertFalse($comment->is_approved);
        $this->assertSame('127.0.0.1', $comment->ip);

        $this->get('/article/comment-demo')->assertDontSee('这条评论需要审核');

        $comment->update(['is_approved' => true]);
        $this->get('/article/comment-demo')->assertSee('这条评论需要审核');
    }

    public function test_comment_validation_errors(): void
    {
        $article = $this->article(['slug' => 'comment-invalid']);

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '',
            'content' => '',
        ])->assertSessionHasErrors(['nickname', 'content']);

        $this->assertSame(0, Comment::count());
    }

    public function test_comment_on_draft_article_returns_404(): void
    {
        $article = $this->article(['slug' => 'draft-comment', 'status' => Article::STATUS_DRAFT]);

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '路人',
            'content' => '想评论草稿',
        ])->assertNotFound();
    }

    public function test_category_page_filters_articles(): void
    {
        $tech = $this->category('科技');
        $sports = $this->category('体育');

        $this->article(['title' => '科技新闻一条', 'category_id' => $tech->id]);
        $this->article(['title' => '体育新闻一条', 'category_id' => $sports->id]);

        $response = $this->get('/category/'.$tech->slug)->assertOk()->assertSee('科技新闻一条');

        // 侧栏「热门文章」会展示全站文章，所以用视图数据核对列表本身
        $this->assertSame(['科技新闻一条'], $response->viewData('articles')->pluck('title')->all());
    }

    public function test_search_matches_title(): void
    {
        $this->article(['title' => '大模型进入应用深水区']);
        $this->article(['title' => '一场普通的球赛']);

        $response = $this->get('/search?q=大模型')->assertOk()->assertSee('大模型进入应用深水区');

        $this->assertSame(['大模型进入应用深水区'], $response->viewData('articles')->pluck('title')->all());
    }

    public function test_search_with_no_result_shows_empty_state(): void
    {
        $this->article(['title' => '随便一篇文章']);

        $this->get('/search?q=完全不存在的内容')
            ->assertOk()
            ->assertSee('没有找到')
            ->assertSee('回到首页');
    }

    public function test_about_page_is_reachable(): void
    {
        $this->get('/about')->assertOk()->assertSee('关于这个系统');
    }

    public function test_about_page_does_not_leak_demo_credentials(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertDontSee('admin@news.test')
            ->assertDontSee('admin123');
    }

    public function test_category_page_hides_collection_strip_and_duplicate_title(): void
    {
        $category = $this->category();
        $this->article(['title' => '栏目下的文章', 'category_id' => $category->id]);

        $response = $this->get('/category/'.$category->slug)->assertOk();

        // 列表页不再复用首页的专题条
        $response->assertDontSee('专题合集');
        // 栏目名只出现在标题区一次，列表小标题改为「全部文章」
        $response->assertSee('全部文章');
        $response->assertViewHas('isHome', false);
    }

    public function test_article_without_subheadings_hides_toc_column(): void
    {
        $article = $this->article(['slug' => 'flat-article', 'content' => '只有一段正文，没有任何小标题。']);

        $response = $this->get('/article/'.$article->slug)
            ->assertOk()
            ->assertSee('no-toc');

        $this->assertMatchesRegularExpression('/aria-label="文章目录"\s+hidden/', $response->getContent());
    }

    public function test_article_page_exposes_seo_metadata(): void
    {
        $article = $this->article(['slug' => 'seo-demo', 'title' => '结构化数据示例']);

        $this->get('/article/'.$article->slug)
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('og:type', false)
            ->assertSee('NewsArticle', false);
    }

    public function test_error_page_keeps_site_navigation(): void
    {
        $this->get('/article/不存在的文章')
            ->assertNotFound()
            ->assertSee('回到首页')
            ->assertSee('关于');
    }

    public function test_search_highlights_keyword(): void
    {
        $this->article(['title' => '大模型进入应用深水区']);

        $this->get('/search?q=大模型')
            ->assertOk()
            ->assertSee('<mark class="hit">大模型</mark>', false);
    }
}