<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * The first admin, from ADMIN_EMAIL and ADMIN_PASSWORD (config auth.admin).
     * Does nothing while either is empty.
     */
    public function run(): void
    {
        ['email' => $email, 'password' => $password] = config('auth.admin');

        if (blank($email) || blank($password)) {
            return;
        }

        $admin = User::firstOrNew(['email' => $email]);

        $admin->forceFill([
            'name' => $admin->name ?? 'Admin',
            'password' => $password,
            'is_admin' => true,
        ])->save();
    }
}
