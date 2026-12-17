<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_cannot_open_account_or_role_pages(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
        $this->actingAs($editor)->get('/admin/roles')->assertForbidden();
        $this->actingAs($editor)->get('/admin/audit')->assertForbidden();
    }

    public function test_editor_keeps_content_permissions(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/articles')->assertOk();
        $this->actingAs($editor)->get('/admin/media')->assertOk();
    }

    public function test_creating_account_writes_audit_log(): void
    {
        $admin = $this->admin();
        $this->editor();
        $editorRole = Role::where('slug', 'editor')->firstOrFail();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => '新同事',
            'email' => 'newbie@news.test',
            'password' => 'password123',
            'role_id' => $editorRole->id,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'newbie@news.test']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.create', 'actor_name' => 'admin']);
    }

    public function test_toggling_account_off_kicks_the_session(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin')->assertOk();

        $this->actingAs($admin)->patch('/admin/users/'.$editor->id.'/toggle')->assertRedirect();
        $this->assertFalse($editor->fresh()->is_active);

        // 被停用后，下一次请求就被踢回登录页
        $this->actingAs($editor->fresh())->get('/admin')->assertRedirect('/login');
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.disable']);
    }

    public function test_force_logout_invalidates_existing_session(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin')->assertOk();

        $this->actingAs($admin)->post('/admin/users/'.$editor->id.'/force-logout')->assertRedirect();
        $this->assertNotNull($editor->fresh()->force_logout_at);

        $this->actingAs($editor->fresh())->get('/admin')->assertRedirect('/login');
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.force_logout']);
    }

    public function test_reset_link_sets_password_once(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();

        $response = $this->actingAs($admin)->post('/admin/users/'.$editor->id.'/reset-link');
        $response->assertRedirect()->assertSessionHas('status');

        // 提示语里带前缀，这里把真正的链接摘出来
        preg_match('/https?:\/\/\S+/', session('status'), $matches);
        $url = $matches[0] ?? '';
        $this->assertStringContainsString('password/set', $url);

        // 用签名链接打开设密页并提交新密码（签名含 host，测试里直接访问绝对地址）
        $this->get($url)->assertOk();

        $this->post($url, [
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect('/login');

        $this->assertTrue(password_verify('brand-new-pass', $editor->fresh()->password));
    }

    public function test_role_permissions_can_be_adjusted(): void
    {
        $admin = $this->admin();
        $role = Role::create(['name' => '审稿编辑', 'slug' => 'reviewer', 'description' => '只看评论']);
        $keys = Permission::whereIn('key', ['comments.moderate'])->pluck('id')->all();

        $this->actingAs($admin)->put('/admin/roles/'.$role->id.'/permissions', [
            'permissions' => $keys,
        ])->assertRedirect();

        $this->assertTrue($role->fresh()->hasPermission('comments.moderate'));
        $this->assertFalse($role->fresh()->hasPermission('articles.create'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.permissions']);
    }

    public function test_builtin_roles_are_protected(): void
    {
        $admin = $this->admin();
        $this->editor();
        $editorRole = Role::where('slug', 'editor')->firstOrFail();

        $this->actingAs($admin)->delete('/admin/roles/'.$editorRole->id)->assertRedirect();
        $this->assertDatabaseHas('roles', ['slug' => 'editor']);
    }

    public function test_audit_page_lists_recent_actions(): void
    {
        $admin = $this->admin();
        AuditLog::record('settings.update', null, '把站点名改成了测试站');

        $this->actingAs($admin)->get('/admin/audit')
            ->assertOk()
            ->assertSee('把站点名改成了测试站')
            ->assertSee('保存站点设置');
    }

    public function test_global_search_returns_grouped_results(): void
    {
        $admin = $this->admin();
        $this->article(['title' => '独一无二的标题关键词']);

        $this->actingAs($admin)->getJson('/admin/search?q=独一无二')
            ->assertOk()
            ->assertJsonPath('groups.0.name', '文章');
    }

    public function test_user_list_supports_filter_and_sort(): void
    {
        $admin = $this->admin();
        $this->editor();

        $this->actingAs($admin)->get('/admin/users?status=inactive')->assertOk()->assertDontSee('editor@news.test');
        $this->actingAs($admin)->get('/admin/users?status=active')->assertOk()->assertSee('editor@news.test');
        $this->actingAs($admin)->get('/admin/users?sort=email&dir=asc')->assertOk();
    }

    public function test_user_cannot_escalate_own_role_through_profile(): void
    {
        $editor = $this->editor();
        $this->admin();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $this->actingAs($editor)->put('/admin/users/'.$editor->id, [
            'name' => 'editor',
            'email' => 'editor@news.test',
            'role_id' => $adminRole->id,
        ])->assertForbidden();

        $this->assertSame('editor', $editor->fresh()->role->slug);
    }
}
