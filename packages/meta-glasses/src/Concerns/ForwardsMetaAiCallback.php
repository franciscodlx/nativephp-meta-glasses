<?php

namespace Franciscodlxdev\MetaGlasses\Concerns;

use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;

/**
 * For the screen that Meta AI's callback opens (the one at "/" with the
 * default AppLinkURLScheme). On iOS the SDK needs that URL to finish
 * register() and requestCameraPermission(); NativePHP delivers it as a deep
 * link, so the screen hands it over and gets out of the way:
 *
 *     public function mount(): void
 *     {
 *         if ($this->forwardMetaAiCallback()) {
 *             return;
 *         }
 *         // …
 *     }
 *
 * While the app runs, the callback is taken before NativePHP navigates: the
 * screen that started register() or requestCameraPermission() stays on top
 * and receives their GlassesCallCompleted (found on the iPhone: a pushed copy
 * of the screen got the event and the first one kept waiting). On a cold start
 * mount() forwards it; if a copy was pushed anyway it goes back to the first.
 *
 * @mixin \Native\Mobile\Edge\NativeComponent
 */
trait ForwardsMetaAiCallback
{
    /**
     * Warm deep link: forward Meta AI's callback and skip the navigation that
     * would push a second copy of this screen. Every other event goes on.
     */
    protected function dispatchNativeEvent(array $event): void
    {
        if (($event['event'] ?? '') === '__deeplink') {
            $uri = $event['payload']['uri'] ?? null;
            if (is_string($uri) && MetaGlasses::handleCallback($uri) !== null) {
                return;
            }
        }

        parent::dispatchNativeEvent($event);
    }

    protected function forwardMetaAiCallback(): bool
    {
        $query = $this->query();
        if (! is_array($query) || ! array_key_exists('metaWearablesAction', $query)) {
            return false;
        }

        $path = $this->nativeRouter?->currentUri() ?? '/';
        $path = strtok($path, '?') ?: '/';
        MetaGlasses::handleCallback($path.'?'.http_build_query($query));

        if (($this->nativeRouter?->stackDepth() ?? 1) > 1) {
            $this->back();
        }

        return true;
    }
}
