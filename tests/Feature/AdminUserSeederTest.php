<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_admin_from_the_configured_email_and_password(): void
    {
        config(['auth.admin' => ['email' => 'owner@example.com', 'password' => 'secret-password']]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'owner@example.com')->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('secret-password', $admin->password));
    }

    public function test_it_makes_an_existing_user_with_that_email_the_admin_and_keeps_their_name(): void
    {
        $user = User::factory()->create(['name' => 'Asha', 'email' => 'owner@example.com']);
        config(['auth.admin' => ['email' => 'owner@example.com', 'password' => 'secret-password']]);

        $this->seed(AdminUserSeeder::class);

        $user->refresh();
        $this->assertSame(1, User::count());
        $this->assertSame('Asha', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_it_does_nothing_while_the_email_or_password_is_empty(): void
    {
        foreach ([['email' => 'owner@example.com', 'password' => null], ['email' => '', 'password' => 'secret-password']] as $admin) {
            config(['auth.admin' => $admin]);

            $this->seed(AdminUserSeeder::class);
        }

        $this->assertSame(0, User::count());
    }
}
