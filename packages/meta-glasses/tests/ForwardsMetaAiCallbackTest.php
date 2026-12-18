<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Concerns\ForwardsMetaAiCallback;

/** Stands in for NativeComponent: records the events it would handle (a deep link = navigation). */
class FakeScreen
{
    /** @var list<array> */
    public array $handled = [];

    protected function dispatchNativeEvent(array $event): void
    {
        $this->handled[] = $event;
    }

    public function receive(array $event): void
    {
        $this->dispatchNativeEvent($event);
    }
}

final class ScreenWithCallback extends FakeScreen
{
    use ForwardsMetaAiCallback;
}

final class ForwardsMetaAiCallbackTest extends TestCase
{
    public function test_a_warm_meta_ai_callback_is_forwarded_without_navigating(): void
    {
        $screen = new ScreenWithCallback;
        $screen->receive(['event' => '__deeplink', 'payload' => ['uri' => '/?metaWearablesAction=requestPermission&permission_granted=true']]);

        $this->assertSame([], $screen->handled);
        $this->assertSame('handleUrl', $this->lastCall()['method']);
        $this->assertSame(['url' => 'miapp://?metaWearablesAction=requestPermission&permission_granted=true'], $this->lastCall()['args']);
    }

    public function test_other_deep_links_and_events_go_on_as_usual(): void
    {
        $screen = new ScreenWithCallback;
        $screen->receive(['event' => '__deeplink', 'payload' => ['uri' => '/profile?tab=1']]);
        $screen->receive(['event' => 'GlassesStatusChanged', 'payload' => ['status' => []]]);

        $this->assertCount(2, $screen->handled);
        $this->assertSame([], $this->bridge->calls);
    }
}
