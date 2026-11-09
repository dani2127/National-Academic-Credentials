<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;
use Tests\TestCase;

/**
 * Render's free plan blocks SMTP ports, so production mail goes through Brevo's HTTP API.
 */
class BrevoMailerTest extends TestCase
{
    public function test_brevo_mailer_uses_the_http_api(): void
    {
        config(['mail.mailers.brevo.key' => 'xkeysib-test']);

        $transport = Mail::mailer('brevo')->getSymfonyTransport();

        $this->assertInstanceOf(BrevoApiTransport::class, $transport);
        $this->assertStringStartsWith('brevo+api://', (string) $transport);
        $this->assertStringNotContainsString('xkeysib-test', (string) $transport);   // never printed in logs
    }
}
