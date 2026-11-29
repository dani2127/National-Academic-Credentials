<?php

namespace App\Services\Reports;

use App\Models\ApprovalWorkflow;
use App\Models\ChatbotEscalation;
use App\Models\EmployerProfile;
use App\Models\ErrorReport;
use App\Models\FraudSignal;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\Report;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Models\Verification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Counts the numbers for a report. Everything here comes from the database; the AI only
 * turns these numbers into sentences (ReportWriter).
 *
 * A row is [label, current, previous]: current is the report period, previous the period of
 * the same length just before it. Rows describing the situation right now (for example
 * "waiting for the Ministry") have no previous value (null).
 */
class ReportData
{
    /** @return array{start: CarbonImmutable, end: CarbonImmutable, sections: array, institutions: array, attention: array} */
    public function collect(string $period, string $audience, ?CarbonImmutable $end = null): array
    {
        $hours = Report::PERIODS[$period][1];
        // The database keeps whole seconds: end at the next whole second so anything recorded
        // in the current second is counted
        $end ??= CarbonImmutable::now('UTC')->startOfSecond()->addSecond();
        $start = $end->subHours($hours);
        $prevStart = $start->subHours($hours);

        $now = [$start, $end];
        $before = [$prevStart, $start];

        $sections = [
            'credentials' => [
                'title' => 'Credentials',
                'rows' => [
                    ['Records entered by universities', $this->countCreated(Graduate::query(), $now), $this->countCreated(Graduate::query(), $before)],
                    ['Approved by Deans', $this->actions(['dean_approved'], $now), $this->actions(['dean_approved'], $before)],
                    ['Approved by Vice Presidents', $this->actions(['vp_approved'], $now), $this->actions(['vp_approved'], $before)],
                    ['Certificates issued by the Ministry', $this->actions(['moe_approved'], $now), $this->actions(['moe_approved'], $before)],
                    ['Records rejected', $this->actions(['dean_rejected', 'vp_rejected', 'hei_rejected', 'moe_rejected'], $now), $this->actions(['dean_rejected', 'vp_rejected', 'hei_rejected', 'moe_rejected'], $before)],
                    ['Certificates revoked', $this->actions(['revoked'], $now), $this->actions(['revoked'], $before)],
                    ['Waiting at universities now', Graduate::whereIn('status', [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED])->count(), null],
                    ['Waiting for the Ministry now', Graduate::vpApproved()->count(), null],
                ],
            ],
            'verification' => [
                'title' => 'Verification checks',
                'rows' => [
                    ['Certificate checks', $this->countCreated(Verification::query(), $now), $this->countCreated(Verification::query(), $before)],
                    ['Checks of numbers that do not exist', $this->countCreated(Verification::where('was_found', false), $now), $this->countCreated(Verification::where('was_found', false), $before)],
                ],
            ],
            'fraud' => [
                'title' => 'Fraud and errors',
                'rows' => [
                    ['New suspicious-activity signals', $this->countCreated(FraudSignal::query(), $now), $this->countCreated(FraudSignal::query(), $before)],
                    ['Open suspicious-activity signals now', FraudSignal::open()->count(), null],
                    ['New public fraud reports', $this->countCreated(ChatbotEscalation::fraudReports(), $now), $this->countCreated(ChatbotEscalation::fraudReports(), $before)],
                    ['Open public fraud reports now', ChatbotEscalation::fraudReports()->open()->count(), null],
                    ['New error reports from graduates', $this->countCreated(ErrorReport::query(), $now), $this->countCreated(ErrorReport::query(), $before)],
                    ['Error reports resolved', $this->countBetween(ErrorReport::where('status', ErrorReport::STATUS_RESOLVED), 'resolved_at', $now), $this->countBetween(ErrorReport::where('status', ErrorReport::STATUS_RESOLVED), 'resolved_at', $before)],
                    ['Open error reports now', ErrorReport::whereIn('status', [ErrorReport::STATUS_OPEN, ErrorReport::STATUS_UNDER_REVIEW])->count(), null],
                ],
            ],
            'employers' => [
                'title' => 'Employers and payments',
                'rows' => [
                    ['New employer sign-ups', $this->countCreated(EmployerProfile::query(), $now), $this->countCreated(EmployerProfile::query(), $before)],
                    ['Employers approved', $this->countBetween(EmployerProfile::where('status', EmployerProfile::STATUS_APPROVED), 'reviewed_at', $now), $this->countBetween(EmployerProfile::where('status', EmployerProfile::STATUS_APPROVED), 'reviewed_at', $before)],
                    ['Employer requests waiting now', EmployerProfile::awaitingReview()->count(), null],
                    ['Payments completed', $this->countBetween(SubscriptionPayment::completed(), 'paid_at', $now), $this->countBetween(SubscriptionPayment::completed(), 'paid_at', $before)],
                    ['Money received (ETB)', $this->sumBetween(SubscriptionPayment::completed(), 'paid_at', $now), $this->sumBetween(SubscriptionPayment::completed(), 'paid_at', $before)],
                    ['Receipts waiting for the Ministry now', SubscriptionPayment::awaitingVerification()->count(), null],
                ],
            ],
            'staff' => [
                'title' => 'University staff accounts',
                'rows' => [
                    ['Staff added by universities', $this->countCreated(User::whereNotNull('invited_by'), $now), $this->countCreated(User::whereNotNull('invited_by'), $before)],
                    ['Staff waiting for a Vice President now', User::whereNotNull('invited_by')->whereNull('staff_confirmed_at')->whereNull('invited_at')->whereNull('email_verified_at')->count(), null],
                    ['Staff waiting for the Ministry now', User::awaitingMinistryStaffCheck()->count(), null],
                ],
            ],
        ];

        if ($audience === Report::AUDIENCE_SUPER_ADMIN) {
            $sections['system'] = [
                'title' => 'Accounts and system',
                'rows' => [
                    ['New user accounts', $this->countCreated(User::query(), $now), $this->countCreated(User::query(), $before)],
                    ['Role changes by the super admin', $this->activity('Changed role of %', $now), $this->activity('Changed role of %', $before)],
                    ['Accounts switched on or off', $this->activity('User % activated', $now) + $this->activity('User % deactivated', $now), $this->activity('User % activated', $before) + $this->activity('User % deactivated', $before)],
                    ['Staff email domain changes', $this->activity('Staff email domain changed', $now), $this->activity('Staff email domain changed', $before)],
                    ['System settings changes', $this->activity('System settings updated', $now), $this->activity('System settings updated', $before)],
                    ['Failed background jobs (emails, bulk checks)', $this->failedJobs($now), $this->failedJobs($before)],
                ],
            ];
        }

        $institutions = $this->institutions($now);

        return [
            'start' => $start,
            'end' => $end,
            'sections' => $sections,
            'institutions' => $institutions,
            'attention' => $this->attention($sections, $audience),
        ];
    }

