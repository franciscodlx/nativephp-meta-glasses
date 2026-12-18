<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Commands\AndroidKotlinVersion;
use PHPUnit\Framework\TestCase;

class AndroidKotlinVersionTest extends TestCase
{
    public function test_raises_an_older_kotlin(): void
    {
        [$toml, $from] = AndroidKotlinVersion::raise("[versions]\nagp = \"8.13.2\"\nkotlin = \"2.0.0\"\nkotlinx = \"1.0\"\n");

        $this->assertSame('2.0.0', $from);
        $this->assertStringContainsString('kotlin = "2.2.20"', $toml);
        $this->assertStringContainsString('kotlinx = "1.0"', $toml);
    }

    public function test_leaves_a_newer_kotlin_and_a_catalog_without_it(): void
    {
        $this->assertSame(["kotlin = \"2.3.0\"\n", null], AndroidKotlinVersion::raise("kotlin = \"2.3.0\"\n"));
        $this->assertSame(["agp = \"8\"\n", null], AndroidKotlinVersion::raise("agp = \"8\"\n"));
    }
}
