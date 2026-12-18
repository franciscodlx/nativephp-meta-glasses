<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Commands\IosSdkVersion;
use PHPUnit\Framework\TestCase;

class IosSdkVersionTest extends TestCase
{
    private const PROJECT = <<<'PBX'
		AA /* XCRemoteSwiftPackageReference "meta-wearables-dat-ios.git" */ = {
			isa = XCRemoteSwiftPackageReference;
			repositoryURL = "https://github.com/meta/meta-wearables-dat-ios.git";
			requirement = {
				kind = upToNextMajorVersion;
				minimumVersion = 1.1.0;
			};
		};
		BB /* XCRemoteSwiftPackageReference "ZIPFoundation" */ = {
			isa = XCRemoteSwiftPackageReference;
			repositoryURL = "https://github.com/weichsel/ZIPFoundation";
			requirement = {
				kind = upToNextMajorVersion;
				minimumVersion = 0.9.19;
			};
		};
PBX;

    public function test_pins_dat_to_the_tested_version_and_leaves_other_packages(): void
    {
        [$project, $changed] = IosSdkVersion::pin(self::PROJECT);

        $this->assertTrue($changed);
        $this->assertMatchesRegularExpression('/dat-ios\.git";\s*requirement = \{\s*kind = exactVersion;\s*version = 1\.1\.0;/', $project);
        $this->assertStringContainsString('minimumVersion = 0.9.19;', $project);
        $this->assertSame([$project, false], IosSdkVersion::pin($project));
    }

    public function test_drops_a_resolved_pin_of_another_dat_version_only(): void
    {
        $resolved = json_encode(['pins' => [
            ['identity' => 'meta-wearables-dat-ios', 'location' => 'https://github.com/meta/meta-wearables-dat-ios.git', 'state' => ['version' => '1.2.0']],
            ['identity' => 'zipfoundation', 'location' => 'https://github.com/weichsel/ZIPFoundation', 'state' => ['version' => '0.9.19']],
        ], 'version' => 3]);

        [$json, $changed] = IosSdkVersion::unpinResolved($resolved);
        $this->assertTrue($changed);
        $this->assertSame(['zipfoundation'], array_column(json_decode($json, true)['pins'], 'identity'));

        $tested = json_encode(['pins' => [['location' => 'https://github.com/meta/meta-wearables-dat-ios.git', 'state' => ['version' => '1.1.0']]]]);
        $this->assertSame([$tested, false], IosSdkVersion::unpinResolved($tested));
    }
}