    private function countCreated($query, array $range): int
    {
        return $this->countBetween($query, 'created_at', $range);
    }

    private function countBetween($query, string $column, array $range): int
    {
        return (clone $query)->where($column, '>=', $range[0])->where($column, '<', $range[1])->count();
    }

    private function sumBetween($query, string $column, array $range): float
    {
        return round((float) (clone $query)->where($column, '>=', $range[0])->where($column, '<', $range[1])->sum('amount'), 2);
    }

    private function actions(array $actions, array $range): int
    {
        return $this->countCreated(ApprovalWorkflow::whereIn('action', $actions), $range);
    }

    private function activity(string $description, array $range): int
    {
        return DB::table('activity_log')->where('description', 'like', $description)
            ->where('created_at', '>=', $range[0])->where('created_at', '<', $range[1])->count();
    }

    private function failedJobs(array $range): int
    {
        return DB::table('failed_jobs')->where('failed_at', '>=', $range[0])->where('failed_at', '<', $range[1])->count();
    }

    /** Per university: activity in the period and what is waiting now. Busiest first. */
    private function institutions(array $range): array
    {
        $rows = [];
        foreach (HigherEducationInstitution::orderBy('name')->get(['id', 'name', 'short_name']) as $hei) {
            $graduates = Graduate::where('institution_id', $hei->id);
            $row = [
                'name' => $hei->name,
                'entered' => $this->countCreated($graduates, $range),
                'issued' => $this->countCreated(ApprovalWorkflow::where('action', 'moe_approved')
                    ->whereHas('graduate', fn ($g) => $g->where('institution_id', $hei->id)), $range),
                'waiting_university' => (clone $graduates)->whereIn('status', [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED])->count(),
                'waiting_ministry' => (clone $graduates)->where('status', Graduate::STATUS_VP_APPROVED)->count(),
            ];
            if (array_sum(array_slice($row, 1)) > 0) {
                $rows[] = $row;
            }
        }

        usort($rows, fn ($a, $b) => ($b['waiting_university'] + $b['waiting_ministry']) <=> ($a['waiting_university'] + $a['waiting_ministry'])
            ?: $b['entered'] <=> $a['entered']);

        return $rows;
    }

