<?php

namespace Tests\Feature;

use Tests\TestCase;

class FaviconTest extends TestCase
{
    public function test_icon_files_exist_and_are_not_empty(): void
    {
        foreach (['favicon.ico', 'favicon-32.png', 'apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertGreaterThan(0, filesize(public_path($file)), $file);
        }
    }

    public function test_every_page_links_to_the_icons(): void
    {
        foreach (glob(public_path('*.html')) as $file) {
            $html = file_get_contents($file);
            $this->assertStringContainsString('rel="icon" href="/favicon.ico"', $html, basename($file));
            $this->assertStringContainsString('rel="apple-touch-icon"', $html, basename($file));
        }
    }
}
