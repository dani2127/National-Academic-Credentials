<?php

use App\Http\Controllers\Admin\SuperAdminController;
use App\Http\Controllers\Auditor\AuditorController;
use App\Http\Controllers\ChapaWebhookController;
use App\Http\Controllers\ChatbotAdmin\ChatbotAdminController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Credential\CertificateDeliveryController;
use App\Http\Controllers\Credential\CorrectionController;
use App\Http\Controllers\Employer\EmployerController;
use App\Http\Controllers\Employer\OrganisationController;
use App\Http\Controllers\Employer\SubscriptionController;
use App\Http\Controllers\Employer\TalentSearchController;
use App\Http\Controllers\Graduate\GraduateDashboardController;
use App\Http\Controllers\Graduate\TalentProfileController;
use App\Http\Controllers\HEI\ErrorReportController as HeiErrorReportController;
use App\Http\Controllers\HEI\GraduateController;
use App\Http\Controllers\HEI\HEIDashboardController;
use App\Http\Controllers\HEI\ProgramController;
use App\Http\Controllers\HEI\StaffController;
use App\Http\Controllers\HEI\StaffRequestController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Ministry\CredentialController;
use App\Http\Controllers\Ministry\EmployerRequestController;
use App\Http\Controllers\Ministry\ErrorReportController as MinistryErrorReportController;
use App\Http\Controllers\Ministry\FraudController;
use App\Http\Controllers\Ministry\MinistryDashboardController;
use App\Http\Controllers\Ministry\PaymentController;
use App\Http\Controllers\Ministry\StaffAccountController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Public\VerificationController;
use Illuminate\Support\Facades\Route;

// ============================================================
// PUBLIC ROUTES
// ============================================================
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Language switcher (no auth required)
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');

Route::get('/verify', [VerificationController::class, 'index'])->name('public.verify');
// Rate limited (AppServiceProvider): stops scraping and keeps fraud statistics meaningful
Route::post('/verify/search', [VerificationController::class, 'search'])->middleware('throttle:public-lookup')->name('public.verify.search');
Route::get('/verify/{certificate}', [VerificationController::class, 'show'])->middleware('throttle:public-lookup')->name('public.verify.show');
Route::get('/verify/{graduate}/certificate.pdf', [VerificationController::class, 'downloadCertificate'])
    ->middleware('signed')
    ->name('public.certificate.download');

// ============================================================
// AUTHENTICATED — Role-based dashboards
// ============================================================

// Fallback dashboard (redirects to role dashboard)
Route::middleware(['auth', 'verified'])->get('/dashboard', function () {
    $route = auth()->user()->getDashboardRoute();

    return $route === 'profile.edit'
        ? redirect()->route($route)->with('role_notice', 'Your account is waiting for an administrator to assign your role.')
        : redirect()->route($route);
})->name('dashboard');

// ── PROFILE (from Breeze) ───────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:super-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'index'])->name('dashboard');
        Route::get('/users', [SuperAdminController::class, 'users'])->name('users');
        Route::post('/users', [SuperAdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/role', [SuperAdminController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/toggle', [SuperAdminController::class, 'toggleUser'])->name('users.toggle');
        Route::get('/institutions', [SuperAdminController::class, 'institutions'])->name('institutions');
        Route::post('/institutions', [SuperAdminController::class, 'storeInstitution'])->name('institutions.store');
        Route::put('/institutions/{institution}/email-domain', [SuperAdminController::class, 'updateEmailDomain'])->name('institutions.email-domain');
        // Summary reports (ReportController): numbers counted by NACVS, summary written by AI
        Route::get('/reports', [ReportController::class, 'index'])->defaults('audience', 'super-admin')->name('reports.index');
        Route::post('/reports', [ReportController::class, 'store'])->defaults('audience', 'super-admin')->middleware('throttle:6,1')->name('reports.store');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->defaults('audience', 'super-admin')->name('reports.show');
        Route::get('/reports/{report}/pdf', [ReportController::class, 'pdf'])->defaults('audience', 'super-admin')->name('reports.pdf');
        Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/cache/clear', [SuperAdminController::class, 'clearCaches'])->name('cache.clear');
        Route::post('/mail/test', [SuperAdminController::class, 'sendTestEmail'])
            ->middleware('throttle:5,1')->name('mail.test');
    });

