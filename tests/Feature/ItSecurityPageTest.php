<?php

namespace Tests\Feature;

use Tests\TestCase;

class ItSecurityPageTest extends TestCase
{
    public function test_it_security_page_is_served_at_clean_url(): void
    {
        $response = $this->get('/it-security')->assertOk();
        $this->assertSame(public_path('it-security.html'), $response->baseResponse->getFile()->getPathname());

        $html = file_get_contents(public_path('it-security.html'));
        $this->assertStringContainsString('<title>IT &amp; Cybersecurity for Gun Shops | Gun Pay Tech</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_old_html_url_redirects_to_clean_url(): void
    {
        $this->get('/it-security.html')->assertRedirect('/it-security');
    }

    public function test_every_page_links_to_it_security_and_lists_it_support(): void
    {
        foreach (glob(public_path('*.html')) as $file) {
            $html = file_get_contents($file);
            $name = basename($file);
            $this->assertStringContainsString('href="/it-security"', $html, $name);
            $this->assertStringContainsString('IT support: My IT Masters', $html, $name);
            $this->assertStringContainsString('href="tel:+13525590960"', $html, $name);
            $this->assertStringContainsString('provided by My IT Masters, Gainesville, FL.', $html, $name);
        }
    }
}
