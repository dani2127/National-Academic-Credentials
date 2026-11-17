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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessBulkVerification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public BulkVerification $record) {}

    public function handle(SubscriptionService $subscriptionService, VerificationService $verifier): void
    {
        // Read the uploaded file (stored on the local disk, i.e. storage/app/private)
        $allRows = Excel::toArray([], Storage::disk('local')->path($this->record->file_path));

        if (empty($allRows) || empty($allRows[0])) {
            throw new \Exception('Empty or invalid Excel file');
        }

        $rows = $allRows[0];
        $headers = [];
        foreach (array_shift($rows) ?? [] as $i => $header) {
            // Unnamed header cells still need a unique key for array_combine
            $headers[] = trim((string) $header) !== '' ? trim((string) $header) : 'Column ' . ($i + 1);
        }
        $keys = array_map(fn ($header) => Str::snake(strtolower($header)), $headers);

        $found = 0;
        $notFound = 0;
        $resultRows = [];

        foreach ($rows as $row) {
            // Skip fully blank rows (Excel often keeps formatted empty rows); they shouldn't use quota
            if (!array_filter($row, fn ($cell) => $cell !== null && trim((string) $cell) !== '')) {
                continue;
            }

            // Rows can be shorter or longer than the header row; pad/trim instead of crashing
            $row = array_pad(array_slice($row, 0, count($headers)), count($headers), null);
            $rowData = array_combine($headers, $row);
            $byKey = array_combine($keys, $row);

            // Match headers like "Certificate Number", "certificate_number", "Fayda ID", "fayda_national_id"
            $certNum = trim((string) ($byKey['certificate_number'] ?? '')) ?: null;
            $faydaId = trim((string) ($byKey['fayda_id'] ?? $byKey['fayda_national_id'] ?? '')) ?: null;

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

        // The results spreadsheet is kept in the database: the free host wipes files on restart
        $spreadsheet = Excel::raw(
            new BulkVerificationResultExport($resultRows, array_merge($headers, ['Result'])),
            \Maatwebsite\Excel\Excel::XLSX
        );

        $this->record->update([
            'status'            => 'completed',
            'found_count'       => $found,
            'not_found_count'   => $notFound,
            'total_records'     => $found + $notFound,
            'result_file_path'  => "bulk-results/{$this->record->id}.xlsx",
            'result_data'       => base64_encode($spreadsheet),
        ]);

        Storage::disk('local')->delete($this->record->file_path);

        // The quota was reserved at upload for every data row; only log the usage here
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

        // Give back the quota reserved at upload: nothing was checked
        if ($this->record->subscription_id) {
            app(SubscriptionService::class)->releaseQuota($this->record->subscription, (int) $this->record->total_records);
        }
    }
}
