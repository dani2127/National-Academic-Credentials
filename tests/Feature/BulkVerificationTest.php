<?php

namespace Tests\Feature;

use App\Exports\BulkVerificationResultExport;
use App\Jobs\ProcessBulkVerification;
use App\Models\BulkVerification;
use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class BulkVerificationTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        Storage::fake('local');
    }

    public function test_bulk_file_is_processed_with_messy_rows(): void
    {
        $hei = $this->makeInstitution();
        $this->makeGraduate($hei, ['status' => Graduate::STATUS_MOE_APPROVED, 'certificate_number' => 'ETH-2025-TU-000001']);
        $this->makeGraduate($hei, ['status' => Graduate::STATUS_REVOKED, 'certificate_number' => 'ETH-2025-TU-000002']);

        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['plan_type' => 'premium', 'monthly_quota' => 100]);

        // Header spelled differently, a short row, an extra-long row and a blank row
        Excel::store(new BulkVerificationResultExport([
            ['ETH-2025-TU-000001', 'Applicant A'],
            ['ETH-2025-TU-000002'],
            ['ETH-0000-XX-000000', 'Applicant C', 'unexpected extra cell'],
            [null, null],
        ], ['Certificate Number', 'Name']), 'bulk-uploads/upload.xlsx', 'local');

        $record = BulkVerification::create([
            'user_id' => $employer->id,
            'file_path' => 'bulk-uploads/upload.xlsx',
            'original_filename' => 'upload.xlsx',
            'status' => 'processing',
            'total_records' => 3,
            'subscription_id' => $subscription->id,
        ]);

        ProcessBulkVerification::dispatchSync($record);

        $record->refresh();
        $this->assertSame('completed', $record->status);
        $this->assertSame(1, $record->found_count);
        $this->assertSame(2, $record->not_found_count);
        Storage::disk('local')->assertExists($record->result_file_path);
        $this->assertSame(3, $subscription->fresh()->quota_used, 'the blank row is not charged');
        $this->assertSame(3, Verification::where('verified_by', $employer->id)->where('search_type', 'bulk')->count());

        $this->actingAs($employer)
            ->get(route('employer.verify.download', $record))
            ->assertOk()
            ->assertDownload('upload_results.xlsx');
    }

    public function test_employer_dashboard_counts_their_own_checks(): void
    {
        $employer = $this->makeUser('employer');
        Verification::create(['search_type' => 'certificate_number', 'search_query' => 'X', 'was_found' => true, 'was_valid' => true, 'verified_by' => $employer->id]);
        Verification::create(['search_type' => 'certificate_number', 'search_query' => 'Y', 'was_found' => false, 'was_valid' => false, 'verified_by' => $employer->id]);

        $response = $this->actingAs($employer)->get(route('employer.dashboard'))->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['total_searches']);
        $this->assertSame(1, $stats['verified_found']);
        $this->assertSame(1, $stats['not_found']);

        $this->actingAs($employer)->get(route('employer.verify'))->assertOk()->assertSee('Not found');
    }
}
