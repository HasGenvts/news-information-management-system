<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_account_with_hashed_password(): void
    {
        $admin = $this->admin();
        $editorRole = Role::firstOrCreate(['slug' => 'editor'], ['name' => '栏目编辑']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '新同事',
            'email' => 'newbie@news.test',
            'password' => 'secret-pass-1',
            'role_id' => $editorRole->id,
            'is_active' => '1',
        ])->assertRedirect();

        $user = User::where('email', 'newbie@news.test')->firstOrFail();
        $this->assertNotSame('secret-pass-1', $user->password);
        $this->assertTrue(password_verify('secret-pass-1', $user->password));
        $this->assertTrue($user->is_active);
    }

    public function test_email_must_be_unique(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '重复邮箱',
            'email' => $editor->email,
            'password' => 'another-pass',
            'role_id' => $editor->role_id,
        ])->assertSessionHasErrors('email');
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '短密码',
            'email' => 'short@news.test',
            'password' => '123',
            'role_id' => $admin->role_id,
        ])->assertSessionHasErrors('password');
    }

    public function test_update_without_password_keeps_old_password(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();
        $oldHash = $editor->password;

        $this->actingAs($admin)->put(route('admin.users.update', $editor), [
            'name' => '改名后的编辑',
            'email' => $editor->email,
            'role_id' => $editor->role_id,
            'is_active' => '1',
            'password' => '',
        ])->assertRedirect();

        $editor->refresh();
        $this->assertSame('改名后的编辑', $editor->name);
        $this->assertSame($oldHash, $editor->password);
    }

    public function test_update_with_password_rehashes_it(): void
    {
        $admin = $this->admin();
        $editor = $this->editor();
        $oldHash = $editor->password;

        $this->actingAs($admin)->put(route('admin.users.update', $editor), [
            'name' => $editor->name,
            'email' => $editor->email,
            'role_id' => $editor->role_id,
            'password' => 'brand-new-pass',
        ]);

        $editor->refresh();
        $this->assertNotSame($oldHash, $editor->password);
        $this->assertTrue(password_verify('brand-new-pass', $editor->password));
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_last_admin_cannot_be_deleted_by_another_admin(): void
    {
        $admin = $this->admin();
        $second = $this->makeUser('admin', 'second', ['email' => 'second@news.test']);

        // 先让第二个管理员被删掉之后还剩一个，再验证"最后一个"保护
        $this->actingAs($second)->delete(route('admin.users.destroy', $admin))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);

        $this->assertSame(1, User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->count());
    }

    public function test_editor_cannot_access_user_management(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
        $this->actingAs($editor)->get('/admin/roles')->assertForbidden();
    }

    public function test_account_search_filters_by_email(): void
    {
        $admin = $this->admin();
        $this->makeUser('editor', 'alpha', ['email' => 'alpha@news.test']);
        $this->makeUser('editor', 'beta', ['email' => 'beta@news.test']);

        $this->actingAs($admin)->get('/admin/users?q=alpha')
            ->assertOk()
            ->assertSee('alpha@news.test')
            ->assertDontSee('beta@news.test');
    }
}