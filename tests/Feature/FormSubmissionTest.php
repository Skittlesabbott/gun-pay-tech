<?php

namespace Tests\Feature;

use App\Mail\SubmissionConfirmation;
use App\Mail\SubmissionReceived;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormSubmissionTest extends TestCase
{
    private bool $turnstilePasses = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'forms.turnstile.secret_key' => 'test-secret',
            'forms.statements.disk' => 'statements-test',
        ]);
        Storage::fake('statements-test', ['serve' => true]);
        Mail::fake();
        Http::fake(['challenges.cloudflare.com/*' => fn () => Http::response(['success' => $this->turnstilePasses])]);
    }

    private function statementData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pat Tester',
            'business' => 'Test Arms & Ammo',
            'phone' => '(512) 555-0100',
            'email' => 'pat@example.com',
            'business_type' => 'FFL dealer',
            'interest' => 'Defender POS',
            'current_processor' => 'Acme Pay',
            'has_pos' => 'yes',
            'pos' => 'Lightspeed',
            'notes' => "Line one\nLine two",
            'website' => '',
            'cf-turnstile-response' => 'token',
        ], $overrides);
    }

    private function payrollData(array $overrides = []): array
    {
        return array_merge([
            'employees' => '5–9',
            'pay_frequency' => 'Weekly',
            'contractors_1099' => 'No',
            'current_payroll' => 'My accountant',
            'benefits' => '',
            'workers_comp' => "No, but I'm looking for affordable coverage",
            'looking_for' => 'PEO',
            'name' => 'Pat Tester',
            'business' => 'Range Day LLC',
            'phone' => '512-555-0100',
            'email' => 'pat@example.com',
            'street' => '1 Main St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip' => '78701',
            'notes' => '',
            'consent' => 'yes',
            'website' => '',
            'cf-turnstile-response' => 'token',
        ], $overrides);
    }

    public function test_statement_review_sends_email_with_private_link(): void
    {
        $file = UploadedFile::fake()->create('march statement.pdf', 500, 'application/pdf');

        $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))
            ->assertOk()
            ->assertJson(['ok' => true, 'message' => "Thanks — we'll be in touch within 1 business day."]);

        $files = Storage::disk('statements-test')->allFiles('statements');
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('#^statements/\d{4}-\d{2}-\d{2}/[0-9a-f-]{36}\.pdf$#', $files[0]);

        Mail::assertSent(SubmissionReceived::class, function (SubmissionReceived $mail) {
            $html = $mail->render();
            $text = $mail->textView ? view($mail->textView, $mail->buildViewData() + ['when' => 'x'])->render() : '';

            return $mail->hasTo('RFP@gunpaytech.com')
                && $mail->hasReplyTo('pat@example.com')
                && $mail->subjectLine === 'Statement review request – Test Arms & Ammo'
                && $mail->statement !== null
                && str_contains($html, 'Business name')
                && str_contains($html, 'Test Arms &amp; Ammo')
                && str_contains($html, 'Yes, I use a POS')
                && str_contains($html, 'Download march statement.pdf')
                && str_contains($html, 'Submitted ')
                && str_contains($text, 'Business name: Test Arms & Ammo');
        });
        Mail::assertSent(SubmissionConfirmation::class, fn ($m) => $m->hasTo('pat@example.com'));
    }

    public function test_statement_is_optional(): void
    {
        $this->postJson('/forms/statement-review', $this->statementData())->assertOk();
        Mail::assertSent(SubmissionReceived::class, fn ($m) => $m->statement === null);
    }

    public function test_required_fields_are_checked_on_the_server(): void
    {
        $this->postJson('/forms/statement-review', $this->statementData([
            'name' => '', 'business' => '', 'email' => 'not-an-email', 'business_type' => '', 'phone' => '123',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'business', 'email', 'business_type', 'phone'])
            ->assertJsonPath('errors.business_type.0', 'Select business type.')
            ->assertJsonPath('errors.name.0', 'Enter your name.');

        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_select_values_must_be_real_options(): void
    {
        $this->postJson('/forms/statement-review', $this->statementData(['business_type' => 'Hacker']))
            ->assertStatus(422)->assertJsonValidationErrors(['business_type']);
    }

    public function test_bad_file_types_are_rejected(): void
    {
        foreach (['virus.exe', 'notes.txt', 'sheet.docx'] as $name) {
            $file = UploadedFile::fake()->create($name, 10);
            $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))
                ->assertStatus(422)
                ->assertJsonPath('errors.statement.0', 'Upload your statement as a PDF, JPG, PNG or HEIC file.');
        }

        // A renamed file: .pdf name, but not actually a PDF.
        // (A real upload object, so the type is detected from the content, as in production.)
        $tmp = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($tmp, "MZ\x90\x00".str_repeat("\0", 60)."This program cannot be run in DOS mode.");
        $fake = new UploadedFile($tmp, 'statement.pdf', 'application/pdf', null, true);
        $this->postJson('/forms/statement-review', $this->statementData(['statement' => $fake]))
            ->assertStatus(422)->assertJsonValidationErrors(['statement']);

        $this->assertEmpty(Storage::disk('statements-test')->allFiles());
        Mail::assertNothingSent();
    }

    public function test_images_are_accepted(): void
    {
        $file = UploadedFile::fake()->image('statement.jpg', 800, 1000);
        $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))->assertOk();
    }

    public function test_real_pdf_and_heic_files_are_accepted(): void
    {
        $samples = [
            'statement.pdf' => "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n",
            'IMG_0001.HEIC' => "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic".str_repeat("\0", 64),
        ];
        foreach ($samples as $name => $bytes) {
            $tmp = tempnam(sys_get_temp_dir(), 'up');
            file_put_contents($tmp, $bytes);
            $file = new UploadedFile($tmp, $name, null, null, true);
            $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))->assertOk();
        }
        $this->assertCount(2, Storage::disk('statements-test')->allFiles('statements'));
    }

    public function test_files_over_10mb_are_rejected(): void
    {
        $file = UploadedFile::fake()->create('big.pdf', 10 * 1024 + 1, 'application/pdf');
        $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))
            ->assertStatus(422)->assertJsonValidationErrors(['statement']);
        Mail::assertNothingSent();
    }

    public function test_honeypot_pretends_success_and_sends_nothing(): void
    {
        $this->postJson('/forms/statement-review', $this->statementData(['website' => 'http://spam.example']))
            ->assertOk()->assertJson(['ok' => true]);
        Mail::assertNothingSent();
    }

    public function test_failed_turnstile_is_rejected(): void
    {
        $this->turnstilePasses = false;

        $this->postJson('/forms/statement-review', $this->statementData())
            ->assertStatus(422)->assertJsonValidationErrors(['cf-turnstile-response']);
        Mail::assertNothingSent();
    }

    public function test_missing_turnstile_secret_fails_closed_in_production(): void
    {
        config(['forms.turnstile.secret_key' => null]);
        $this->app['env'] = 'production';

        $this->post('https://localhost/forms/statement-review', $this->statementData(), ['Accept' => 'application/json'])
            ->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_send_failure_returns_error_and_deletes_file(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $file = UploadedFile::fake()->create('s.pdf', 50, 'application/pdf');

        $this->postJson('/forms/statement-review', $this->statementData(['statement' => $file]))
            ->assertStatus(502)
            ->assertJsonPath('message', fn ($m) => str_contains($m, "couldn't send your request"));

        $this->assertEmpty(Storage::disk('statements-test')->allFiles());
    }

    public function test_payroll_quote_email_has_sections_and_consent(): void
    {
        $this->postJson('/forms/payroll-quote', $this->payrollData())->assertOk();

        Mail::assertSent(SubmissionReceived::class, function (SubmissionReceived $mail) {
            $html = $mail->render();

            return $mail->hasTo('RFP@gunpaytech.com')
                && $mail->hasReplyTo('pat@example.com')
                && $mail->subjectLine === 'Payroll/PEO quote request – Range Day LLC'
                && str_contains($html, '1. Your team')
                && str_contains($html, '2. What are you looking for?')
                && str_contains($html, '3. Contact info')
                && str_contains($html, 'PEO (payroll, workers&#039; compensation insurance, HR and employee benefits)')
                && str_contains($html, 'Consent given: Yes')
                && $mail->consent['at'] !== null;
        });
    }

    public function test_payroll_quote_requires_consent_and_address(): void
    {
        $this->postJson('/forms/payroll-quote', $this->payrollData(['consent' => null, 'zip' => 'abc', 'employees' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['consent', 'zip', 'employees'])
            ->assertJsonPath('errors.consent.0', 'Check the box to agree to be contacted about this request.');
        Mail::assertNothingSent();
    }

    public function test_confirmation_email_can_be_turned_off(): void
    {
        config(['forms.send_confirmation' => false]);
        $this->postJson('/forms/payroll-quote', $this->payrollData())->assertOk();
        Mail::assertNotSent(SubmissionConfirmation::class);
    }

    public function test_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/forms/payroll-quote', $this->payrollData())->assertOk();
        }
        $this->postJson('/forms/payroll-quote', $this->payrollData())->assertStatus(429);
    }

    public function test_unknown_form_is_404(): void
    {
        $this->postJson('/forms/nope', [])->assertNotFound();
    }

    public function test_config_endpoint_exposes_only_the_public_site_key(): void
    {
        config(['forms.turnstile.site_key' => 'public-site-key']);
        $this->getJson('/forms/config')->assertExactJson(['turnstileSiteKey' => 'public-site-key']);
    }

    public function test_pages_are_served(): void
    {
        $pages = [
            '/' => 'Gun Pay Tech – Home',
            '/payments' => 'Gun Pay Tech – Payment Solutions',
            '/defender-pos' => 'Gun Pay Tech – Defender POS',
            '/payroll' => 'Gun Pay Tech – Payroll &amp; PEO',
            '/payroll-quote' => 'Gun Pay Tech – Payroll Quote',
            '/who-we-serve' => 'Gun Pay Tech – Who We Serve',
            '/about' => 'Gun Pay Tech – About',
            '/contact' => 'Gun Pay Tech – Free Comparison',
        ];
        foreach ($pages as $uri => $title) {
            $response = $this->get($uri)->assertOk();
            $this->assertStringContainsString("<title>$title</title>", $response->streamedContent() ?: file_get_contents($response->baseResponse->getFile()->getPathname()));
        }

        $this->get('/about.html')->assertRedirect('/about');
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_every_internal_link_points_to_a_route_or_file(): void
    {
        foreach (glob(public_path('*.html')) as $page) {
            preg_match_all('/(?:href|src)="(\/[^"#]*)"/', file_get_contents($page), $m);
            foreach (array_unique($m[1]) as $link) {
                $path = parse_url($link, PHP_URL_PATH); // ignore ?v=2 cache-busting
                $ok = is_file(public_path(ltrim($path, '/'))) || $this->get($link)->isOk();
                $this->assertTrue($ok, basename($page)." links to $link, which doesn't exist");
            }
            $this->assertDoesNotMatchRegularExpression('/href="[a-z0-9-]+\.html"/', file_get_contents($page), basename($page).' still has a relative .html link');
        }
    }

    public function test_prune_deletes_statements_older_than_30_days(): void
    {
        $disk = Storage::disk('statements-test');
        $old = now('UTC')->subDays(31)->format('Y-m-d');
        $recent = now('UTC')->subDays(29)->format('Y-m-d');
        $disk->put("statements/$old/a.pdf", 'x');
        $disk->put("statements/$recent/b.pdf", 'x');

        $this->artisan('statements:prune')->assertSuccessful();

        $this->assertFalse($disk->exists("statements/$old/a.pdf"));
        $this->assertTrue($disk->exists("statements/$recent/b.pdf"));
    }
}