// ── MINISTRY ADMIN ─────────────────────────────────────────
Route::middleware(['auth', 'role:ministry-admin|super-admin'])
    ->prefix('ministry')
    ->name('ministry.')
    ->group(function () {
        Route::get('/dashboard', [MinistryDashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [MinistryDashboardController::class, 'analytics'])->name('analytics');
        Route::get('/analytics/data', [MinistryDashboardController::class, 'analyticsData'])->name('analytics.data');

        // Staff accounts added by universities: notices, and approval where the university
        // has no official email domain (StaffAccountController)
        Route::get('/staff', [StaffAccountController::class, 'index'])->name('staff.index');
        Route::post('/staff/{user}/approve', [StaffAccountController::class, 'approve'])->name('staff.approve');
        Route::post('/staff/{user}/decline', [StaffAccountController::class, 'decline'])->name('staff.decline');

        // Summary reports (ReportController): numbers counted by NACVS, summary written by AI
        Route::get('/reports', [ReportController::class, 'index'])->defaults('audience', 'ministry')->name('reports.index');
        Route::post('/reports', [ReportController::class, 'store'])->defaults('audience', 'ministry')->middleware('throttle:6,1')->name('reports.store');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->defaults('audience', 'ministry')->name('reports.show');
        Route::get('/reports/{report}/pdf', [ReportController::class, 'pdf'])->defaults('audience', 'ministry')->name('reports.pdf');

        // Credential review
        Route::get('/credentials', [CredentialController::class, 'index'])->name('credentials');
        Route::get('/credentials/pending', [CredentialController::class, 'pending'])->name('credentials.pending');
        Route::get('/credentials/{graduate}', [CredentialController::class, 'show'])->name('credentials.show');
        Route::post('/credentials/{graduate}/approve', [CredentialController::class, 'approve'])->name('credentials.approve');
        Route::post('/credentials/{graduate}/reject', [CredentialController::class, 'reject'])->name('credentials.reject');
        Route::post('/credentials/{graduate}/revoke', [CredentialController::class, 'revoke'])->name('credentials.revoke');

        // Certificate delivery tracking (shared controller; GraduatePolicy::trackDelivery)
        Route::post('/credentials/{graduate}/delivery/dispatch', [CertificateDeliveryController::class, 'markDispatched'])->name('credentials.delivery.dispatch');
        Route::post('/credentials/{graduate}/delivery/deliver', [CertificateDeliveryController::class, 'markDelivered'])->name('credentials.delivery.deliver');
        Route::post('/credentials/{graduate}/delivery/return', [CertificateDeliveryController::class, 'markReturned'])->name('credentials.delivery.return');

        // Fraud
        Route::get('/fraud', [FraudController::class, 'index'])->name('fraud');
        Route::post('/fraud/{flag}/resolve', [FraudController::class, 'resolve'])->name('fraud.resolve');
        Route::post('/fraud/reports/{report}/resolve', [FraudController::class, 'resolveReport'])->name('fraud.reports.resolve');
        Route::post('/fraud/signals/{signal}/review', [FraudController::class, 'reviewSignal'])->name('fraud.signals.review');

        // Error reports (status changes shared with HEI; ErrorReportPolicy)
        Route::get('/error-reports', [MinistryErrorReportController::class, 'index'])->name('error-reports.index');
        Route::get('/error-reports/{errorReport}', [MinistryErrorReportController::class, 'show'])->name('error-reports.show');
        // Corrections of issued credentials: the Ministry's step comes after the Dean and VP
        Route::get('/corrections', [CorrectionController::class, 'index'])->name('corrections.index');
        Route::post('/corrections/{correction}/approve', [CorrectionController::class, 'approve'])->name('corrections.approve');
        Route::post('/corrections/{correction}/reject', [CorrectionController::class, 'reject'])->name('corrections.reject');

        // Employer sign-ups: the organisation's TIN and trade license are checked here
        Route::get('/employer-requests', [EmployerRequestController::class, 'index'])->name('employer-requests.index');
        Route::get('/employer-requests/{profile}/license', [EmployerRequestController::class, 'license'])->name('employer-requests.license');
        Route::post('/employer-requests/{profile}/approve', [EmployerRequestController::class, 'approve'])->name('employer-requests.approve');
        Route::post('/employer-requests/{profile}/reject', [EmployerRequestController::class, 'reject'])->name('employer-requests.reject');

        // Payment Management
        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [PaymentController::class, 'index'])->name('index');
            Route::get('/all', [PaymentController::class, 'all'])->name('all');
            Route::get('/analytics', [PaymentController::class, 'analytics'])->name('analytics');
            Route::get('/{payment}', [PaymentController::class, 'show'])->name('show');
            Route::get('/{payment}/download-proof', [PaymentController::class, 'downloadProof'])->name('download-proof');
            Route::post('/{payment}/verify', [PaymentController::class, 'verify'])->name('verify');
            Route::post('/{payment}/refund', [PaymentController::class, 'refund'])->name('refund');
        });
    });

