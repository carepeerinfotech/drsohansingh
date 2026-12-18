<?php

// Only the keys that differ from the CMS defaults; the CMS fills in the rest.
return [

    'branding' => ['accent' => '#E35959'],

    // Admins sign in at /admin/login (routes/web.php): guests are sent there, and the
    // accessCms gate (AppServiceProvider) lets only admins in.
    // The site: the CMS serves `/` and every unmatched URL; routes/web.php still wins.
    'routes' => [
        'panel' => ['middleware' => ['web', 'auth']],
        'site' => ['enabled' => true],
    ],

    'auth' => ['logout_route' => 'admin.logout'],

    // Shared hosting leaves disk_total_space() reporting the whole server volume, so
    // the Dashboard's Storage bar reads the host's disk rather than the plan. Set
    // CMS_STORAGE_QUOTA to the plan's allowance ("50G", "50 GB" or a byte count) and
    // AppServiceProvider measures against that instead. Empty uses the real disk.
    // CMS_STORAGE_QUOTA_ROOT is what gets counted as used, the install by default;
    // point it at the account's home directory where the quota covers more than this site.
    'storage' => [
        'quota' => env('CMS_STORAGE_QUOTA'),
        'quota_root' => env('CMS_STORAGE_QUOTA_ROOT'),
    ],

];
