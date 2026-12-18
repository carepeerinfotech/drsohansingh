<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Peer\CMS\Models\Page;
use Peer\CMS\Support\SiteImporter;

class WebsiteSeeder extends Seeder
{
    /**
     * The Dr. Sohan Singh Eye Hospital site, from database/seeders/website in the CMS's
     * Import Site format: the layout (header, footer, styles and scripts), every page
     * with its SEO tags, and the images and fonts for the media library.
     *
     * The import overwrites pages, the layout and media files, so it only runs while
     * none of the site's inner pages exist yet: seeding again (say, on a deploy) never
     * undoes what was edited in the CMS. The `home` slug isn't counted, as the CMS's
     * starter home page uses it too.
     */
    public function run(): void
    {
        $directory = database_path('seeders/website');
        $slugs = array_diff(array_keys(json_decode(file_get_contents($directory.'/pages.json'), true)), ['home']);

        if (Page::query()->whereIn('slug', $slugs)->exists()) {
            $this->command?->warn('Skipped the website: its pages are already in the CMS.');

            return;
        }

        $summary = app(SiteImporter::class)->importDirectory($directory, backup: false);

        $this->command?->info("Imported {$summary['pages']} pages and {$summary['media']} media files.");
    }
}
