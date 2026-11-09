<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class AdminTestEmailTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_super_admin_can_send_a_test_email(): void
    {
        Mail::fake();

        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('admin.mail.test'), ['email' => 'someone@example.com'])
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'someone@example.com'));
    }

    public function test_a_sending_failure_is_shown_not_thrown(): void
    {
        config(['mail.default' => 'brevo', 'mail.mailers.brevo.key' => null]);   // no key: Brevo refuses

        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('admin.mail.test'), ['email' => 'someone@example.com'])
            ->assertSessionHas('error');
    }

    public function test_only_super_admins_can_send_test_emails(): void
    {
        Mail::fake();

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('admin.mail.test'), ['email' => 'someone@example.com'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }
}
