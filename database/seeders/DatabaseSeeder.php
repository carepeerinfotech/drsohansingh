<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Peer\CMS\Database\Seeders\PageSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The first admin (from ADMIN_EMAIL and ADMIN_PASSWORD), and a published home
     * page at `/`, on the CMS's starter layout.
     */
    public function run(): void
    {
        $this->call([AdminUserSeeder::class, PageSeeder::class]);
    }
}
