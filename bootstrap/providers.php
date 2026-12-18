<?php

use App\Providers\AppServiceProvider;
use Peer\CMS\CMSServiceProvider;

/*
 * The CMS is loaded from its git submodule in packages/cms (see composer.json's
 * autoload), not installed by Composer, so package discovery doesn't register it.
 */
return [
    CMSServiceProvider::class,
    AppServiceProvider::class,
];
