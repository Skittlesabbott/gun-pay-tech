<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Laravel Cloud's deploy health check (kube-probe) calls GET /up over plain
 * HTTP on the pod's IP, with no proxy headers. Any response but 200 aborts
 * the deploy, so /up must never redirect.
 */
class HealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'production';
    }

    public function test_up_returns_200_over_http_with_any_host(): void
    {
        foreach (['10.42.7.19', '127.0.0.1:9000', 'random-'.bin2hex(random_bytes(4)).'.example', 'gunpaytech.com'] as $host) {
            $this->get("http://$host/up", ['User-Agent' => 'kube-probe/1.31'])
                ->assertStatus(200);
        }
    }

    public function test_up_is_not_redirected_even_if_proxy_says_http(): void
    {
        $this->get('http://gunpaytech.com/up', ['X-Forwarded-Proto' => 'http'])->assertStatus(200);
    }

    public function test_direct_requests_without_proxy_headers_are_not_redirected(): void
    {
        $this->get('http://10.42.7.19/')->assertOk();
    }

    public function test_visitors_on_plain_http_are_sent_to_https(): void
    {
        $this->get('http://gunpaytech.com/about', ['X-Forwarded-Proto' => 'http'])
            ->assertStatus(301)
            ->assertRedirect('https://gunpaytech.com/about');

        $this->post('http://gunpaytech.com/forms/payroll-quote', [], ['X-Forwarded-Proto' => 'http'])
            ->assertStatus(403);
    }

    public function test_https_visitors_get_the_page_and_hsts(): void
    {
        $this->get('http://gunpaytech.com/about', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertHeader('Strict-Transport-Security');
    }
}