// ── HEI ADMIN + REGISTRAR + DEAN + VP ──────────────────────────────────
Route::middleware(['auth', 'role:hei-admin|hei-dean|hei-vp|hei-registrar|super-admin'])
    ->prefix('hei')
    ->name('hei.')
    ->group(function () {
        Route::get('/dashboard', [HEIDashboardController::class, 'index'])->name('dashboard');

        // Graduates CRUD (GraduatePolicy limits staff to their own institution)
        Route::get('/graduates', [GraduateController::class, 'index'])->name('graduates.index');
        // Registrars (and the HEI admin) enter records; deans and VPs only review them
        Route::middleware('role:hei-admin|hei-registrar|super-admin')->group(function () {
            Route::get('/graduates/create', [GraduateController::class, 'create'])->name('graduates.create');
            Route::post('/graduates', [GraduateController::class, 'store'])->name('graduates.store');
        });
        Route::get('/graduates/{graduate}', [GraduateController::class, 'show'])->name('graduates.show');
        Route::get('/graduates/{graduate}/edit', [GraduateController::class, 'edit'])->name('graduates.edit');
        Route::put('/graduates/{graduate}', [GraduateController::class, 'update'])->name('graduates.update');

        // HEI Approvals — Dean and VP (the HEI Admin manages the university, it does not approve)
        Route::middleware('role:hei-dean|hei-vp|super-admin')->group(function () {
            Route::get('/approvals', [HEIDashboardController::class, 'approvals'])->name('approvals');
            Route::post('/graduates/{graduate}/approve', [GraduateController::class, 'heiApprove'])->name('graduates.approve');
            Route::post('/graduates/{graduate}/reject', [GraduateController::class, 'heiReject'])->name('graduates.reject');
        });

        // Staff: the HEI Admin adds registrars and deans, the Vice President confirms them
        // (StaffController). The super admin can confirm when a university has no Vice President.
        Route::middleware('role:hei-admin|hei-vp|super-admin')
            ->get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::middleware('role:hei-vp|super-admin')->group(function () {
            Route::post('/staff/{user}/confirm', [StaffController::class, 'confirm'])->name('staff.confirm');
            Route::post('/staff/{user}/decline', [StaffController::class, 'decline'])->name('staff.decline');
            // Switching an account back on gives access again, so only the VP can
            Route::post('/staff/{user}/switch-on', [StaffController::class, 'switchOn'])->name('staff.switch-on');
        });
        // Switching off only takes access away: the HEI Admin or the VP (e.g. someone left)
        Route::middleware(['role:hei-admin|hei-vp|super-admin', 'throttle:20,1'])
            ->post('/staff/{user}/switch-off', [StaffController::class, 'switchOff'])->name('staff.switch-off');

        // Graduate error reports: the registrar or HEI Admin (the people who enter graduate data)
        // checks each one, then corrects the record or dismisses the report (CorrectionService)
        Route::middleware('role:hei-admin|hei-registrar|super-admin')->group(function () {
            Route::get('/error-reports', [HeiErrorReportController::class, 'index'])->name('error-reports.index');
            Route::get('/error-reports/{errorReport}', [HeiErrorReportController::class, 'show'])->name('error-reports.show');
            Route::post('/error-reports/{errorReport}/under-review', [HeiErrorReportController::class, 'markUnderReview'])->name('error-reports.under-review');
            Route::post('/error-reports/{errorReport}/correct', [HeiErrorReportController::class, 'correct'])->middleware('throttle:20,1')->name('error-reports.correct');
            Route::post('/error-reports/{errorReport}/dismiss', [HeiErrorReportController::class, 'dismiss'])->name('error-reports.dismiss');
        });

        // Corrections of issued credentials: everyone at the university sees them, the Dean and
        // the VP approve their step
        Route::get('/corrections', [CorrectionController::class, 'index'])->name('corrections.index');
        Route::middleware('role:hei-dean|hei-vp|super-admin')->group(function () {
            Route::post('/corrections/{correction}/approve', [CorrectionController::class, 'approve'])->name('corrections.approve');
            Route::post('/corrections/{correction}/reject', [CorrectionController::class, 'reject'])->name('corrections.reject');
        });

        // HEI Admin only: delivery tracking for their own institution
        Route::middleware('role:hei-admin|super-admin')->group(function () {
            Route::post('/graduates/{graduate}/delivery/dispatch', [CertificateDeliveryController::class, 'markDispatched'])->name('graduates.delivery.dispatch');
            Route::post('/graduates/{graduate}/delivery/deliver', [CertificateDeliveryController::class, 'markDelivered'])->name('graduates.delivery.deliver');
            Route::post('/graduates/{graduate}/delivery/return', [CertificateDeliveryController::class, 'markReturned'])->name('graduates.delivery.return');

            // The university's staff: the HEI Admin adds registrars and deans by invitation
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::post('/staff/{user}/resend', [StaffController::class, 'resend'])->name('staff.resend');

            // Staff who signed up themselves before the public form was closed to staff
            Route::get('/staff-requests', [StaffRequestController::class, 'index'])->name('staff-requests.index');
            Route::post('/staff-requests/{user}/approve', [StaffRequestController::class, 'approve'])->name('staff-requests.approve');
            Route::post('/staff-requests/{user}/reject', [StaffRequestController::class, 'reject'])->name('staff-requests.reject');

            // The university's own program list for the graduate form
            Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
            Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
            Route::post('/programs/import-national', [ProgramController::class, 'importNational'])->name('programs.import');
            Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
            Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
        });
    });

