# 📚 PROJECT DOCUMENTATION — National Academic Credentials Verification System (NACVS)
### The Complete Teaching Manual for Developers and Students

---

## ⚡ Quick Navigation

| Section | Description |
|---|---|
| [1. Project Vision](#1-project-vision) | Why this project exists |
| [2. Architecture Deep Dive](#2-architecture-deep-dive) | How everything connects |
| [3. Database Design Explained](#3-database-design-explained) | Every table, column, and relationship |
| [4. Role & Permission System](#4-role--permission-system) | Spatie Permission explained |
| [5. Module-by-Module Breakdown](#5-module-by-module-breakdown) | Each feature explained |
| [6. API & Route Design](#6-api--route-design) | All routes documented |
| [7. Security Design](#7-security-design) | How we protect data |
| [8. QR Code System](#8-qr-code-system) | QR generation & verification |
| [9. PDF Generation](#9-pdf-generation) | Certificate PDF creation |
| [10. Fraud Detection Engine](#10-fraud-detection-engine) | How fraud is caught |
| [11. Email Notification System](#11-email-notification-system) | All notification types |
| [12. Multi-Language (i18n)](#12-multi-language-i18n) | English + Amharic support |
| [13. Analytics Dashboard](#13-analytics-dashboard) | Chart.js visualizations |
| [14. Audit Logging](#14-audit-logging) | Full activity trail |
| [15. Testing Strategy](#15-testing-strategy) | Unit + Feature tests |
| [16. Deployment to GoogieHost](#16-deployment-to-googiehost) | Step-by-step deployment |
| [17. Future AI Integration Points](#17-future-ai-integration-points) | Extensibility guide |

---

## 1. Project Vision

### 1.1 Problem Statement

Ethiopia currently lacks a **centralized, digital, and verifiable** system for academic credentials. Universities issue paper certificates that are easily forged, and employers have no reliable way to verify credentials. Graduates who lose documents face bureaucratic nightmares.

### 1.2 Solution

NACVS creates a **national truth database** for academic credentials:
- Every degree issued by every accredited HEI flows through the system
- Every credential is signed with a unique certificate number and QR code
- Anyone can verify in seconds — no phone calls, no bureaucracy

### 1.3 Stakeholders

```
Ministry of Education (MoE)
    └── Regulates + Final Approvals + Analytics

Higher Education Institutions (HEIs) — e.g., AAU, JU, BDU
    ├── HEI Admin — Internal review + approval
    └── HEI Registrar — Data entry

Graduates
    └── Self-service: Download PDF, Share QR, Report Errors

Employers / Public
    └── Verify credentials in seconds

Auditors
    └── Full read-only audit trail access
```

---

## 2. Architecture Deep Dive

### 2.1 Laravel MVC Architecture

NACVS strictly follows Laravel's MVC (Model-View-Controller) pattern with added Service and Repository layers:

```
HTTP Request
    ↓
Route (routes/web.php, routes/admin.php, etc.)
    ↓
Middleware (Role check, Auth, Language, Activity Log)
    ↓
Form Request (Validation — e.g., StoreGraduateRequest.php)
    ↓
Controller (Business logic coordinator)
    ↓
Service Layer (Complex business logic — QrCodeService, FraudDetectionService)
    ↓
Model (Eloquent ORM — database interaction)
    ↓
Event → Listener → Notification (Email, DB notification)
    ↓
Blade View (HTML response)
```

### 2.2 Why Service Layer?

Controllers should be **thin**. Business logic goes into Service classes:

```php
// BAD — Fat Controller (avoid this)
public function approve(Graduate $graduate) {
    // 50 lines of code directly here...
}

// GOOD — Thin Controller + Service
public function approve(Graduate $graduate) {
    $this->credentialService->approve($graduate, auth()->user());
    return redirect()->back()->with('success', __('nacvs.approved'));
}
```

### 2.3 Module Separation

Routes are split by role/module to keep code organized:

| File | Handles |
|---|---|
| `routes/web.php` | Public routes + Auth |
| `routes/admin.php` | Super admin routes |
| `routes/ministry.php` | Ministry admin routes |
| `routes/hei.php` | HEI admin + registrar routes |
| `routes/graduate.php` | Graduate self-service routes |
| `routes/api.php` | JSON API (future) |

---

## 3. Database Design Explained

### 3.1 Core Tables

#### `users` table
Every person who logs into the system. `fayda_id` stores the Ethiopian National ID (Fayda), used for identity linking.

#### `higher_education_institutions` table
Stores all accredited Ethiopian universities and colleges. Each HEI has a unique `moe_registration_number`.

#### `graduates` table — The central table
This is the most important table. Key columns:
- `certificate_number` — Globally unique, auto-generated (format: `ETH-YEAR-HEI-SEQUENCE`)
- `status` — The credential lifecycle: `pending → hei_approved → moe_approved` (or `rejected`/`revoked`)
- `qr_code_path` — Path to generated QR code image
- `pdf_path` — Path to generated PDF certificate
- `is_flagged_for_fraud` — Boolean flag for suspicious records

#### `approval_workflows` table
An **append-only log** of every status change. We never just update the graduate status without recording WHY and WHO changed it. This creates a complete paper trail.

#### `verifications` table
Every time someone searches for a credential — public, employer, QR scan — we log it. This feeds the fraud detection engine.

### 3.2 Credential Lifecycle

```
PENDING
  ↓ (HEI Registrar submits)
HEI_REVIEW
  ↓ (HEI Admin approves)
HEI_APPROVED
  ↓ (Ministry Admin approves)
MOE_APPROVED ← FINAL — QR + PDF generated here
  ↓ (if fraud found)
REVOKED
```

### 3.3 Certificate Number Format

```
ETH-2024-AAU-000001
 │    │    │    └── Sequential number (6 digits, zero-padded)
 │    │    └── HEI short code
 │    └── Graduation year
 └── Country prefix
```

---

## 4. Role & Permission System

### 4.1 Spatie Laravel Permission

We use the industry-standard `spatie/laravel-permission` package.

### 4.2 All Permissions

```
Credential Permissions:
  - credential.create
  - credential.view-own
  - credential.view-all
  - credential.hei-approve
  - credential.moe-approve
  - credential.reject
  - credential.revoke
  - credential.download-pdf

Institution Permissions:
  - institution.create
  - institution.edit
  - institution.view-all

User Permissions:
  - user.manage
  - user.assign-role

Fraud Permissions:
  - fraud.flag
  - fraud.investigate
  - fraud.clear

Audit Permissions:
  - audit.view-all

Verification Permissions:
  - verification.bulk-upload
  - verification.public
```

### 4.3 Role → Permission Mapping

| Role | Key Permissions |
|---|---|
| super-admin | ALL |
| ministry-admin | credential.moe-approve, credential.revoke, fraud.investigate, audit.view-all |
| hei-admin | credential.hei-approve, credential.reject, credential.view-all (own HEI) |
| hei-registrar | credential.create, credential.view-all (own HEI) |
| graduate | credential.view-own, credential.download-pdf |
| employer | verification.bulk-upload, verification.public |
| auditor | audit.view-all |

### 4.4 How Middleware Enforces Roles

```php
// routes/ministry.php
Route::middleware(['auth', 'role:ministry-admin|super-admin'])
    ->prefix('ministry')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
    });
```

---

## 5. Module-by-Module Breakdown

### 5.1 HEI Portal

**Step 1 — Registrar Data Entry**
The registrar fills in the graduate form with:
- Full name (First, Father, Grandfather — Ethiopian naming convention)
- Fayda National ID
- Student ID Number
- Program, Field of Study, Degree Type, CGPA
- Graduation Date

**Step 2 — Document Upload**
Supporting documents are uploaded:
- Scanned original certificate (if issuing replacement)
- Official transcripts
- National ID scan

**Step 3 — HEI Admin Review**
The HEI Admin sees a dashboard of all pending submissions from their institution. They can:
- Approve (moves to Ministry review)
- Reject with mandatory remarks (sent back to registrar)

### 5.2 Ministry Portal

Ministry Admin sees ALL credentials from ALL institutions. Dashboard shows:
- Pending for MoE review: X records
- Approved today/this month
- Fraud flags requiring attention
- Analytics charts (Chart.js)

On approval:
1. Certificate number is generated
2. QR code is generated and stored
3. PDF is generated and stored
4. Graduate is emailed with links

### 5.3 Graduate Self-Service

Graduates register using their email and Fayda ID. After account verification by admin:
- View their credential details
- Download PDF certificate (watermarked if pending, clean if approved)
- View/share QR code
- Report errors in their record

### 5.4 Public Verification Page

No login required. Anyone can:
1. Search by Certificate Number
2. Search by Fayda ID + Date of Birth (privacy protected)
3. Scan QR code (links directly to verification page)
4. Upload Excel file for bulk verification (logged users only)

Results show: Name, Institution, Degree, Year, Status. Full details only shown for MoE-Approved credentials.

---

## 6. API & Route Design

### 6.1 Public Routes

```
GET  /                          → Landing page
GET  /verify                    → Public verification page
POST /verify/search             → Credential search
GET  /verify/{certificate}      → Direct certificate verification
POST /verify/bulk               → Bulk Excel verification
```

### 6.2 Auth Routes (Breeze)

```
GET/POST /register
GET/POST /login
POST     /logout
GET      /email/verify
```

### 6.3 Graduate Routes

```
GET  /graduate/dashboard
GET  /graduate/credential
GET  /graduate/credential/pdf
GET  /graduate/credential/qr
POST /graduate/error-report
```

### 6.4 HEI Routes

```
GET  /hei/dashboard
GET  /hei/graduates
POST /hei/graduates                  → Store new graduate
GET  /hei/graduates/{id}
PUT  /hei/graduates/{id}
POST /hei/graduates/{id}/submit
GET  /hei/approvals                  → Pending for HEI admin
POST /hei/approvals/{id}/approve
POST /hei/approvals/{id}/reject
GET  /hei/error-reports
POST /hei/error-reports/{id}/resolve
```

### 6.5 Ministry Routes

```
GET  /ministry/dashboard
GET  /ministry/credentials
GET  /ministry/credentials/pending
POST /ministry/credentials/{id}/approve
POST /ministry/credentials/{id}/reject
GET  /ministry/fraud
POST /ministry/fraud/{id}/investigate
GET  /ministry/analytics
GET  /ministry/reports
```

### 6.6 Admin Routes

```
GET  /admin/users
POST /admin/users/{id}/assign-role
GET  /admin/institutions
POST /admin/institutions
GET  /admin/settings
POST /admin/settings
GET  /admin/audit-log
```

---

## 7. Security Design

### 7.1 Authentication
- Laravel Breeze (session-based, CSRF protected)
- Email verification required before account activation
- Admin must manually assign role — accounts are locked until role is given

### 7.2 Authorization
- Policies for every sensitive model action
- Middleware role/permission checks on all routes
- HEI users can ONLY see their own institution's data (scoped queries)

### 7.3 Data Privacy
- Public verification shows limited data (name, degree, year, status)
- Fayda ID search requires DOB confirmation (prevents ID fishing)
- All verification attempts are logged with IP

### 7.4 File Security
- Uploaded documents stored in `storage/app/private/` (NOT public)
- Access via signed temporary URLs only
- File type validation (PDF, JPG, PNG only)

### 7.5 Input Validation
- All forms use Laravel Form Request classes
- XSS protection via Blade {{ }} escaping
- SQL injection protection via Eloquent ORM

---

## 8. QR Code System

### 8.1 How QR Codes Work

When a credential is MoE-Approved:

```
1. CertificateNumberService generates unique cert number
2. QrCodeService generates QR code encoding the verification URL:
   e.g., https://nacvs.gov.et/verify/ETH-2024-AAU-000001
3. QR image saved to storage/app/qrcodes/{certificate_number}.svg
4. Path saved to graduates.qr_code_path
```

### 8.2 QrCodeService.php

```php
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService {
    public function generate(Graduate $graduate): string {
        $url = route('public.verify.show', $graduate->certificate_number);
        $filename = $graduate->certificate_number . '.svg';
        $path = 'qrcodes/' . $filename;
        
        QrCode::format('svg')
            ->size(300)
            ->errorCorrection('H')
            ->generate($url, storage_path('app/' . $path));
        
        return $path;
    }
}
```

### 8.3 Scanning Flow

When someone scans the QR:
→ Opens `https://nacvs.gov.et/verify/ETH-2024-AAU-000001`
→ Verification page loads
→ Database lookup
→ Results shown instantly
→ Verification logged

---

## 9. PDF Generation

### 9.1 Certificate PDF Structure

Using `barryvdh/laravel-dompdf`:

```
┌───────────────────────────────────────┐
│   [MoE Logo]   [Government Seal]      │
│                                       │
│  CERTIFICATE OF DEGREE                │
│                                       │
│  This is to certify that              │
│  [GRADUATE FULL NAME]                 │
│  has successfully completed           │
│  [DEGREE TYPE] in [FIELD]             │
│  at [INSTITUTION NAME]                │
│  Graduated: [DATE], CGPA: [CGPA]      │
│                                       │
│  Certificate #: ETH-2024-AAU-000001   │
│  Issued: [DATE]                       │
│                                       │
│  [QR CODE]    [REGISTRAR SIGNATURE]   │
└───────────────────────────────────────┘
```

### 9.2 PdfService.php

```php
class PdfService {
    public function generateCertificate(Graduate $graduate): string {
        $pdf = Pdf::loadView('pdf.certificate', [
            'graduate' => $graduate,
            'institution' => $graduate->institution,
            'qrCode' => base64_encode(
                file_get_contents(storage_path('app/' . $graduate->qr_code_path))
            ),
        ])->setPaper('a4', 'landscape');
        
        $filename = $graduate->certificate_number . '.pdf';
        $path = 'credentials/' . $filename;
        $pdf->save(storage_path('app/' . $path));
        
        return $path;
    }
}
```

---

## 10. Fraud Detection Engine

### 10.1 Automatic Triggers

The `FraudDetectionService` runs on these events:

| Trigger | Condition | Action |
|---|---|---|
| Public Verification | Same cert searched >5 times in 1 hour | Flag for suspicious activity |
| Credential Submission | Same Fayda ID appears in 2 approved credentials | Flag duplicate identity |
| Credential Submission | Certificate number format doesn't match system pattern | Flag phantom certificate |
| Graduate Error Report | Graduate reports data mismatch | Flag data integrity issue |

### 10.2 FraudDetectionService.php (Simplified)

```php
class FraudDetectionService {
    public function checkAfterVerification(string $certificateNumber, string $ip): void {
        $recentLookups = Verification::where('search_query', $certificateNumber)
            ->where('created_at', '>=', now()->subHour())
            ->count();
        
        if ($recentLookups > 5) {
            $this->createFlag(
                graduateId: Graduate::where('certificate_number', $certificateNumber)->value('id'),
                type: 'suspicious_pattern',
                description: "Searched {$recentLookups} times in 1 hour from multiple IPs"
            );
        }
    }
    
    private function createFlag(int $graduateId, string $type, string $description): void {
        FraudFlag::create([
            'graduate_id' => $graduateId,
            'flag_type' => $type,
            'description' => $description,
            'status' => 'open',
        ]);
        
        // Notify ministry admins
        $ministryAdmins = User::role('ministry-admin')->get();
        Notification::send($ministryAdmins, new FraudDetected($graduateId));
    }
}
```

---

## 11. Email Notification System

### 11.1 All Email Triggers

| Event | Recipient | Channel |
|---|---|---|
| Graduate submitted | HEI Admin | Email + DB |
| HEI Approved | Ministry Admin | Email + DB |
| HEI Rejected | HEI Registrar | Email + DB |
| MoE Approved | Graduate + HEI Admin | Email + DB |
| MoE Rejected | HEI Admin | Email + DB |
| Fraud Flag Created | Ministry Admin + Auditor | Email + DB |
| Error Report Submitted | HEI Admin | Email + DB |
| Error Report Resolved | Graduate | Email + DB |
| Credential Revoked | Graduate + HEI Admin | Email |

### 11.2 Email Template (Blade)

All emails extend a master email template with:
- Ethiopian government branding
- English and Amharic content (based on user preference)
- Action buttons (e.g., "Review Credential")
- Footer with contact information

---

## 12. Multi-Language (i18n)

### 12.1 Strategy

Laravel's built-in localization (`lang/` directory) handles all text.

```php
// lang/en/nacvs.php
return [
    'credential_approved' => 'Your credential has been approved.',
    'download_pdf' => 'Download Certificate PDF',
];

// lang/am/nacvs.php (Amharic)
return [
    'credential_approved' => 'የእርስዎ ማስረጃ ጸድቋል።',
    'download_pdf' => 'የምስክር ወረቀት PDF ያውርዱ',
];
```

### 12.2 Language Switcher

```php
// CheckLanguage middleware
public function handle(Request $request, Closure $next) {
    $locale = auth()->user()->preferred_language ?? session('locale', 'en');
    App::setLocale($locale);
    return $next($request);
}
```

---

## 13. Analytics Dashboard

### 13.1 Ministry Analytics Charts (Chart.js)

The Ministry dashboard shows:

1. **Credentials by Status** — Doughnut chart
   - Pending / HEI Approved / MoE Approved / Rejected / Revoked

2. **Monthly Submissions** — Line chart
   - Last 12 months of credential submissions

3. **Top Institutions** — Bar chart
   - Which HEIs have submitted the most credentials

4. **Verification Activity** — Area chart
   - Daily public verification counts

5. **Fraud Flags** — Gauge chart
   - Open / Resolved / Confirmed fraud counts

### 13.2 Data Endpoints

```php
// AnalyticsController.php
public function credentialsByStatus(): JsonResponse {
    return response()->json(
        Graduate::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
    );
}
```

---

## 14. Audit Logging

### 14.1 Spatie Activity Log

Every critical action is logged automatically:

```php
// In models, add HasActivity trait
use Spatie\Activitylog\Traits\LogsActivity;

class Graduate extends Model {
    use LogsActivity;
    
    protected static $logAttributes = [
        'status', 'is_flagged_for_fraud', 'certificate_number'
    ];
    
    protected static $logName = 'credential';
}
```

### 14.2 What Gets Logged

- All status changes (who, when, what changed, old/new values)
- All logins and logouts
- All file downloads
- All verification searches
- All user management actions (role assignments, etc.)
- All fraud flag changes

---

## 15. Testing Strategy

### 15.1 Test Types

```
tests/
├── Feature/
│   ├── Auth/
│   │   ├── RegistrationTest.php
│   │   └── LoginTest.php
│   ├── HEI/
│   │   ├── GraduateSubmissionTest.php
│   │   └── ApprovalWorkflowTest.php
│   ├── Ministry/
│   │   └── CredentialApprovalTest.php
│   ├── Public/
│   │   ├── VerificationTest.php
│   │   └── BulkVerificationTest.php
│   └── Fraud/
│       └── FraudDetectionTest.php
└── Unit/
    ├── Services/
    │   ├── QrCodeServiceTest.php
    │   ├── PdfServiceTest.php
    │   └── FraudDetectionServiceTest.php
    └── Models/
        └── GraduateTest.php
```

### 15.2 Running Tests

```bash
php artisan test
php artisan test --coverage
```

---

## 16. Deployment to GoogieHost

### 16.1 GoogieHost Limitations

GoogieHost is a **cPanel shared hosting** provider. Key constraints:
- PHP version must be set to 8.3 in cPanel
- No SSH (use cPanel File Manager or FTP)
- MySQL via cPanel → Databases
- No artisan queue:work (use cron for jobs)

### 16.2 Step-by-Step Deployment

**Step 1 — Prepare Local Build**

```bash
# Optimize for production
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Step 2 — Upload Files**

```
Upload ALL files EXCEPT:
- /node_modules
- /vendor (upload separately or run composer on server)
- /.git
- .env (create fresh on server)

Recommended: Upload as ZIP, extract in cPanel File Manager
```

**Step 3 — Set Document Root**

In GoogieHost cPanel → "Subdomains" or "Domains":
- Point domain/subdomain to `/public_html/nacvs/public`
- Or move `public/` contents to `public_html/` and update `index.php`

**Step 4 — Configure .env on Server**

Via cPanel File Manager, create `.env`:
```
APP_NAME="NACVS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@nacvs.gov.et
```

**Step 5 — Database Setup**

1. cPanel → MySQL Databases → Create database and user
2. Import initial SQL: cPanel → phpMyAdmin → Import migrations SQL

Or if SSH is available:
```bash
php artisan migrate --seed
```

**Step 6 — Storage Link**

Since `php artisan storage:link` may not work on shared hosting, manually create a symlink via cPanel or `.htaccess`:

```apache
# public/.htaccess — add rewrite for storage
RewriteRule ^storage/(.*)$ ../storage/app/public/$1 [L]
```

**Step 7 — Scheduled Tasks (Cron)**

In cPanel → Cron Jobs, add:
```
* * * * * /usr/local/bin/php /home/username/public_html/nacvs/artisan schedule:run >> /dev/null 2>&1
```

**Step 8 — Set File Permissions**

```bash
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/
```

### 16.3 Post-Deployment Checklist

- [ ] `APP_DEBUG=false` confirmed
- [ ] All routes accessible
- [ ] Email sending working (test with password reset)
- [ ] File upload working (test document upload)
- [ ] QR code generation working
- [ ] PDF generation working
- [ ] All 7 roles can log in and access correct dashboards

---

## 17. Future AI Integration Points

The codebase is designed with **clean service layer separation** to make AI integration easy:

### 17.1 Document OCR (Near Future)

```php
// In CredentialDocumentService.php — stub ready for AI
public function extractDataFromDocument(string $filePath): array {
    // TODO: Integrate Google Vision API or Tesseract OCR
    // Return extracted graduate data for auto-fill
    return [];
}
```

### 17.2 Anomaly Detection (AI Fraud)

```php
// In FraudDetectionService.php — hook point for ML model
public function runAIFraudCheck(Graduate $graduate): float {
    // TODO: Call Python ML microservice or AWS SageMaker
    // Returns fraud probability score 0.0 to 1.0
    return 0.0;
}
```

### 17.3 Smart Certificate Number Validation

Future integration with Ministry of Education's existing databases to cross-reference student records automatically.

### 17.4 Chatbot Verification

WhatsApp or Telegram bot that allows employers to verify credentials via chat — just needs a new controller implementing the existing `VerificationService`.

---

## 📞 Support & Contact

This system was built as an Ethiopian senior capstone project. For questions:
- Open a GitHub Issue on the repository
- Reference section numbers from this documentation

---

*Documentation Version: 1.0 | Last Updated: April 2026*
*Built for Ethiopia's national education infrastructure.*
