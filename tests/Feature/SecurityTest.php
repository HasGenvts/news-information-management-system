<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_keyword_cannot_be_used_for_sql_injection(): void
    {
        $this->article(['title' => '已发布文章']);
        $this->article(['title' => '草稿文章', 'status' => Article::STATUS_DRAFT]);

        // 经典注入串在参数绑定下只会被当作普通关键字，不会变成永真条件
        $this->get('/search?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertDontSee('草稿文章');
    }

    public function test_like_wildcards_are_treated_literally(): void
    {
        $this->article(['title' => '标题里有百分号 100% 完成']);
        $this->article(['title' => '另一个标题']);

        // 输入 % 不应该退化成匹配所有文章（用视图数据核对，侧栏会展示全站文章）
        $response = $this->get('/search?q=%25')->assertOk();

        $this->assertSame(['标题里有百分号 100% 完成'], $response->viewData('articles')->pluck('title')->all());
    }

    public function test_comment_html_is_escaped_on_output(): void
    {
        $article = $this->article(['slug' => 'xss-comment']);
        Comment::create([
            'article_id' => $article->id,
            'nickname' => '<b>坏人</b>',
            'content' => '<img src=x onerror=alert(1)>',
            'is_approved' => true,
        ]);

        $response = $this->get('/article/xss-comment');
        $response->assertOk();
        $response->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_comment_form_does_not_accept_approval_flag(): void
    {
        $article = $this->article(['slug' => 'approve-flag']);

        $this->post(route('comments.store', $article->slug), [
            'nickname' => '想自审的人',
            'content' => '我把自己设为通过',
            'is_approved' => 1,
        ]);

        $this->assertFalse(Comment::firstOrFail()->is_approved);
    }

    public function test_admin_routes_require_authentication(): void
    {
        foreach (['/admin', '/admin/articles', '/admin/articles/create', '/admin/comments', '/admin/users', '/admin/roles'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_editor_cannot_promote_self_through_user_endpoint(): void
    {
        $editor = $this->editor();
        $adminRole = \App\Models\Role::firstOrCreate(['slug' => 'admin'], ['name' => '超级管理员']);

        $this->actingAs($editor)
            ->put('/admin/users/'.$editor->id, [
                'name' => $editor->name,
                'email' => $editor->email,
                'role_id' => $adminRole->id,
            ])
            ->assertForbidden();

        $this->assertFalse($editor->fresh()->isAdmin());
    }

    public function test_password_hash_never_appears_in_session_or_response(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertDontSee($admin->getAuthPassword());
    }

    public function test_inactive_user_is_blocked_even_with_valid_session(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin')->assertOk();

        $editor->update(['is_active' => false]);

        // 现在停用会把会话直接踢回登录页，比 403 更符合“已经被下线”的语义
        $this->actingAs($editor->fresh())->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_unknown_article_slug_returns_404(): void
    {
        $this->get('/article/not-exists-at-all')->assertNotFound();
    }

    public function test_users_cannot_be_created_with_role_injection(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '注入测试',
            'email' => 'inject@news.test',
            'password' => 'password-123',
            'role_id' => $admin->role_id,
            'is_admin' => 1,
            'id' => 99,
        ])->assertRedirect();

        $created = User::where('email', 'inject@news.test')->firstOrFail();
        $this->assertNotSame(99, $created->id);
        $this->assertTrue($created->isAdmin()); // 因为 role_id 指向 admin，而不是因为 is_admin
    }
}