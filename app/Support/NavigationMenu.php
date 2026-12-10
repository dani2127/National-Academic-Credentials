<?php

namespace App\Support;

use App\Models\ChatbotEscalation;
use App\Models\EmployerProfile;
use App\Models\ErrorReport;
use App\Models\GraduateCorrection;
use App\Models\FraudFlag;
use App\Models\Graduate;
use App\Models\SubscriptionPayment;
use App\Models\User;

/**
 * Turns config/navigation.php into the menu a given user sees.
 * Used by the sidebar and the mobile bottom bar (layouts/nacvs.blade.php).
 */
class NavigationMenu
{
    /**
     * Small counters shown next to menu items. Only computed when the item is visible.
     * key => [badge style, [[model, scope, scope...], ...]]; the counts are added up.
     */
    private const BADGES = [
        // Matches the Ministry "Pending Approval" page: records the institution has fully approved
        'ministry_pending' => ['warning text-dark', [[Graduate::class, 'vpApproved']]],
        // Matches the Fraud page: open fraud flags + open fraud reports from the chat assistant
        'open_fraud'       => ['danger', [[FraudFlag::class, 'open'], [ChatbotEscalation::class, 'fraudReports', 'open']]],
        // Matches the Payments page: receipts waiting for the Ministry to check
        'pending_payments'  => ['warning text-dark', [[SubscriptionPayment::class, 'awaitingVerification']]],
        // Matches the Employer Requests page
        'employer_requests' => ['warning text-dark', [[EmployerProfile::class, 'awaitingReview']]],
        // Matches the Staff Accounts page: staff at universities without an official email domain
        'staff_checks'      => ['warning text-dark', [[User::class, 'awaitingMinistryStaffCheck']]],
        // Matches the Graduate Error Reports page: reports nobody has acted on (own university for HEI staff)
        'error_reports'     => ['warning text-dark', [[ErrorReport::class, 'needsAction']]],
        // Corrections waiting for this user's step: Dean, Vice President or Ministry
        'corrections'       => ['warning text-dark', [[GraduateCorrection::class, 'awaitingStepOf']]],
    ];

    /** Bottom bar size on phones (plus the "Menu" button). */
    private const MOBILE_LIMIT = 4;

    /** @var array<int, array{heading: string, items: array}>|null */
    private ?array $sections = null;

    public function __construct(private ?User $user) {}

    /**
     * Sections and items this user may see, with route URLs, active state and badges resolved.
     */
    public function sections(): array
    {
        if ($this->sections !== null || !$this->user) {
            return $this->sections ??= [];
        }

        $sections = [];
        foreach (config('navigation') as $section) {
            if (!$this->allowed($section['roles'])) {
                continue;
            }

            $items = [];
            foreach ($section['items'] as $item) {
                if (isset($item['roles']) && !$this->allowed($item['roles'])) {
                    continue;
                }
                $items[] = $this->resolve($item);
            }

            if ($items) {
                $sections[] = ['heading' => $section['heading'], 'items' => $items];
            }
        }

        return $this->sections = $sections;
    }

    /**
     * Items for the mobile bottom bar: the ones marked `mobile` in the user's main
     * (first) section. Everything else stays one tap away behind "Menu".
     */
    public function mobileItems(): array
    {
        return collect($this->sections()[0]['items'] ?? [])
            ->filter(fn ($item) => $item['mobile'] !== null)
            ->take(self::MOBILE_LIMIT)
            ->values()
            ->all();
    }

    private function allowed(array $roles): bool
    {
        return in_array('*', $roles, true) || $this->user->hasAnyRole($roles);
    }

    private function resolve(array $item): array
    {
        $badge = null;
        if (isset($item['badge'], self::BADGES[$item['badge']])) {
            [$style, $sources] = self::BADGES[$item['badge']];
            $count = 0;
            foreach ($sources as $source) {
                $scopes = $source;
                $query = array_shift($scopes)::query();
                foreach ($scopes as $scope) {
                    // Scopes that need to know who is looking (own university) take the user
                    $query->{$scope}($this->user);
                }
                $count += $query->count();
            }
            $badge = $count > 0 ? ['count' => $count, 'style' => $style] : null;
        }

        return [
            'label'  => $item['label'],
            'icon'   => $item['icon'],
            'route'  => $item['route'],
            'url'    => route($item['route']),
            'active' => request()->routeIs(...(array) ($item['active'] ?? $item['route'])),
            'badge'  => $badge,
            'mobile' => $item['mobile'] ?? null,
        ];
    }
}
