<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\VerificationController;
use App\Http\Controllers\Admin\SuperAdminController;
use App\Http\Controllers\Ministry\MinistryDashboardController;
use App\Http\Controllers\HEI\HEIDashboardController;
use App\Http\Controllers\HEI\GraduateController;
use App\Http\Controllers\Graduate\GraduateDashboardController;
use App\Http\Controllers\Employer\EmployerController;
use App\Http\Controllers\Auditor\AuditorController;
use App\Http\Controllers\LanguageController;

// ============================================================
// PUBLIC ROUTES
// ============================================================
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Language switcher (no auth required)
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');

Route::get('/verify', [VerificationController::class, 'index'])->name('public.verify');
Route::post('/verify/search', [VerificationController::class, 'search'])->name('public.verify.search');
Route::get('/verify/{certificate}', [VerificationController::class, 'show'])->name('public.verify.show');
Route::get('/verify/{graduate}/certificate.pdf', [VerificationController::class, 'downloadCertificate'])
    ->middleware('signed')
    ->name('public.certificate.download');

// ============================================================
// AUTHENTICATED — Role-based dashboards
// ============================================================

// Fallback dashboard (redirects to role dashboard)
Route::middleware(['auth', 'verified'])->get('/dashboard', function () {
    return redirect()->route(auth()->user()->getDashboardRoute());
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
        Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/cache/clear', [SuperAdminController::class, 'clearCaches'])->name('cache.clear');
    });

// ── MINISTRY ADMIN ─────────────────────────────────────────
Route::middleware(['auth', 'role:ministry-admin|super-admin'])
    ->prefix('ministry')
    ->name('ministry.')
    ->group(function () {
        Route::get('/dashboard', [MinistryDashboardController::class, 'index'])->name('dashboard');
        Route::get('/credentials', [MinistryDashboardController::class, 'credentials'])->name('credentials');
        Route::get('/credentials/pending', [MinistryDashboardController::class, 'pending'])->name('credentials.pending');
        Route::get('/credentials/{graduate}', [MinistryDashboardController::class, 'show'])->name('credentials.show');
        Route::post('/credentials/{graduate}/approve', [MinistryDashboardController::class, 'approve'])->name('credentials.approve');
        Route::post('/credentials/{graduate}/reject', [MinistryDashboardController::class, 'reject'])->name('credentials.reject');
        Route::post('/credentials/{graduate}/revoke', [MinistryDashboardController::class, 'revoke'])->name('credentials.revoke');
        Route::get('/fraud', [MinistryDashboardController::class, 'fraud'])->name('fraud');
        Route::post('/fraud/{flag}/resolve', [MinistryDashboardController::class, 'resolveFlag'])->name('fraud.resolve');
        Route::get('/analytics', [MinistryDashboardController::class, 'analytics'])->name('analytics');
        Route::get('/analytics/data', [MinistryDashboardController::class, 'analyticsData'])->name('analytics.data');

        // Certificate Delivery Tracking
        Route::middleware('role:ministry-admin|hei-admin|super-admin')->group(function () {
            Route::post('/credentials/{graduate}/delivery/dispatch', [MinistryDashboardController::class, 'deliveryDispatch'])->name('credentials.delivery.dispatch');
            Route::post('/credentials/{graduate}/delivery/deliver', [MinistryDashboardController::class, 'deliveryDeliver'])->name('credentials.delivery.deliver');
            Route::post('/credentials/{graduate}/delivery/return', [MinistryDashboardController::class, 'deliveryReturn'])->name('credentials.delivery.return');
        });

        // Error Reports
        Route::get('/error-reports', [MinistryDashboardController::class, 'errorReports'])->name('error-reports.index');
        Route::get('/error-reports/{errorReport}', [MinistryDashboardController::class, 'showErrorReport'])->name('error-reports.show');
        Route::post('/error-reports/{errorReport}/under-review', [MinistryDashboardController::class, 'markErrorUnderReview'])->name('error-reports.under-review');
        Route::post('/error-reports/{errorReport}/resolve', [MinistryDashboardController::class, 'resolveErrorReport'])->name('error-reports.resolve');
        Route::post('/error-reports/{errorReport}/dismiss', [MinistryDashboardController::class, 'dismissErrorReport'])->name('error-reports.dismiss');

        // Payment Management
        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [App\Http\Controllers\Ministry\PaymentController::class, 'index'])
                ->name('index');
            Route::get('/all', [App\Http\Controllers\Ministry\PaymentController::class, 'all'])
                ->name('all');
            Route::get('/analytics', [App\Http\Controllers\Ministry\PaymentController::class, 'analytics'])
                ->name('analytics');
            Route::get('/{payment}', [App\Http\Controllers\Ministry\PaymentController::class, 'show'])
                ->name('show');
            Route::get('/{payment}/download-proof', [App\Http\Controllers\Ministry\PaymentController::class, 'downloadProof'])
                ->name('download-proof');
            Route::post('/{payment}/verify', [App\Http\Controllers\Ministry\PaymentController::class, 'verify'])
                ->name('verify');
            Route::post('/{payment}/refund', [App\Http\Controllers\Ministry\PaymentController::class, 'refund'])
                ->name('refund');
        });
    });

