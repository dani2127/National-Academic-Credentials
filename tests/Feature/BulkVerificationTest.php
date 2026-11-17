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
        $subscription = $this->makeSubscription($employer, ['plan_type' => 'premium', 'monthly_quota' => 100]);   // Premium includes bulk

        // Header spelled differently, a short row, an extra-long row and a blank row
        $spreadsheet = Excel::raw(new BulkVerificationResultExport([
            ['ETH-2025-TU-000001', 'Applicant A'],
            ['ETH-2025-TU-000002'],
            ['ETH-0000-XX-000000', 'Applicant C', 'unexpected extra cell'],
            [null, null],
        ], ['Certificate Number', 'Name']), \Maatwebsite\Excel\Excel::XLSX);

        // Uploaded through the page; the queue runs the job straight away in tests
        $this->actingAs($employer)->post(route('employer.verify.bulk'), [
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('upload.xlsx', $spreadsheet),
        ])->assertSessionHas('success');

        $record = BulkVerification::firstOrFail();
        $this->assertSame('completed', $record->status);
        $this->assertSame(1, $record->found_count);
        $this->assertSame(2, $record->not_found_count);
        $this->assertNotEmpty($record->makeVisible('result_data')->result_data, 'results are kept in the database');
        Storage::disk('local')->assertMissing($record->file_path);   // the upload is cleaned up
        $this->assertSame(3, $subscription->fresh()->quota_used, 'the blank row is not charged');
        $this->assertSame(3, Verification::where('verified_by', $employer->id)->where('search_type', 'bulk')->count());

        $this->actingAs($employer)
            ->get(route('employer.verify.download', $record))
            ->assertOk()
            ->assertDownload('upload_results.xlsx');
    }

    public function test_a_wrongly_named_or_damaged_file_gets_a_message_not_a_crash(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['plan_type' => 'premium', 'monthly_quota' => 100]);
        $spreadsheet = Excel::raw(new BulkVerificationResultExport([['ETH-1']], ['Certificate Number']), \Maatwebsite\Excel\Excel::XLSX);

        // A real spreadsheet saved with the wrong ending, and a file that only claims to be Excel
        foreach ([
            \Illuminate\Http\UploadedFile::fake()->createWithContent('list.pdf', $spreadsheet),
            \Illuminate\Http\UploadedFile::fake()->createWithContent('broken.xlsx', substr($spreadsheet, 0, 200)),
        ] as $file) {
            $this->actingAs($employer)->post(route('employer.verify.bulk'), ['file' => $file])->assertSessionHasErrors('file');
        }

        $this->assertSame(0, $subscription->fresh()->quota_used);
        $this->assertSame(0, BulkVerification::count());
    }

    public function test_a_bulk_upload_cannot_go_over_the_quota(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['plan_type' => 'premium', 'monthly_quota' => 100, 'quota_used' => 99]);

        $spreadsheet = Excel::raw(new BulkVerificationResultExport([['ETH-1'], ['ETH-2']], ['Certificate Number']), \Maatwebsite\Excel\Excel::XLSX);
        $this->actingAs($employer)->post(route('employer.verify.bulk'), [
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('upload.xlsx', $spreadsheet),
        ])->assertSessionHas('error');

        $this->assertSame(99, $subscription->fresh()->quota_used);
        $this->assertSame(0, BulkVerification::count());
    }

    public function test_a_failed_bulk_job_gives_the_quota_back(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['quota_used' => 10]);
        $record = BulkVerification::create([
            'user_id' => $employer->id, 'file_path' => 'bulk-uploads/missing.xlsx', 'original_filename' => 'x.xlsx',
            'status' => 'processing', 'total_records' => 4, 'subscription_id' => $subscription->id,
        ]);

        (new ProcessBulkVerification($record))->failed(new \RuntimeException('file gone'));

        $this->assertSame('failed', $record->fresh()->status);
        $this->assertSame(6, $subscription->fresh()->quota_used);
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
