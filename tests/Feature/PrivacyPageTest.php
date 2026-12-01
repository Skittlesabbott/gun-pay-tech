<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    public function test_privacy_page_is_served_at_clean_url(): void
    {
        $response = $this->get('/privacy')->assertOk();
        $this->assertSame(public_path('privacy.html'), $response->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('Effective date: November 30, 2026', file_get_contents(public_path('privacy.html')));
    }

    public function test_old_html_url_redirects_to_clean_url(): void
    {
        $this->get('/privacy.html')->assertRedirect('/privacy');
    }

    public function test_every_page_links_to_the_privacy_policy(): void
    {
        foreach (glob(public_path('*.html')) as $file) {
            $this->assertStringContainsString('href="/privacy"', file_get_contents($file), basename($file));
        }
    }
}
