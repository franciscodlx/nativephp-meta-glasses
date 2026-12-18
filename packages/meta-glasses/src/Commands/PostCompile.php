<?php

namespace Franciscodlxdev\MetaGlasses\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * post_compile hook. Android: raises Kotlin to what DAT needs
 * (AndroidKotlinVersion). iOS: pins DAT to the tested version (IosSdkVersion).
 */
class PostCompile extends Command
{
    protected $signature = 'meta-glasses:post-compile
                            {--platform=} {--build-path=} {--plugin-path=} {--app-id=} {--config=} {--plugins=}';

    protected $description = 'Adjust the native project for Meta Wearables DAT (Kotlin on Android, SDK version on iOS)';

    public function handle(): int
    {
        return match ($this->option('platform')) {
            'android' => $this->call('meta-glasses:android-kotlin', array_filter([
                '--platform' => 'android',
                '--build-path' => $this->option('build-path'),
            ])),
            'ios' => $this->pinIos((string) $this->option('build-path')),
            default => self::SUCCESS,
        };
    }

    private function pinIos(string $buildPath): int
    {
        $root = $buildPath !== '' && File::isDirectory($buildPath) ? $buildPath : base_path('nativephp/ios');
        $projects = File::glob($root.'/*.xcodeproj/project.pbxproj');
        if ($projects === []) {
            $this->warn('No Xcode project found: pin '.IosSdkVersion::REPOSITORY.' to exactly '.IosSdkVersion::VERSION.' by hand.');

            return self::SUCCESS;
        }
        foreach ($projects as $project) {
            [$content, $changed] = IosSdkVersion::pin(File::get($project));
            if ($changed) {
                File::put($project, $content);
                $this->info('Meta Wearables DAT pinned to '.IosSdkVersion::VERSION.'.');
            }
        }
        $resolved = array_merge(
            File::glob($root.'/*.xcworkspace/xcshareddata/swiftpm/Package.resolved'),
            File::glob($root.'/*.xcodeproj/project.xcworkspace/xcshareddata/swiftpm/Package.resolved'),
        );
        foreach ($resolved as $file) {
            [$content, $changed] = IosSdkVersion::unpinResolved(File::get($file));
            if ($changed) {
                File::put($file, $content);
            }
        }

        return self::SUCCESS;
    }
}
