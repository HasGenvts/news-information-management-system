<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\BannedWord;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 三期功能回归：后台内容工作台、读者侧互动、运营与配置。
 */
class RoadmapFeaturesTest extends TestCase
{
    use RefreshDatabase;

    // ---------- 一期：后台内容工作台 ----------

    public function test_admin_sees_media_library_but_guest_is_redirected(): void
    {
        Media::create([
            'path' => 'media/demo.webp',
            'thumb_path' => 'media/demo_thumb.webp',
            'original_name' => '封面示意图.png',
            'mime' => 'image/webp',
            'width' => 800,
            'height' => 450,
            'size' => 20480,
        ]);

        $this->get('/admin/media')->assertRedirect('/login');

        $this->actingAs($this->admin())
            ->get('/admin/media')
            ->assertOk()
            ->assertSee('封面示意图.png');
    }

    public function test_media_can_be_deleted_from_library(): void
    {
        $media = Media::create([
            'path' => 'media/demo.webp',
            'thumb_path' => 'media/demo_thumb.webp',
            'original_name' => '待删除.png',
            'mime' => 'image/webp',
            'width' => 10,
            'height' => 10,
            'size' => 100,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_tag_can_be_created_and_merged(): void
    {
        $from = Tag::create(['name' => '旧标签', 'slug' => 'old-tag']);
        $to = Tag::create(['name' => '新标签', 'slug' => 'new-tag']);
        $article = $this->article();
        $from->articles()->attach($article);

        $editor = $this->editor();

        $this->actingAs($editor)
            ->post('/admin/tags', ['name' => '临时标签'])
            ->assertRedirect();
        $this->assertDatabaseHas('tags', ['name' => '临时标签']);

        $this->actingAs($editor)
            ->post(route('admin.tags.merge', $from), ['target_id' => $to->id])
            ->assertRedirect();

        $this->assertDatabaseMissing('tags', ['id' => $from->id]);
        $this->assertTrue($to->articles()->whereKey($article->id)->exists());
    }

    public function test_bulk_action_publishes_drafts(): void
    {
        $draftA = $this->article(['status' => Article::STATUS_DRAFT, 'published_at' => null]);
        $draftB = $this->article(['status' => Article::STATUS_DRAFT, 'published_at' => null]);

        $this->actingAs($this->editor())
            ->post('/admin/articles/bulk', [
                'ids' => [$draftA->id, $draftB->id],
                'action' => 'publish',
            ])
            ->assertRedirect();

        $this->assertSame(Article::STATUS_PUBLISHED, $draftA->fresh()->status);
        $this->assertSame(Article::STATUS_PUBLISHED, $draftB->fresh()->status);
        $this->assertNotNull($draftA->fresh()->published_at);
    }

    public function test_bulk_trash_requires_admin_and_moves_to_recycle_bin(): void
    {
        $article = $this->article();

        $this->actingAs($this->editor())
            ->post('/admin/articles/bulk', ['ids' => [$article->id], 'action' => 'trash'])
            ->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)
            ->post('/admin/articles/bulk', ['ids' => [$article->id], 'action' => 'trash'])
            ->assertRedirect();

        $this->assertSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_scheduled_article_publishes_only_after_time(): void
    {
        $article = $this->article([
            'slug' => 'scheduled-demo',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->addHours(2),
        ]);

        $this->assertTrue($article->isScheduled());
        $this->get('/article/scheduled-demo')->assertNotFound();

        $article->forceFill(['published_at' => now()->subMinute()])->save();
        $this->get('/article/scheduled-demo')->assertOk();
    }

    public function test_preview_link_shows_draft_and_random_token_is_404(): void
    {
        $article = $this->article([
            'slug' => 'preview-demo',
            'title' => '还没发布的预览稿',
            'status' => Article::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $token = $article->ensurePreviewToken();

        $this->get('/preview/'.$token)
            ->assertOk()
            ->assertSee('还没发布的预览稿');

        $this->get('/preview/not-a-real-token')->assertNotFound();
    }

    public function test_trashed_article_can_be_restored_and_force_deleted(): void
    {
        $admin = $this->admin();
        $article = $this->article();

        $this->actingAs($admin)->delete(route('admin.articles.destroy', $article));
        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $this->actingAs($admin)->get('/admin/trash')->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.trash.articles.restore', $article->id))
            ->assertRedirect();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'deleted_at' => null]);

        $this->actingAs($admin)->delete(route('admin.articles.destroy', $article));
        $this->actingAs($admin)
            ->delete(route('admin.trash.articles.force', $article->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }

    // ---------- 二期：读者侧 ----------

    public function test_comment_can_reply_to_comment_and_reply_is_attached_to_root(): void
    {
        $article = $this->article(['slug' => 'thread-demo']);
        $root = $article->comments()->create([
            'nickname' => '楼主',
            'content' => '一楼评论',
            'is_approved' => true,
        ]);
        Setting::put('comment_require_approval', '0');

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '路人',
            'content' => '回复一楼',
            'parent_id' => $root->id,
        ])->assertRedirect();

        $reply = Comment::where('content', '回复一楼')->firstOrFail();
        $this->assertSame($root->id, $reply->parent_id);

        $this->get('/article/thread-demo')
            ->assertOk()
            ->assertSee('回复一楼');
    }

    public function test_staff_reply_is_published_immediately_and_marked(): void
    {
        $article = $this->article(['slug' => 'staff-demo']);
        $comment = $article->comments()->create([
            'nickname' => '读者',
            'email' => 'reader@example.com',
            'content' => '请问怎么联系？',
            'is_approved' => true,
        ]);

        $this->actingAs($this->editor())
            ->post(route('admin.comments.reply', $comment), ['content' => '可以直接发邮件给我们。'])
            ->assertRedirect();

        $reply = Comment::where('is_staff', true)->firstOrFail();
        $this->assertTrue($reply->is_approved);
        $this->assertSame($comment->id, $reply->parent_id);
    }

    public function test_tag_page_and_author_page_render(): void
    {
        $author = $this->editor();
        $tag = Tag::create(['name' => '数据可视化', 'slug' => 'dataviz']);
        $article = $this->article(['title' => '标签页里的文章', 'user_id' => $author->id]);
        $tag->articles()->attach($article);

        $this->get('/tag/dataviz')
            ->assertOk()
            ->assertSee('标签页里的文章');

        $this->get('/author/'.$author->id)
            ->assertOk()
            ->assertSee('标签页里的文章');
    }

    public function test_suggest_api_returns_matching_titles(): void
    {
        $this->article(['title' => '福州数字经济发展观察']);

        $response = $this->getJson('/api/suggest?q=福州')
            ->assertOk()
            ->assertJsonCount(1, 'items');

        $this->assertStringContainsString('福州数字经济发展观察', $response->json('items.0.title'));
        $this->getJson('/api/suggest?q=')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_repeated_visit_from_same_visitor_counts_once(): void
    {
        $article = $this->article(['slug' => 'uv-demo']);
        $article->forceFill(['views' => 5])->save();

        $this->get('/article/uv-demo');
        $this->get('/article/uv-demo');
        $this->get('/article/uv-demo');

        // 同一访客（同一 cookie）24 小时内只计一次
        $this->assertSame(6, $article->fresh()->views);
    }

    public function test_collection_page_lists_articles_in_order(): void
    {
        $first = $this->article(['title' => '专题第一篇']);
        $second = $this->article(['title' => '专题第二篇']);
        $collection = Collection::create([
            'name' => '年度观察',
            'slug' => 'annual-review',
            'description' => '把一年里最重要的报道串起来。',
            'is_active' => true,
            'sort' => 0,
        ]);
        $collection->articles()->attach([$first->id => ['sort' => 1], $second->id => ['sort' => 2]]);

        $this->get('/collection/annual-review')
            ->assertOk()
            ->assertSee('年度观察')
            ->assertSeeInOrder(['专题第一篇', '专题第二篇']);
    }

    // ---------- 三期：运营与配置 ----------

    public function test_subscriber_can_subscribe_and_unsubscribe(): void
    {
        Setting::put('subscribe_enabled', '1');

        $this->post('/subscribe', ['email' => 'Fan@Example.com'])
            ->assertRedirect();
        $this->assertDatabaseHas('subscribers', ['email' => 'fan@example.com']);

        $subscriber = Subscriber::firstOrFail();
        $this->get('/unsubscribe/'.$subscriber->token)
            ->assertOk();
        $this->assertDatabaseMissing('subscribers', ['id' => $subscriber->id]);
    }

    public function test_subscribe_disabled_returns_404(): void
    {
        Setting::put('subscribe_enabled', '0');
        $this->post('/subscribe', ['email' => 'nobody@example.com'])->assertNotFound();
    }

    public function test_banned_word_comment_goes_to_review_queue(): void
    {
        $article = $this->article(['slug' => 'banned-demo']);
        BannedWord::create(['word' => '刷单', 'is_active' => true]);
        Setting::put('comment_require_approval', '0');

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '可疑用户',
            'content' => '这里可以刷单吗',
        ])->assertRedirect();

        $comment = Comment::firstOrFail();
        $this->assertTrue($comment->is_flagged);
        $this->assertFalse($comment->is_approved);
        $this->assertSame(1, BannedWord::firstOrFail()->hits);
    }

    public function test_settings_saved_by_admin_take_effect_on_home(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/settings', [
                'site_name' => '闽江晨报',
                'site_notice' => '本站启用全新首页',
                'home_per_page' => 6,
                'home_show_hero' => '1',
                'home_show_tags' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('闽江晨报', Setting::get('site_name'));
        $this->get('/')
            ->assertOk()
            ->assertSee('闽江晨报')
            ->assertSee('本站启用全新首页');
    }

    public function test_editor_cannot_touch_settings_or_ops_pages(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
        $this->actingAs($editor)->get('/admin/subscribers')->assertForbidden();
        $this->actingAs($editor)->get('/admin/banned-words')->assertForbidden();
    }

    public function test_admin_can_add_and_toggle_banned_word(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/banned-words', ['word' => '外挂'])
            ->assertRedirect();

        $word = BannedWord::firstOrFail();
        $this->assertTrue($word->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.banned.toggle', $word))
            ->assertRedirect();
        $this->assertFalse($word->fresh()->is_active);
    }

    public function test_dashboard_shows_trend_and_counts(): void
    {
        $this->article(['title' => '看板测试文章']);
        Subscriber::subscribe('dash@example.com');

        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertSee('近 14 天阅读趋势')
            ->assertSee('看板测试文章');
    }
}
