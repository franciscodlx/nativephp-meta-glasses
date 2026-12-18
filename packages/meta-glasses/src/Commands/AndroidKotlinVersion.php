<?php

namespace Franciscodlxdev\MetaGlasses\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * post_compile hook: Meta Wearables DAT for Android is built with Kotlin 2.2,
 * and Kotlin 2.0 (NativePHP's Android project) cannot read its metadata. The
 * manifest cannot raise the version of a Gradle plugin the project already
 * declares, so this raises `kotlin` in gradle/libs.versions.toml (the Compose
 * compiler plugin follows the same version). A newer version is left alone.
 */
class AndroidKotlinVersion extends Command
{
    protected $signature = 'meta-glasses:android-kotlin
                            {--platform=} {--build-path=} {--plugin-path=} {--app-id=} {--config=} {--plugins=}';

    protected $description = 'Raise the Android Kotlin version to the one Meta Wearables DAT needs';

    public const MINIMUM = '2.2.20';

    public function handle(): int
    {
        if ($this->option('platform') !== 'android') {
            return self::SUCCESS;
        }

        $catalog = $this->findCatalog((string) $this->option('build-path'));
        if ($catalog === null) {
            $this->warn('gradle/libs.versions.toml not found: if the build fails with "incompatible version of Kotlin", set kotlin to '.self::MINIMUM.' or newer.');

            return self::SUCCESS;
        }

        [$content, $from] = self::raise(File::get($catalog));
        if ($from !== null) {
            File::put($catalog, $content);
            $this->info("Kotlin {$from} → ".self::MINIMUM.' (Meta Wearables DAT needs it).');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: string, 1: string|null} the catalog, and the version it had when it was raised
     */
    public static function raise(string $toml): array
    {
        if (! preg_match('/^kotlin\s*=\s*"([^"]+)"/m', $toml, $match)) {
            return [$toml, null];
        }
        if (version_compare($match[1], self::MINIMUM, '>=')) {
            return [$toml, null];
        }

        return [preg_replace('/^kotlin\s*=\s*"[^"]+"/m', 'kotlin = "'.self::MINIMUM.'"', $toml, 1), $match[1]];
    }

    private function findCatalog(string $buildPath): ?string
    {
        foreach ([$buildPath.'/gradle/libs.versions.toml', base_path('nativephp/android/gradle/libs.versions.toml')] as $path) {
            if ($path !== '/gradle/libs.versions.toml' && File::exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
