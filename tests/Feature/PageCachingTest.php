<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageCachingTest extends TestCase
{
    public function test_pages_tell_browsers_to_check_for_updates(): void
    {
        foreach (['/', '/payments', '/defender-pos', '/it-security'] as $uri) {
            $cacheControl = $this->get($uri)->assertOk()->headers->get('Cache-Control');
            $this->assertStringContainsString('no-cache', $cacheControl, $uri);
            $this->assertStringContainsString('must-revalidate', $cacheControl, $uri);
        }
    }
}