    /**
     * The "needs attention" list. Written by rules, not by the AI, so it is always reliable.
     *
     * @return array<int, string>
     */
    private function attention(array $sections, string $audience): array
    {
        $value = fn (string $section, string $label) => collect($sections[$section]['rows'] ?? [])->firstWhere(0, $label)[1] ?? 0;
        $items = [];

        if ($waiting = $value('credentials', 'Waiting for the Ministry now')) {
            $oldest = Graduate::vpApproved()->min('vp_approved_at');
            $days = $oldest ? (int) CarbonImmutable::parse($oldest)->diffInDays(CarbonImmutable::now()) : 0;
            $items[] = trans_choice(':count credential is waiting for Ministry approval|:count credentials are waiting for Ministry approval', $waiting, ['count' => $waiting])
                .($days > 0 ? ' '.trans_choice('(the oldest for :days day).|(the oldest for :days days).', $days, ['days' => $days]) : '.');
        }
        if ($n = $value('fraud', 'Open public fraud reports now')) {
            $items[] = trans_choice(':count public fraud report is open.|:count public fraud reports are open.', $n, ['count' => $n]);
        }
        if ($n = $value('fraud', 'Open suspicious-activity signals now')) {
            $items[] = trans_choice(':count suspicious-activity signal is open.|:count suspicious-activity signals are open.', $n, ['count' => $n]);
        }
        if ($n = $value('employers', 'Receipts waiting for the Ministry now')) {
            $items[] = trans_choice(':count payment receipt is waiting to be checked.|:count payment receipts are waiting to be checked.', $n, ['count' => $n]);
        }
        if ($n = $value('employers', 'Employer requests waiting now')) {
            $items[] = trans_choice(':count employer request is waiting for review.|:count employer requests are waiting for review.', $n, ['count' => $n]);
        }
        if ($n = $value('staff', 'Staff waiting for the Ministry now')) {
            $items[] = trans_choice(':count new staff member is waiting for Ministry approval.|:count new staff members are waiting for Ministry approval.', $n, ['count' => $n]);
        }
        if ($n = $value('fraud', 'Open error reports now')) {
            $items[] = trans_choice(':count error report from graduates is still open.|:count error reports from graduates are still open.', $n, ['count' => $n]);
        }
        if ($audience === Report::AUDIENCE_SUPER_ADMIN) {
            if ($n = $value('system', 'Failed background jobs (emails, bulk checks)')) {
                $items[] = trans_choice(':count background job failed in this period: check the email settings and the log.|:count background jobs failed in this period: check the email settings and the log.', $n, ['count' => $n]);
            }
            if ($n = $value('system', 'Role changes by the super admin')) {
                $items[] = trans_choice(':count role change was made: check it was expected.|:count role changes were made: check they were expected.', $n, ['count' => $n]);
            }
        }

        return $items;
    }
}
