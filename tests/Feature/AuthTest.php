<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_reachable(): void
    {
        $this->get('/login')->assertOk()->assertSee('后台登录');
    }

    public function test_admin_can_login_and_reach_dashboard(): void
    {
        $admin = $this->admin();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk()->assertSee('今日概览');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->admin();

        $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $admin = $this->admin();
        $admin->update(['is_active' => false]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_without_staff_role_cannot_enter_admin(): void
    {
        $user = $this->makeUser('viewer', 'viewer');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_is_stored_as_bcrypt_not_md5(): void
    {
        $admin = $this->admin();

        $this->assertBcrypt($admin->getAuthPassword());
        $this->assertDatabaseMissing('users', ['password' => md5('password123')]);
        $this->assertTrue(password_verify('password123', $admin->getAuthPassword()));
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/articles')->assertRedirect(route('login'));
    }

    public function test_user_can_logout(): void
    {
        $admin = $this->admin();
        Auth::login($admin);

        $this->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_login_requires_valid_email_format(): void
    {
        $this->post('/login', ['email' => 'not-an-email', 'password' => 'x'])
            ->assertSessionHasErrors('email');
    }
}