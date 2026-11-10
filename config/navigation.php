<?php

/*
|--------------------------------------------------------------------------
| App navigation — the one place menus are defined
|--------------------------------------------------------------------------
| Rendered by both the desktop sidebar and the mobile bottom bar
| (resources/views/layouts/partials/{sidebar,mobile}-nav.blade.php via App\Support\NavigationMenu),
| so the two can no longer drift apart.
|
| Section: heading, roles (who sees it), items.
| Item:
|   label   menu text (translated with __())
|   icon    Bootstrap Icons name
|   route   route name
|   active  route pattern(s) that highlight it (default: the route itself)
|   roles   optional, narrows the section's roles for this item
|   badge   optional counter key (see NavigationMenu::BADGES)
|   mobile  short label to show it in the mobile bottom bar (omit to keep it sidebar-only)
*/

return [
    [
        'heading' => 'Administration',
        'roles' => ['super-admin'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'speedometer2', 'route' => 'admin.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Manage Users', 'icon' => 'people', 'route' => 'admin.users', 'mobile' => 'Users'],
            ['label' => 'Institutions', 'icon' => 'building', 'route' => 'admin.institutions', 'mobile' => 'Institutions'],
            ['label' => 'Settings', 'icon' => 'gear', 'route' => 'admin.settings'],
        ],
    ],
    [
        'heading' => 'Ministry',
        'roles' => ['ministry-admin', 'super-admin'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'bar-chart-line', 'route' => 'ministry.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Pending Approval', 'icon' => 'hourglass-split', 'route' => 'ministry.credentials.pending', 'badge' => 'ministry_pending', 'mobile' => 'Pending'],
            ['label' => 'All Credentials', 'icon' => 'patch-check', 'route' => 'ministry.credentials', 'active' => ['ministry.credentials', 'ministry.credentials.show'], 'mobile' => 'Credentials'],
            ['label' => 'Fraud Flags', 'icon' => 'shield-exclamation', 'route' => 'ministry.fraud', 'badge' => 'open_fraud'],
            ['label' => 'Error Reports', 'icon' => 'flag', 'route' => 'ministry.error-reports.index', 'active' => 'ministry.error-reports.*'],
            ['label' => 'Payments', 'icon' => 'credit-card', 'route' => 'ministry.payments.index', 'active' => 'ministry.payments.*', 'mobile' => 'Payments'],
            ['label' => 'Analytics', 'icon' => 'graph-up-arrow', 'route' => 'ministry.analytics'],
        ],
    ],
    [
        'heading' => 'HEI Portal',
        'roles' => ['hei-admin', 'hei-registrar', 'hei-dean', 'hei-vp'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'speedometer2', 'route' => 'hei.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Approvals', 'icon' => 'check-circle', 'route' => 'hei.approvals', 'roles' => ['hei-admin', 'hei-dean', 'hei-vp'], 'mobile' => 'Approvals'],
            ['label' => 'Graduates', 'icon' => 'mortarboard', 'route' => 'hei.graduates.index', 'active' => ['hei.graduates.index', 'hei.graduates.show', 'hei.graduates.edit'], 'mobile' => 'Graduates'],
            ['label' => 'Add Graduate', 'icon' => 'plus-circle', 'route' => 'hei.graduates.create', 'roles' => ['hei-admin', 'hei-registrar'], 'mobile' => 'Add'],
            ['label' => 'Error Reports', 'icon' => 'flag', 'route' => 'hei.error-reports.index', 'active' => 'hei.error-reports.*', 'roles' => ['hei-admin']],
            ['label' => 'Staff Requests', 'icon' => 'person-check', 'route' => 'hei.staff-requests.index', 'roles' => ['hei-admin']],
            ['label' => 'Programs', 'icon' => 'journal-bookmark', 'route' => 'hei.programs.index', 'roles' => ['hei-admin']],
        ],
    ],
    [
        'heading' => 'My Credential',
        'roles' => ['graduate'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'house', 'route' => 'graduate.dashboard', 'mobile' => 'Home'],
            ['label' => 'My Credential', 'icon' => 'award', 'route' => 'graduate.credential', 'mobile' => 'Credential'],
            ['label' => 'Report Error', 'icon' => 'flag', 'route' => 'graduate.errors.create', 'mobile' => 'Report'],
        ],
    ],
    [
        'heading' => 'Employer',
        'roles' => ['employer'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'speedometer2', 'route' => 'employer.dashboard', 'mobile' => 'Home'],
            ['label' => 'Verify Credentials', 'icon' => 'search', 'route' => 'employer.verify', 'mobile' => 'Verify'],
            ['label' => 'Bulk History', 'icon' => 'clock-history', 'route' => 'employer.verify.history', 'mobile' => 'History'],
            ['label' => 'Subscription', 'icon' => 'credit-card', 'route' => 'employer.subscriptions.index', 'active' => 'employer.subscriptions.*', 'mobile' => 'Plan'],
        ],
    ],
    [
        'heading' => 'Audit',
        'roles' => ['auditor'],
        'items' => [
            ['label' => 'Overview', 'icon' => 'speedometer2', 'route' => 'auditor.dashboard', 'mobile' => 'Overview'],
            ['label' => 'Audit Logs', 'icon' => 'journal-text', 'route' => 'auditor.logs', 'mobile' => 'Logs'],
        ],
    ],
    [
        'heading' => 'AI Chatbot',
        'roles' => ['chatbot-admin', 'super-admin'],
        'items' => [
            ['label' => 'Bot Dashboard', 'icon' => 'robot', 'route' => 'chatbot.admin.dashboard', 'mobile' => 'Bot'],
            ['label' => 'Knowledge Base', 'icon' => 'book', 'route' => 'chatbot.admin.faqs', 'mobile' => 'FAQs'],
            ['label' => 'Escalations', 'icon' => 'exclamation-triangle', 'route' => 'chatbot.admin.escalations', 'mobile' => 'Escalations'],
            ['label' => 'Conversations', 'icon' => 'chat-left-text', 'route' => 'chatbot.admin.conversations', 'active' => 'chatbot.admin.conversations*'],
            ['label' => 'Diagnostics', 'icon' => 'activity', 'route' => 'chatbot.admin.diagnose'],
        ],
    ],
    [
        'heading' => 'General',
        'roles' => ['*'],
        'items' => [
            ['label' => 'Public Verify', 'icon' => 'qr-code-scan', 'route' => 'public.verify'],
        ],
    ],
];