// ── GRADUATE ───────────────────────────────────────────────
Route::middleware(['auth', 'role:graduate|super-admin'])
    ->prefix('graduate')
    ->name('graduate.')
    ->group(function () {
        Route::get('/dashboard', [GraduateDashboardController::class, 'index'])->name('dashboard');
        Route::get('/credential', [GraduateDashboardController::class, 'credential'])->name('credential');
        Route::get('/credential/pdf', [GraduateDashboardController::class, 'downloadPdf'])->name('credential.pdf');
        Route::get('/credential/qr', [GraduateDashboardController::class, 'qrPage'])->name('credential.qr');
        Route::get('/credential/qr.svg', [GraduateDashboardController::class, 'qrCode'])->name('credential.qr.svg');
        Route::get('/errors/create', [GraduateDashboardController::class, 'createErrorReport'])->name('errors.create');
        Route::post('/errors', [GraduateDashboardController::class, 'storeErrorReport'])->name('errors.store');
        // "Let employers find me": the graduate's own opt-in (TalentProfileController)
        Route::get('/employers', [TalentProfileController::class, 'show'])->name('talent');
        Route::post('/employers/requests/{talentRequest}', [TalentProfileController::class, 'respond'])->middleware('throttle:20,1')->name('talent.respond');
        Route::post('/employers', [TalentProfileController::class, 'update'])->middleware('throttle:20,1')->name('talent.update');
    });

// ── EMPLOYER ───────────────────────────────────────────────
Route::middleware(['auth', 'role:employer|super-admin'])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        // The organisation behind the account; everything else waits for the Ministry's approval
        Route::get('/organisation', [OrganisationController::class, 'show'])->name('organisation');
        Route::post('/organisation', [OrganisationController::class, 'store'])->name('organisation.store');
    });

