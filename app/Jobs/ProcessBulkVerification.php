<?php

namespace App\Jobs;

use App\Models\BulkVerification;
use App\Models\Graduate;
use App\Models\Verification;
use App\Exports\BulkVerificationResultExport;
use App\Services\SubscriptionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessBulkVerification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public BulkVerification $record) {}

    public function handle(SubscriptionService $subscriptionService): void
    {
        // Read the uploaded file
        $allRows = Excel::toArray([], storage_path('app/' . $this->record->file_path));
        
        if (empty($allRows) || empty($allRows[0])) {
            throw new \Exception('Empty or invalid Excel file');
        }

        $rows = $allRows[0];
        $headers = array_shift($rows); // Remove header row

        $found = 0;
        $notFound = 0;
        $resultRows = [];

        foreach ($rows as $row) {
            // Map row by headers
            $rowData = array_combine($headers, $row);
            
            // Extract certificate_number and fayda_id (try both exact and title case keys)
            $certNum = $rowData['certificate_number'] 
                ?? $rowData['Certificate Number'] 
                ?? $rowData['Certificate_Number']
                ?? null;
            $faydaId = $rowData['fayda_id'] 
                ?? $rowData['Fayda ID'] 
                ?? $rowData['Fayda_ID']
                ?? null;

            // If neither field is provided, mark as not found
            if (!$certNum && !$faydaId) {
                $notFound++;
                $rowData['Result'] = 'Not Found';
                $resultRows[] = array_values($rowData);
                continue;
            }

            // Search for graduate (moe_approved only)
            $graduate = Graduate::where('status', Graduate::STATUS_MOE_APPROVED)
                ->where(function($q) use ($certNum, $faydaId) {
                    if ($certNum) {
                        $q->where('certificate_number', $certNum);
                    }
                    if ($faydaId) {
                        $q->orWhere('fayda_national_id', $faydaId);
                    }
                })
                ->first();

            // Create verification record
            Verification::create([
                'search_query'        => $certNum ?? $faydaId,
                'search_type'         => 'bulk',
                'verified_by_user_id' => $this->record->user_id,
                'was_found'           => (bool) $graduate,
                'was_valid'           => (bool) $graduate?->isVerified(),
                'graduate_id'         => $graduate?->id,
                'verifier_ip'         => '0.0.0.0', // Bulk verifications don't have individual IPs
            ]);

            // Add result column
            $rowData['Result'] = $graduate ? 'Verified' : 'Not Found';
            $graduate ? $found++ : $notFound++;
            
            $resultRows[] = array_values($rowData);
        }

        // Export result file
        $resultPath = "bulk-results/{$this->record->id}.xlsx";
        Excel::store(
            new BulkVerificationResultExport($resultRows, array_merge($headers, ['Result'])),
            $resultPath
        );

        // Update record with completion status
        $this->record->update([
            'status'            => 'completed',
            'found_count'       => $found,
            'not_found_count'   => $notFound,
            'total_records'     => $found + $notFound,
            'result_file_path'  => $resultPath,
        ]);

        // Record subscription usage if applicable
        if ($this->record->subscription_id) {
            $subscriptionService->recordBulkVerificationUsage(
                $this->record->subscription,
                $this->record->id,
                $found + $notFound
            );
        }
    }

    public function failed(Throwable $e): void
    {
        $this->record->update([
            'status'        => 'failed',
            'error_message' => $e->getMessage(),
        ]);
    }
}
