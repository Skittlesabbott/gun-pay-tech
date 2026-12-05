<?php

namespace Tests\Feature;

use Tests\TestCase;

class FooterDisclosureTest extends TestCase
{
    public function test_every_page_has_the_peo_broker_disclosure(): void
    {
        foreach (glob(public_path('*.html')) as $file) {
            $this->assertStringContainsString(
                'Gun Pay Tech is an independent entity and is not an employee, agent, or fiduciary of Premier PEO Solutions, LLC (&ldquo;Broker&rdquo;) or any Professional Employer Organization (PEO).',
                file_get_contents($file),
                basename($file)
            );
        }
    }

    public function test_no_page_has_a_placeholder_provider_name(): void
    {
        foreach (glob(public_path('*.html')) as $file) {
            $this->assertStringNotContainsString('[provider name]', file_get_contents($file), basename($file));
        }
    }
}
