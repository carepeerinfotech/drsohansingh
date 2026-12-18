<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The CMS in packages/cms is a git submodule that Composer doesn't install, so this
 * app has to do what Composer and package discovery would from its composer.json:
 * require its dependencies, autoload its namespaces and register its providers.
 * These fail when the CMS gains one the app hasn't picked up.
 */
class SubmodulePackagesTest extends TestCase
{
    public function test_the_app_requires_the_cms_dependencies(): void
    {
        $required = array_keys(self::composer()['require']);

        $missing = array_diff(array_keys(self::composer('packages/cms/')['require']), $required);

        $this->assertSame([], array_values($missing), 'Add these to the require of composer.json, as packages/cms/composer.json has them.');
    }

    public function test_the_app_autoloads_the_cms_namespaces(): void
    {
        $autoload = self::composer()['autoload']['psr-4'];

        foreach (self::composer('packages/cms/')['autoload']['psr-4'] as $namespace => $path) {
            $this->assertSame("packages/cms/{$path}", $autoload[$namespace] ?? null, "Autoload {$namespace} from packages/cms/{$path} in composer.json.");
        }
    }

    public function test_the_app_registers_the_cms_providers(): void
    {
        $providers = require dirname(__DIR__, 2).'/bootstrap/providers.php';

        foreach (self::composer('packages/cms/')['extra']['laravel']['providers'] ?? [] as $provider) {
            $this->assertContains($provider, $providers, "Register {$provider} in bootstrap/providers.php.");
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function composer(string $directory = ''): array
    {
        return json_decode((string) file_get_contents(dirname(__DIR__, 2)."/{$directory}composer.json"), true, flags: JSON_THROW_ON_ERROR);
    }
}
