<?php

namespace App\Providers;

use App\Models\User;
use FilesystemIterator;
use Fruitcake\LaravelDebugbar\LaravelDebugbar;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Peer\CMS\Support\DiskSpace;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('accessCms', fn (User $user): bool => $user->is_admin);

        $this->linkDebugbarToCmsDebugMode();
        $this->measureStorageAgainstHostingQuota();
    }

    /**
     * Shared hosting gives the account a quota but leaves disk_total_space()
     * reporting the whole server volume, so the CMS's Storage bar reads the
     * host's 1.9 TB where the plan allows 50 GB. With CMS_STORAGE_QUOTA set
     * (config/cms.php), the plan is the size and what the account already holds
     * is what's used. Both of DiskSpace's hooks are replaced together, so the
     * Dashboard, the panel header's warning and the room-for-this-upload check
     * all read the same figures.
     */
    private function measureStorageAgainstHostingQuota(): void
    {
        $quota = self::bytes(config('cms.storage.quota'));

        if ($quota === null) {
            return;
        }

        DiskSpace::sizeUsing(fn (): int => $quota);
        DiskSpace::measureUsing(fn (): int => max(0, $quota - self::accountBytesUsed()));
    }

    /**
     * A size as a byte count, from an integer or a string like "50G" or "50 GB".
     * Null for anything else, which leaves the real disk being measured.
     */
    private static function bytes(mixed $size): ?int
    {
        if (is_int($size) || is_float($size)) {
            return $size > 0 ? (int) $size : null;
        }

        if (! is_string($size) || preg_match('/^\s*([\d.]+)\s*([KMGTP]?)B?\s*$/i', $size, $match) !== 1) {
            return null;
        }

        $bytes = (int) ((float) $match[1] * 1024 ** strpos('BKMGTP', strtoupper($match[2]) ?: 'B'));

        return $bytes > 0 ? $bytes : null;
    }

    /**
     * What the account already holds, counted once and kept for a quarter of an
     * hour: the panel's header asks for this on every screen.
     *
     * ponytail: a recursive scan of the install, which is close enough where the
     * account serves one site. Point CMS_STORAGE_QUOTA_ROOT at the home directory,
     * or warm this cache from cron, if the scan has to count more than that.
     */
    private static function accountBytesUsed(): int
    {
        return Cache::remember('cms.hosting-quota.used', now()->addMinutes(15), function (): int {
            $root = (string) (config('cms.storage.quota_root') ?: base_path());

            if (! is_dir($root)) {
                return 0;
            }

            $bytes = 0;
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY,
                RecursiveIteratorIterator::CATCH_GET_CHILD,
            );

            // A file deleted mid-scan reports no size rather than failing the count.
            foreach ($files as $file) {
                $bytes += $file->isFile() ? (int) @$file->getSize() : 0;
            }

            return $bytes;
        });
    }

    /**
     * Shows the debugbar while the CMS's Debug mode (Settings → General → App) is on, production
     * included. The CMS applies that setting to app.debug in its own RouteMatched listener,
     * registered before this one. The debugbar is only resolved where config/debugbar.php let it boot.
     */
    private function linkDebugbarToCmsDebugMode(): void
    {
        Event::listen(RouteMatched::class, function (): void {
            if (! $this->app->resolved(LaravelDebugbar::class)) {
                return;
            }

            $debugbar = $this->app->make(LaravelDebugbar::class);

            if (config('app.debug') && LaravelDebugbar::canBeEnabled()) {
                $debugbar->enable();
            } else {
                $debugbar->disable();
            }
        });
    }
}
