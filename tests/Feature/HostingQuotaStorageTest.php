<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Peer\CMS\Support\DiskSpace;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Dashboard's Storage bar measured against the hosting plan rather than
 * the server volume (AppServiceProvider::measureStorageAgainstHostingQuota).
 */
class HostingQuotaStorageTest extends TestCase
{
    private const GIGABYTE = 1024 ** 3;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        // A stand-in for the account's directory, holding a known 3,000 bytes.
        $this->root = storage_path('framework/testing/quota-root');
        File::ensureDirectoryExists($this->root.'/media');
        File::put($this->root.'/media/photo.jpg', str_repeat('x', 2000));
        File::put($this->root.'/dump.sql', str_repeat('x', 1000));
    }

    protected function tearDown(): void
    {
        DiskSpace::sizeUsing(null);
        DiskSpace::measureUsing(null);
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    private function boot(mixed $quota, ?string $root = null): void
    {
        config(['cms.storage.quota' => $quota, 'cms.storage.quota_root' => $root ?? $this->root]);
        Cache::forget('cms.hosting-quota.used');

        (new AppServiceProvider($this->app))->boot();
    }

    public function test_it_reports_the_plan_as_the_size_and_the_account_as_what_is_used(): void
    {
        $this->boot('50G');

        $usage = DiskSpace::usage(base_path());

        $this->assertNotNull($usage);
        $this->assertSame(50 * self::GIGABYTE, $usage['size']);
        $this->assertSame(3000, $usage['used']);
        $this->assertSame(50 * self::GIGABYTE - 3000, $usage['free']);
        $this->assertSame(0, $usage['percent']);
    }

    public function test_an_account_over_its_quota_reports_no_room_left_rather_than_a_negative(): void
    {
        // A quota smaller than the 3,000 bytes on disk.
        $this->boot(2000);

        $usage = DiskSpace::usage(base_path());

        $this->assertSame(2000, $usage['size']);
        $this->assertSame(0, $usage['free']);
        $this->assertSame(2000, $usage['used']);
        $this->assertSame(100, $usage['percent']);
    }

    /**
     * The before-upload check reads the same figures, so an upload that the
     * plan has no room for is refused before anything is written.
     */
    public function test_the_room_for_this_upload_check_is_measured_against_the_plan_too(): void
    {
        $this->boot(5000);

        $this->assertSame(2000, DiskSpace::free(base_path()));

        $this->expectExceptionMessage("There isn't enough free disk space");
        DiskSpace::ensure(base_path(), 4000, 'unpacking the zip');
    }

    /**
     * @return list<array{0: mixed, 1: int}>
     */
    public static function quotaSizes(): array
    {
        return [
            ['50G', 50 * self::GIGABYTE],
            ['50 GB', 50 * self::GIGABYTE],
            ['512M', 512 * 1024 * 1024],
            ['1.5T', (int) (1.5 * 1024 ** 4)],
            [4096, 4096],
        ];
    }

    #[DataProvider('quotaSizes')]
    public function test_it_reads_a_quota_written_as_a_number_or_a_human_size(mixed $quota, int $expected): void
    {
        $this->boot($quota);

        $this->assertSame($expected, DiskSpace::size(base_path()));
    }

    /**
     * @return list<array{0: mixed}>
     */
    public static function unusableQuotas(): array
    {
        return [[null], [''], ['plenty'], [0], [-5]];
    }

    #[DataProvider('unusableQuotas')]
    public function test_without_a_usable_quota_the_real_disk_is_left_alone(mixed $quota): void
    {
        $this->boot($quota);

        // Nothing was overridden, so this is still the server volume's own figure.
        $this->assertSame((int) disk_total_space(base_path()), DiskSpace::size(base_path()));
    }

    public function test_the_scan_is_cached_so_every_panel_screen_does_not_repeat_it(): void
    {
        $this->boot('50G');

        $this->assertSame(3000, DiskSpace::usage(base_path())['used']);

        File::put($this->root.'/late-arrival.bin', str_repeat('x', 500));

        $this->assertSame(3000, DiskSpace::usage(base_path())['used'], 'the cached count is reused');

        Cache::forget('cms.hosting-quota.used');

        $this->assertSame(3500, DiskSpace::usage(base_path())['used'], 'and refreshed once it expires');
    }
}