Route::middleware(['auth', 'role:employer|super-admin', 'employer.approved'])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        Route::get('/dashboard', [EmployerController::class, 'index'])->name('dashboard');
        Route::get('/verify', [EmployerController::class, 'verify'])->name('verify');
        Route::post('/verify/bulk', [EmployerController::class, 'bulkUpload'])->name('verify.bulk');
        Route::get('/bulk-history', [EmployerController::class, 'history'])->name('verify.history');
        Route::get('/bulk-history/{bulkVerification}/download', [EmployerController::class, 'download'])->name('verify.download');

        // Find verified graduates (plans with talent_search): only graduates who chose to be listed
        Route::get('/graduates', [TalentSearchController::class, 'index'])->name('talent.index');
        Route::post('/graduates/ask', [TalentSearchController::class, 'ask'])->middleware('throttle:10,1')->name('talent.ask');
        Route::get('/graduates/requests', [TalentSearchController::class, 'requests'])->name('talent.requests');
        Route::get('/graduates/{profile}', [TalentSearchController::class, 'show'])->whereNumber('profile')->name('talent.show');
        Route::post('/graduates/{profile}/contact', [TalentSearchController::class, 'contact'])->whereNumber('profile')->middleware('throttle:10,1')->name('talent.contact');

        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/', [SubscriptionController::class, 'index'])->name('index');
            Route::get('/current', [SubscriptionController::class, 'current'])->name('current');
            Route::get('/plans/{planSlug}', [SubscriptionController::class, 'show'])->name('show');
            Route::post('/plans/{planSlug}/subscribe', [SubscriptionController::class, 'subscribe'])->name('subscribe');
            Route::get('/payment/{payment}', [SubscriptionController::class, 'payment'])->name('payment');
            Route::post('/payment/{payment}/upload-proof', [SubscriptionController::class, 'uploadProof'])->name('payment.upload-proof');
            Route::get('/payment/{payment}/chapa', [SubscriptionController::class, 'chapaCheckout'])->name('chapa.checkout');
            Route::get('/chapa/return/{payment}', [SubscriptionController::class, 'chapaReturn'])->name('chapa.return');
            Route::get('/renew', [SubscriptionController::class, 'renewForm'])->name('renew');
            Route::post('/renew', [SubscriptionController::class, 'renew'])->name('renew.process');
            Route::get('/upgrade', [SubscriptionController::class, 'upgradeForm'])->name('upgrade');
            Route::post('/upgrade', [SubscriptionController::class, 'upgrade'])->name('upgrade.process');
            Route::post('/cancel', [SubscriptionController::class, 'cancel'])->name('cancel');
            Route::get('/payment-history', [SubscriptionController::class, 'paymentHistory'])->name('payment-history');
            Route::get('/usage-history', [SubscriptionController::class, 'usageHistory'])->name('usage-history');
        });
    });

// ── CHAPA (server-to-server, no auth) ──────────────────────
Route::post('/chapa/webhook', [ChapaWebhookController::class, 'webhook'])->name('chapa.webhook'); // signature-checked
// Unauthenticated and each hit calls Chapa's API, so it is rate limited
Route::get('/chapa/callback', [ChapaWebhookController::class, 'callback'])->middleware('throttle:gateway-callback')->name('chapa.callback');

// ── AUDITOR ────────────────────────────────────────────────
Route::middleware(['auth', 'role:auditor|super-admin'])
    ->prefix('auditor')
    ->name('auditor.')
    ->group(function () {
        Route::get('/dashboard', [AuditorController::class, 'index'])->name('dashboard');
        Route::get('/logs', [AuditorController::class, 'logs'])->name('logs');
    });

// ── CHATBOT (public API — no auth required for chat) ───────
// Rate limited: each message may cost a paid AI call; fraud reports create staff work
Route::post('/chatbot/message', [ChatbotController::class, 'message'])->middleware('throttle:chatbot')->name('chatbot.message');
Route::post('/chatbot/report-fraud', [ChatbotController::class, 'reportFraud'])->middleware('throttle:fraud-report')->name('chatbot.report-fraud');
// Restores the chat after a page change and picks up staff replies (cheap: database only)
Route::get('/chatbot/history', [ChatbotController::class, 'history'])->middleware('throttle:chatbot-history')->name('chatbot.history');
Route::post('/chatbot/feedback', [ChatbotController::class, 'feedback'])->middleware('throttle:chatbot-history')->name('chatbot.feedback');

// ── CHATBOT ADMIN ───────────────────────────────────────────
Route::middleware(['auth', 'role:chatbot-admin|super-admin'])
    ->prefix('chatbot-admin')
    ->name('chatbot.admin.')
    ->group(function () {
        Route::get('/dashboard', [ChatbotAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/faqs', [ChatbotAdminController::class, 'faqs'])->name('faqs');
        Route::post('/faqs', [ChatbotAdminController::class, 'storeFaq'])->name('faqs.store');
        Route::patch('/faqs/{faq}', [ChatbotAdminController::class, 'updateFaq'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [ChatbotAdminController::class, 'deleteFaq'])->name('faqs.delete');
        Route::get('/escalations', [ChatbotAdminController::class, 'escalations'])->name('escalations');
        Route::post('/escalations/{escalation}/resolve', [ChatbotAdminController::class, 'resolveEscalation'])->name('escalations.resolve');
        Route::get('/conversations', [ChatbotAdminController::class, 'conversations'])->name('conversations');
        Route::get('/conversations/{conversation}', [ChatbotAdminController::class, 'showConversation'])->name('conversations.show');
        // Makes a paid Groq call, so admins only
        Route::get('/diagnose', [ChatbotAdminController::class, 'diagnose'])->name('diagnose');
    });

require __DIR__.'/auth.php';
