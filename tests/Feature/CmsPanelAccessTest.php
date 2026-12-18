<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Only admins open the panel: guests are sent to /admin/login, and the app's
 * `accessCms` gate turns other users away, on every environment.
 */
class CmsPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_open_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('cms.panel.dashboard'))
            ->assertOk()
            ->assertSee('id="cms-sidebar"', false);
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get(route('cms.panel.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_guests_are_sent_to_the_admin_login_on_the_local_environment_too(): void
    {
        $this->app['env'] = 'local';

        $this->get(route('cms.panel.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_users_who_are_not_admins_are_turned_away(): void
    {
        $this->app['env'] = 'local';

        $this->actingAs(User::factory()->create())
            ->get(route('cms.panel.dashboard'))
            ->assertForbidden();
    }
}
