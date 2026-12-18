<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Peer\CMS\Support\Branding;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_shows_the_sign_in_form(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee(route('admin.login.submit'), false)
            ->assertSee('name="password"', false);
    }

    public function test_admin_shows_the_sign_in_form_too(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.login.submit'), false)
            ->assertSee('name="password"', false);
    }

    public function test_a_wrong_password_sent_from_admin_comes_back_to_admin_with_the_error(): void
    {
        $admin = User::factory()->admin()->create();

        $this->from('/admin')
            ->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertRedirect('/admin')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_a_signed_in_admin_is_sent_from_admin_to_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertRedirect(route('cms.panel.dashboard'));
    }

    public function test_an_admin_signs_in_and_lands_on_the_cms_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('cms.panel.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_admin_sent_to_the_login_from_a_cms_page_returns_to_it(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get(route('cms.panel.pages.index'))->assertRedirect(route('admin.login'));

        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('cms.panel.pages.index'));
    }

    public function test_a_wrong_password_is_turned_away(): void
    {
        $admin = User::factory()->admin()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_a_user_who_is_not_an_admin_cannot_sign_in(): void
    {
        $user = User::factory()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_signing_in_is_throttled_after_ten_attempts_a_minute(): void
    {
        $admin = User::factory()->admin()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'wrong-password']);
        }

        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_a_signed_in_admin_is_sent_from_the_login_page_to_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.login'))
            ->assertRedirect(route('cms.panel.dashboard'));
    }

    public function test_the_panel_offers_the_admin_a_way_to_sign_out(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('cms.panel.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.logout'), false);
    }

    public function test_an_admin_signs_out_and_is_sent_back_to_the_login_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_the_login_page_paints_with_the_accent_picked_in_the_panel(): void
    {
        config(['cms.branding.accent' => '#E35959']);
        Branding::saveAccent('#004285');

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('--accent: #004285', false)
            ->assertDontSee('--accent: #E35959', false);
    }

    public function test_the_login_page_falls_back_to_the_configured_accent_while_none_is_picked(): void
    {
        config(['cms.branding.accent' => '#E35959']);
        Branding::forgetAccent();

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('--accent: #E35959', false);
    }
}
