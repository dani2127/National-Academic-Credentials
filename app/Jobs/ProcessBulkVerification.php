<?php

namespace App\Jobs;

use App\Models\BulkVerification;
use App\Exports\BulkVerificationResultExport;
use App\Services\SubscriptionService;
use App\Services\VerificationService;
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

    public function handle(SubscriptionService $subscriptionService, VerificationService $verifier): void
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

            // Same rules as a single lookup: a revoked or rejected record is "Not Valid", not "Verified"
            [$type, $query] = $certNum
                ? [VerificationService::TYPE_CERTIFICATE, (string) $certNum]
                : [VerificationService::TYPE_FAYDA, (string) $faydaId];

            $result = $verifier->verify($type, $query, 'bulk', [
                'verified_by'     => $this->record->user_id,
                'subscription_id' => $this->record->subscription_id,
                'is_premium'      => $this->record->subscription_id !== null,
                'verifier_ip'     => '0.0.0.0', // Bulk verifications don't have individual IPs
            ]);

            $rowData['Result'] = $result->label();
            $result->valid() ? $found++ : $notFound++;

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
