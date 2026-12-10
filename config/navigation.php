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
|   icon    Phosphor icon name (ph-duotone)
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
            ['label' => 'Dashboard', 'icon' => 'gauge', 'route' => 'admin.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Manage Users', 'icon' => 'users', 'route' => 'admin.users', 'mobile' => 'Users'],
            ['label' => 'Institutions', 'icon' => 'buildings', 'route' => 'admin.institutions', 'mobile' => 'Institutions'],
            ['label' => 'Reports', 'icon' => 'file-text', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*'],
            ['label' => 'Settings', 'icon' => 'gear-six', 'route' => 'admin.settings'],
        ],
    ],
    [
        'heading' => 'Ministry',
        'roles' => ['ministry-admin', 'super-admin'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'chart-line', 'route' => 'ministry.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Pending Approval', 'icon' => 'hourglass-medium', 'route' => 'ministry.credentials.pending', 'badge' => 'ministry_pending', 'mobile' => 'Pending'],
            ['label' => 'All Credentials', 'icon' => 'seal-check', 'route' => 'ministry.credentials', 'active' => ['ministry.credentials', 'ministry.credentials.show'], 'mobile' => 'Credentials'],
            ['label' => 'Fraud Flags', 'icon' => 'shield-warning', 'route' => 'ministry.fraud', 'badge' => 'open_fraud'],
            ['label' => 'Graduate Error Reports', 'icon' => 'flag', 'route' => 'ministry.error-reports.index', 'active' => 'ministry.error-reports.*', 'badge' => 'error_reports'],
            ['label' => 'Corrections', 'icon' => 'pencil-simple-line', 'route' => 'ministry.corrections.index', 'badge' => 'corrections'],
            ['label' => 'Employer Requests', 'icon' => 'buildings', 'route' => 'ministry.employer-requests.index', 'badge' => 'employer_requests'],
            ['label' => 'Staff Accounts', 'icon' => 'user-check', 'route' => 'ministry.staff.index', 'badge' => 'staff_checks'],
            ['label' => 'Payments', 'icon' => 'credit-card', 'route' => 'ministry.payments.index', 'active' => 'ministry.payments.*', 'badge' => 'pending_payments', 'mobile' => 'Payments'],
            ['label' => 'Analytics', 'icon' => 'trend-up', 'route' => 'ministry.analytics'],
            ['label' => 'Reports', 'icon' => 'file-text', 'route' => 'ministry.reports.index', 'active' => 'ministry.reports.*'],
        ],
    ],
    [
        'heading' => 'HEI Portal',
        'roles' => ['hei-admin', 'hei-registrar', 'hei-dean', 'hei-vp'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'gauge', 'route' => 'hei.dashboard', 'mobile' => 'Dashboard'],
            ['label' => 'Approvals', 'icon' => 'check-circle', 'route' => 'hei.approvals', 'roles' => ['hei-dean', 'hei-vp'], 'mobile' => 'Approvals'],
            ['label' => 'Graduates', 'icon' => 'graduation-cap', 'route' => 'hei.graduates.index', 'active' => ['hei.graduates.index', 'hei.graduates.show', 'hei.graduates.edit'], 'mobile' => 'Graduates'],
            ['label' => 'Add Graduate', 'icon' => 'plus-circle', 'route' => 'hei.graduates.create', 'roles' => ['hei-admin', 'hei-registrar'], 'mobile' => 'Add'],
            ['label' => 'Graduate Error Reports', 'icon' => 'flag', 'route' => 'hei.error-reports.index', 'active' => 'hei.error-reports.*', 'roles' => ['hei-admin', 'hei-registrar'], 'badge' => 'error_reports'],
            ['label' => 'Corrections', 'icon' => 'pencil-simple-line', 'route' => 'hei.corrections.index', 'badge' => 'corrections'],
            ['label' => 'Staff', 'icon' => 'user-check', 'route' => 'hei.staff.index', 'active' => ['hei.staff.*', 'hei.staff-requests.*'], 'roles' => ['hei-admin', 'hei-vp']],
            ['label' => 'Programs', 'icon' => 'book-bookmark', 'route' => 'hei.programs.index', 'roles' => ['hei-admin']],
        ],
    ],
    [
        'heading' => 'My Credential',
        'roles' => ['graduate'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'house', 'route' => 'graduate.dashboard', 'mobile' => 'Home'],
            ['label' => 'My Credential', 'icon' => 'medal', 'route' => 'graduate.credential', 'mobile' => 'Credential'],
            ['label' => 'Report Error', 'icon' => 'flag', 'route' => 'graduate.errors.create', 'mobile' => 'Report'],
            ['label' => 'Let employers find me', 'icon' => 'briefcase', 'route' => 'graduate.talent'],
        ],
    ],
    [
        'heading' => 'Employer',
        'roles' => ['employer'],
        'items' => [
            ['label' => 'Dashboard', 'icon' => 'gauge', 'route' => 'employer.dashboard', 'mobile' => 'Home'],
            ['label' => 'Verify Credentials', 'icon' => 'magnifying-glass', 'route' => 'employer.verify', 'mobile' => 'Verify'],
            ['label' => 'Bulk History', 'icon' => 'clock-counter-clockwise', 'route' => 'employer.verify.history', 'mobile' => 'History'],
            ['label' => 'Find Graduates', 'icon' => 'users-three', 'route' => 'employer.talent.index', 'active' => 'employer.talent.*'],
            ['label' => 'Subscription', 'icon' => 'credit-card', 'route' => 'employer.subscriptions.index', 'active' => 'employer.subscriptions.*', 'mobile' => 'Plan'],
            ['label' => 'Organisation', 'icon' => 'buildings', 'route' => 'employer.organisation'],
        ],
    ],
    [
        'heading' => 'Audit',
        'roles' => ['auditor'],
        'items' => [
            ['label' => 'Overview', 'icon' => 'gauge', 'route' => 'auditor.dashboard', 'mobile' => 'Overview'],
            ['label' => 'Audit Logs', 'icon' => 'notepad', 'route' => 'auditor.logs', 'mobile' => 'Logs'],
        ],
    ],
    [
        'heading' => 'AI Chatbot',
        'roles' => ['chatbot-admin', 'super-admin'],
        'items' => [
            ['label' => 'Bot Dashboard', 'icon' => 'robot', 'route' => 'chatbot.admin.dashboard', 'mobile' => 'Bot'],
            ['label' => 'Knowledge Base', 'icon' => 'book-open', 'route' => 'chatbot.admin.faqs', 'mobile' => 'FAQs'],
            ['label' => 'Escalations', 'icon' => 'warning', 'route' => 'chatbot.admin.escalations', 'mobile' => 'Escalations'],
            ['label' => 'Conversations', 'icon' => 'chat-text', 'route' => 'chatbot.admin.conversations', 'active' => 'chatbot.admin.conversations*'],
            ['label' => 'Diagnostics', 'icon' => 'pulse', 'route' => 'chatbot.admin.diagnose'],
        ],
    ],
    [
        'heading' => 'General',
        'roles' => ['*'],
        'items' => [
            ['label' => 'Public Verify', 'icon' => 'scan', 'route' => 'public.verify'],
        ],
    ],
];
