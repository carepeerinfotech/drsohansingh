<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The first admin (from ADMIN_EMAIL and ADMIN_PASSWORD), and the hospital's
     * website: its layout, pages and media, with the home page at `/`.
     */
    public function run(): void
    {
        $this->call([AdminUserSeeder::class, WebsiteSeeder::class]);
    }
}
