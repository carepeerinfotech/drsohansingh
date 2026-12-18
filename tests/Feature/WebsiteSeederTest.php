<?php

namespace Tests\Feature;

use Database\Seeders\WebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Peer\CMS\Models\Layout;
use Peer\CMS\Models\Media;
use Peer\CMS\Models\Page;
use Tests\TestCase;

class WebsiteSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('cms.media.disk'));
    }

    public function test_it_serves_an_inner_page_in_the_hospital_layout_with_its_seo_tags(): void
    {
        $this->seed(WebsiteSeeder::class);

        $this->get('/retina')
            ->assertOk()
            ->assertSee('<title>Retina Care and Surgery | Dr. Sohan Singh Eye Hospital, Amritsar</title>', false)
            ->assertSee('<link rel="canonical" href="https://www.drsohansingheyehospital.com/retina">', false)
            ->assertSee('<main id="main" data-section="/specialities">', false)
            ->assertSee('<a href="/dr-preetam-singh">Dr. Preetam Singh</a>', false)
            ->assertSee('src="/media/images/logo-line.png"', false)
            ->assertDontSee('.html"', false);
    }

    public function test_it_puts_the_site_images_and_fonts_in_the_media_library(): void
    {
        $this->seed(WebsiteSeeder::class);

        Storage::disk(config('cms.media.disk'))->assertExists(['images/logo-line.png', 'fonts/figtree.woff2']);
        $this->assertSame(1, Media::query()->where('kind', 'folder')->where('name', 'images')->count());
    }

    public function test_it_replaces_the_cms_starter_home_page(): void
    {
        Page::factory()->create(['slug' => 'home', 'is_home' => true, 'html' => '<p>Starter</p>']);

        $this->seed(WebsiteSeeder::class);

        $home = Page::query()->where('is_home', true)->sole();
        $this->assertSame('home', $home->slug);
        $this->assertStringContainsString('Expert Retina Surgery Here Since 1979', $home->html);
        $this->assertSame(23, Page::count());
    }

    public function test_seeding_again_keeps_what_was_edited_in_the_cms(): void
    {
        $this->seed(WebsiteSeeder::class);
        Page::query()->where('slug', 'retina')->update(['html' => '<p>Edited</p>', 'status' => 'draft']);
        $counts = [Page::count(), Layout::count(), Media::count()];

        $this->seed(WebsiteSeeder::class);

        $retina = Page::query()->where('slug', 'retina')->sole();
        $this->assertSame('<p>Edited</p>', $retina->html);
        $this->assertSame('draft', $retina->status);
        $this->assertSame($counts, [Page::count(), Layout::count(), Media::count()]);
    }
}
