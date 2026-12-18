<?php

namespace Franciscodlxdev\MetaGlasses\Commands;

/**
 * NativePHP writes every Swift package as "up to next major", so Xcode takes
 * the newest Meta Wearables DAT 1.x. A newer SDK can require a newer DAT app on
 * the glasses: DAT 1.2.0 made every session fail with
 * datAppOnTheGlassesUpdateRequired on glasses that worked with 1.1.0 (found on
 * the iPhone). This pins the package to the version the library was tested with.
 */
final class IosSdkVersion
{
    public const VERSION = '1.1.0';

    public const REPOSITORY = 'meta-wearables-dat-ios';

    /**
     * @return array{0: string, 1: bool} the project, and whether it changed
     */
    public static function pin(string $pbxproj): array
    {
        $pattern = '/(repositoryURL\s*=\s*"[^"]*'.preg_quote(self::REPOSITORY, '/').'[^"]*";\s*requirement\s*=\s*\{)([^}]*)(\})/';
        $pinned = "\n\t\t\t\tkind = exactVersion;\n\t\t\t\tversion = ".self::VERSION.";\n\t\t\t";

        $changed = false;
        $result = preg_replace_callback($pattern, function (array $m) use ($pinned, &$changed) {
            if (preg_match('/kind\s*=\s*exactVersion;\s*version\s*=\s*'.preg_quote(self::VERSION, '/').';/', $m[2])) {
                return $m[0];
            }
            $changed = true;

            return $m[1].$pinned.$m[3];
        }, $pbxproj);

        return [$result ?? $pbxproj, $changed];
    }

    /**
     * Drops the DAT pin from a Package.resolved that holds another version, so
     * Xcode resolves the pinned one again.
     *
     * @return array{0: string, 1: bool}
     */
    public static function unpinResolved(string $json): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! isset($data['pins']) || ! is_array($data['pins'])) {
            return [$json, false];
        }
        $before = count($data['pins']);
        $data['pins'] = array_values(array_filter($data['pins'], fn ($pin) => ! (
            str_contains((string) ($pin['location'] ?? ''), self::REPOSITORY)
            && ($pin['state']['version'] ?? null) !== self::VERSION
        )));
        if (count($data['pins']) === $before) {
            return [$json, false];
        }

        return [json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n", true];
    }
}