// ── HEI ADMIN + REGISTRAR + DEAN + VP ──────────────────────────────────
Route::middleware(['auth', 'role:hei-admin|hei-dean|hei-vp|hei-registrar|super-admin'])
    ->prefix('hei')
    ->name('hei.')
    ->group(function () {
        Route::get('/dashboard', [HEIDashboardController::class, 'index'])->name('dashboard');

        // Graduates CRUD
        Route::get('/graduates', [GraduateController::class, 'index'])->name('graduates.index');
        Route::get('/graduates/create', [GraduateController::class, 'create'])->name('graduates.create');
        Route::post('/graduates', [GraduateController::class, 'store'])->name('graduates.store');
        Route::get('/graduates/{graduate}', [GraduateController::class, 'show'])->name('graduates.show');
        Route::get('/graduates/{graduate}/edit', [GraduateController::class, 'edit'])->name('graduates.edit');
        Route::put('/graduates/{graduate}', [GraduateController::class, 'update'])->name('graduates.update');
        Route::post('/graduates/{graduate}/submit', [GraduateController::class, 'submit'])->name('graduates.submit');

        // HEI Approvals — Dean, VP, and HEI Admin
        Route::middleware('role:hei-admin|hei-dean|hei-vp|super-admin')->group(function () {
            Route::get('/approvals', [HEIDashboardController::class, 'approvals'])->name('approvals');
            Route::post('/graduates/{graduate}/approve', [GraduateController::class, 'heiApprove'])->name('graduates.approve');
            Route::post('/graduates/{graduate}/reject', [GraduateController::class, 'heiReject'])->name('graduates.reject');
        });

        // Certificate Delivery Tracking (HEI Admin can track delivery too)
        Route::middleware('role:hei-admin|super-admin')->group(function () {
            Route::post('/graduates/{graduate}/delivery/dispatch', [MinistryDashboardController::class, 'deliveryDispatch'])->name('graduates.delivery.dispatch');
            Route::post('/graduates/{graduate}/delivery/deliver', [MinistryDashboardController::class, 'deliveryDeliver'])->name('graduates.delivery.deliver');
            Route::post('/graduates/{graduate}/delivery/return', [MinistryDashboardController::class, 'deliveryReturn'])->name('graduates.delivery.return');
        });

        // Error Reports (HEI Admin only)
        Route::middleware('role:hei-admin|super-admin')->group(function () {
            Route::get('/error-reports', [HEIDashboardController::class, 'errorReports'])->name('error-reports.index');
            Route::get('/error-reports/{errorReport}', [HEIDashboardController::class, 'showErrorReport'])->name('error-reports.show');
            Route::post('/error-reports/{errorReport}/under-review', [HEIDashboardController::class, 'markErrorUnderReview'])->name('error-reports.under-review');
            Route::post('/error-reports/{errorReport}/resolve', [HEIDashboardController::class, 'resolveErrorReport'])->name('error-reports.resolve');
            Route::post('/error-reports/{errorReport}/dismiss', [HEIDashboardController::class, 'dismissErrorReport'])->name('error-reports.dismiss');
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
        Route::get('/credential/qr', [GraduateDashboardController::class, 'qrCode'])->name('credential.qr');
        Route::get('/errors/create', [GraduateDashboardController::class, 'createErrorReport'])->name('errors.create');
        Route::post('/errors', [GraduateDashboardController::class, 'storeErrorReport'])->name('errors.store');
    });

// ── EMPLOYER ───────────────────────────────────────────────
Route::middleware(['auth', 'role:employer|super-admin'])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        Route::get('/dashboard', [EmployerController::class, 'index'])->name('dashboard');
        Route::get('/verify', [EmployerController::class, 'verify'])->name('verify');
        Route::post('/verify/bulk', [EmployerController::class, 'bulkUpload'])->name('verify.bulk');
        Route::get('/bulk-history', [EmployerController::class, 'history'])->name('verify.history');
        Route::get('/bulk-history/{bulkVerification}/download', [EmployerController::class, 'download'])->name('verify.download');

        // Subscription routes
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/', [App\Http\Controllers\Employer\SubscriptionController::class, 'index'])
                ->name('index');
            Route::get('/current', [App\Http\Controllers\Employer\SubscriptionController::class, 'current'])
                ->name('current');
            Route::get('/plans/{planSlug}', [App\Http\Controllers\Employer\SubscriptionController::class, 'show'])
                ->name('show');
            Route::post('/plans/{planSlug}/subscribe', [App\Http\Controllers\Employer\SubscriptionController::class, 'subscribe'])
                ->name('subscribe');
            Route::get('/payment/{payment}', [App\Http\Controllers\Employer\SubscriptionController::class, 'payment'])
                ->name('payment');
            Route::post('/payment/{payment}/upload-proof', [App\Http\Controllers\Employer\SubscriptionController::class, 'uploadProof'])
                ->name('payment.upload-proof');
            Route::get('/payment/{payment}/chapa', [App\Http\Controllers\Employer\SubscriptionController::class, 'chapaCheckout'])
                ->name('chapa.checkout');
            Route::get('/chapa/return/{payment}', [App\Http\Controllers\Employer\SubscriptionController::class, 'chapaReturn'])
                ->name('chapa.return');
            Route::get('/renew', [App\Http\Controllers\Employer\SubscriptionController::class, 'renewForm'])
                ->name('renew');
            Route::post('/renew', [App\Http\Controllers\Employer\SubscriptionController::class, 'renew'])
                ->name('renew.process');
            Route::get('/upgrade', [App\Http\Controllers\Employer\SubscriptionController::class, 'upgradeForm'])
                ->name('upgrade');
            Route::post('/upgrade', [App\Http\Controllers\Employer\SubscriptionController::class, 'upgrade'])
                ->name('upgrade.process');
            Route::post('/cancel', [App\Http\Controllers\Employer\SubscriptionController::class, 'cancel'])
                ->name('cancel');
            Route::get('/payment-history', [App\Http\Controllers\Employer\SubscriptionController::class, 'paymentHistory'])
                ->name('payment-history');
            Route::get('/usage-history', [App\Http\Controllers\Employer\SubscriptionController::class, 'usageHistory'])
                ->name('usage-history');
        });
    });

// ── CHAPA (server-to-server, no auth) ──────────────────────
Route::post('/chapa/webhook', [App\Http\Controllers\ChapaWebhookController::class, 'webhook'])->name('chapa.webhook');
Route::get('/chapa/callback', [App\Http\Controllers\ChapaWebhookController::class, 'callback'])->name('chapa.callback');

// ── AUDITOR ────────────────────────────────────────────────
Route::middleware(['auth', 'role:auditor|super-admin'])
    ->prefix('auditor')
    ->name('auditor.')
    ->group(function () {
        Route::get('/dashboard', [AuditorController::class, 'index'])->name('dashboard');
        Route::get('/logs', [AuditorController::class, 'logs'])->name('logs');
    });

// ── CHATBOT (public API — no auth required for chat) ───────
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ChatbotAdmin\ChatbotAdminController;

Route::post('/chatbot/message', [ChatbotController::class, 'message'])->name('chatbot.message');
Route::post('/chatbot/report-fraud', [ChatbotController::class, 'reportFraud'])->name('chatbot.report-fraud');
Route::get('/chatbot/diagnose', [ChatbotController::class, 'diagnose'])->name('chatbot.diagnose');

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
    });

require __DIR__.'/auth.php';
