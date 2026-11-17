<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\Verification;
use App\Services\SubscriptionService;
use App\Services\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployerController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private SystemSettings $settings
    ) {}

    public function index()
    {
        $user = auth()->user();
        
        $recentVerifications = Verification::with('graduate')
            ->where('verified_by', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $history = $user->bulkVerifications()->latest()->take(10)->get();

        $stats = [
            'total_searches'  => Verification::where('verified_by', $user->id)->count(),
            'verified_found'  => Verification::where('verified_by', $user->id)->where('was_valid', true)->count(),
            'not_found'       => Verification::where('verified_by', $user->id)->where('was_found', false)->count(),
            'bulk_uploads'    => $user->bulkVerifications()->count(),
        ];

        // Get subscription analytics
        $subscriptionAnalytics = $this->subscriptionService->getSubscriptionAnalytics($user);

        return view('employer.dashboard', compact('history', 'stats', 'recentVerifications', 'subscriptionAnalytics'));
    }

    public function verify()
    {
        $user = auth()->user();
        $subscription = $user->activeSubscription();
        
        $recentVerifications = Verification::with('graduate')
            ->where('verified_by', $user->id)
            ->latest()
            ->take(10)
            ->get();

        // Check subscription and quota
        $canVerify = $subscription && $subscription->hasQuotaAvailable();
        $quotaWarning = null;
        
        if ($subscription && $subscription->quota_usage_percent >= 80) {
            $quotaWarning = __('nacvs.quota_warning', ['remaining' => $subscription->remaining_quota]);
        }

        return view('employer.verify', compact('recentVerifications', 'subscription', 'canVerify', 'quotaWarning'));
    }

    public function bulkUpload(Request $request)
    {
        $user = auth()->user();
        $subscription = $user->activeSubscription();

        // Check if user has active subscription
        if (!$subscription) {
            return back()->with('error', __('nacvs.subscription_required_for_bulk'));
        }

        // Check if subscription includes bulk verification
        if (!$subscription->plan || !$subscription->plan->bulk_verification) {
            return back()->with('error', __('nacvs.upgrade_required_for_bulk'));
        }

        // Both the contents and the file name must be Excel: the reader picks its format from the name
        $request->validate(['file' => 'required|mimes:xlsx,xls|extensions:xlsx,xls|max:5120'], [
            'file.mimes' => __('Upload an Excel file (.xlsx or .xls).'),
            'file.extensions' => __('Upload an Excel file (.xlsx or .xls).'),
        ]);

        // Read and count rows before storing. A damaged file gets a message, not an error page.
        try {
            $allRows = \Maatwebsite\Excel\Facades\Excel::toArray([], $request->file('file'));
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => __('We could not read that file. Open it in Excel, save it as .xlsx and try again.')]);
        }
        // Data rows only: skip the header and fully blank rows (same rule as the bulk job)
        $rowCount = collect(array_slice($allRows[0] ?? [], 1))
            ->filter(fn ($row) => array_filter($row, fn ($cell) => $cell !== null && trim((string) $cell) !== ''))
            ->count();

        // Check row limit (Admin → Settings, default NACVS_MAX_BULK)
        $maxRows = $this->settings->int('max_bulk_records');
        if ($rowCount > $maxRows) {
            return back()->withErrors(['file' => __('Bulk file exceeds the :max row limit.', ['max' => $maxRows])]);
        }

        if ($rowCount === 0) {
            return back()->withErrors(['file' => __('The file has no rows to check. Put certificate numbers in column A under a header row.')]);
        }

        // Reserve the quota for every row now, atomically, so two uploads at once can't
        // both slip under the limit (the job only logs the usage)
        if (!$this->subscriptionService->consumeQuota($subscription, $rowCount)) {
            return back()->with('error', __('nacvs.insufficient_quota', [
                'needed' => $rowCount,
                'available' => $subscription->remaining_quota
            ]));
        }

        $path = $request->file('file')->store('bulk-uploads');

        $record = $user->bulkVerifications()->create([
            'file_path'         => $path,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'status'            => 'processing',
            'total_records'     => $rowCount,
            'subscription_id'   => $subscription->id,
        ]);

        // Dispatch job
        \App\Jobs\ProcessBulkVerification::dispatch($record);

        return back()->with('success', __('File uploaded. Results will be ready shortly.'));
    }

    public function history()
    {
        $uploads = auth()->user()->bulkVerifications()->latest()->paginate(20);
        return view('employer.history', compact('uploads'));
    }

    public function download(\App\Models\BulkVerification $bulkVerification)
    {
        // Authorization: ensure the upload belongs to the authenticated user
        abort_if($bulkVerification->user_id !== auth()->id(), 403, 'Unauthorized');
        abort_if($bulkVerification->status !== 'completed', 404, 'Results not ready');
        abort_if(!$bulkVerification->result_file_path, 404, 'Result file not found');

        $name = pathinfo($bulkVerification->original_filename, PATHINFO_FILENAME) . '_results.xlsx';
        $bulkVerification->makeVisible('result_data');
        if ($bulkVerification->result_data) {
            return response(base64_decode($bulkVerification->result_data), 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^A-Za-z0-9._-]/', '_', $name).'"',
            ]);
        }

        // Results made before they were kept in the database

        // Excel::store writes to the default (local) disk, which lives in storage/app/private
        abort_unless(Storage::disk('local')->exists($bulkVerification->result_file_path), 404, 'Result file does not exist');

        return Storage::disk('local')->download(
            $bulkVerification->result_file_path,
            pathinfo($bulkVerification->original_filename, PATHINFO_FILENAME) . '_results.xlsx'
        );
    }
}
