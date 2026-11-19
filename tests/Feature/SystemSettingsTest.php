<?php

namespace Tests\Feature;

use App\Models\FraudFlag;
use App\Models\FraudSignal;
use App\Models\Graduate;
use App\Services\CertificateNumberService;
use App\Services\SystemSettings;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_defaults_come_from_config(): void
    {
        config(['nacvs.max_bulk_records' => 250]);

        $this->assertSame(250, app(SystemSettings::class)->int('max_bulk_records'));
    }

    public function test_admin_can_save_settings_and_they_take_effect(): void
    {
        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('admin.settings.update'), [
                'cert_prefix' => 'moe',
                'fraud_threshold' => 2,
                'max_bulk' => 100,
                'public_checks_per_minute' => 5, 'public_checks_per_hour' => 20, 'public_checks_per_day' => 40,
                'public_miss_limit' => 6, 'public_miss_wait_minutes' => 30, 'fraud_reports_per_day' => 3,
            ])->assertSessionHas('success');

        $settings = app(SystemSettings::class);
        $this->assertSame('MOE', $settings->get('cert_prefix'));
        $this->assertSame(2, $settings->int('fraud_lookup_threshold'));
        $this->assertSame(100, $settings->int('max_bulk_records'));
        $this->assertSame(6, $settings->int('public_miss_limit'));

        $graduate = $this->makeGraduate($this->makeInstitution());
        $this->assertStringStartsWith('MOE-', app(CertificateNumberService::class)->generate($graduate->load('institution')));
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('admin.settings.update'), ['cert_prefix' => 'E1!', 'fraud_threshold' => 0, 'max_bulk' => 1])
            ->assertSessionHasErrors(['cert_prefix', 'fraud_threshold', 'max_bulk']);
    }

    public function test_fraud_threshold_setting_is_used(): void
    {
        app(SystemSettings::class)->save(['fraud_lookup_threshold' => 2]);
        $graduate = $this->makeGraduate($this->makeInstitution(), [
            'status' => Graduate::STATUS_MOE_APPROVED,
            'certificate_number' => 'ETH-2025-TU-000009',
        ]);

        $verifier = app(VerificationService::class);
        $verifier->verify(VerificationService::TYPE_CERTIFICATE, 'ETH-2025-TU-000009', 'certificate_number');
        $this->assertSame(0, FraudSignal::count());

        // A lead for the Ministry, not a fraud mark on the graduate
        $verifier->verify(VerificationService::TYPE_CERTIFICATE, 'ETH-2025-TU-000009', 'certificate_number');
        $this->assertSame(1, FraudSignal::where('graduate_id', $graduate->id)->count());
        $this->assertSame(0, FraudFlag::count());
        $this->assertFalse($graduate->fresh()->is_flagged_for_fraud);
    }
}
