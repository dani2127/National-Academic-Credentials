# 🎓 National Academic Credentials Verification System (NACVS)
### Ethiopian Senior Project — Built with Laravel 11 + LAMP Stack

[![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql)](https://mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap)](https://getbootstrap.com)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

---

## 📋 Table of Contents
1. [Project Overview](#-project-overview)
2. [Technology Stack](#-technology-stack)
3. [User Roles & Permissions](#-user-roles--permissions)
4. [System Architecture](#-system-architecture)
5. [Database ER Diagram](#-database-er-diagram)
6. [Workflow Flow Diagrams](#-workflow-flow-diagrams)
7. [Folder Structure](#-folder-structure)
8. [Installation Guide](#-installation-guide)
9. [Deployment (GoogieHost)](#-deployment-googiehost)

---

## 🌍 Project Overview

The **National Academic Credentials Verification System (NACVS)** is a centralized, government-grade platform for Ethiopia that allows:

- **Higher Education Institutions (HEIs)** to submit graduate credential data through a two-tier approval workflow.
- **The Ministry of Education (MoE)** to review, approve/reject, and manage all credentials at a national level.
- **Graduates** to access, download (PDF), and share their verified credentials via QR codes.
- **Employers & the Public** to instantly verify credential authenticity using a certificate number, Fayda National ID, or QR code.
- **Fraud Detection** with automated mismatch alerts and audit logging.

---

## 🛠 Technology Stack

| Layer | Technology |
|---|---|
| Backend Framework | Laravel 11 |
| Language | PHP 8.3+ |
| Database | MySQL 8 |
| Frontend | Bootstrap 5 + Blade + Chart.js + Vanilla JS |
| Authentication | Laravel Breeze |
| Roles & Permissions | Spatie Laravel Permission |
| QR Code Generation | simplesoftwareio/simple-qrcode |
| Email Notifications | Laravel Notifications + SMTP |
| PDF Generation | barryvdh/laravel-dompdf |
| Excel Import/Export | maatwebsite/excel |
| Audit Logging | spatie/laravel-activitylog |
| Version Control | Git + GitHub |
| Deployment | GoogieHost (cPanel / Shared Hosting) |

---

## 👥 User Roles & Permissions

The system uses **7 roles** powered by Spatie Laravel Permission:

| # | Role | Description |
|---|---|---|
| 1 | `super-admin` | Full system control, manage all users & settings |
| 2 | `ministry-admin` | MoE national-level credential approval & analytics |
| 3 | `hei-admin` | HEI head — submit & internally approve credentials before MoE |
| 4 | `hei-registrar` | HEI registrar — data entry for graduate records |
| 5 | `graduate` | View, download PDF, share QR, report errors on own credential |
| 6 | `employer` | Bulk verify credentials via Excel or Fayda ID |
| 7 | `auditor` | Read-only access to all logs and activity reports |

---

## 🏗 System Architecture

```
┌─────────────────────────────────────────────────────────┐
│                   BROWSER / CLIENT                       │
│         (Bootstrap 5 + Chart.js + Vanilla JS)           │
└─────────────────────┬───────────────────────────────────┘
                      │ HTTPS
┌─────────────────────▼───────────────────────────────────┐
│                LARAVEL 11 APPLICATION                    │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────┐  │
│  │  Routes  │  │Middleware│  │Controllers│  │ Blade  │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────┘  │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────┐  │
│  │  Models  │  │Policies  │  │ Services │  │ Events │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────┘  │
│  ┌────────────────────────────────────────────────────┐  │
│  │              SPATIE PERMISSIONS                    │  │
│  └────────────────────────────────────────────────────┘  │
└───────┬──────────────────────────────────────┬───────────┘
        │                                      │
┌───────▼───────┐                   ┌──────────▼──────────┐
│   MySQL 8     │                   │   File Storage      │
│  (Database)   │                   │  (QR Codes + PDFs)  │
└───────────────┘                   └─────────────────────┘
```

---

## 🗄 Database ER Diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email
        string password
        string fayda_id "National ID"
        string phone
        string preferred_language "en/am"
        boolean is_active
        timestamp email_verified_at
        timestamps created_at
    }

    ROLES {
        bigint id PK
        string name
        string guard_name
    }

    PERMISSIONS {
        bigint id PK
        string name
        string guard_name
    }

    MODEL_HAS_ROLES {
        bigint role_id FK
        string model_type
        bigint model_id
    }

    HIGHER_EDUCATION_INSTITUTIONS {
        bigint id PK
        string name
        string short_name
        string region
        string city
        string address
        string phone
        string email
        string website
        string moe_registration_number
        boolean is_active
        bigint created_by FK
        timestamps created_at
    }

    USER_INSTITUTION {
        bigint user_id FK
        bigint institution_id FK
        string role_in_hei
    }

    GRADUATES {
        bigint id PK
        bigint user_id FK "nullable"
        bigint institution_id FK
        string first_name
        string last_name
        string father_name
        string grandfather_name
        string fayda_national_id
        string student_id_number
        string program_name
        string field_of_study
        string degree_type "BSc/MSc/PhD/Diploma"
        string graduation_year
        string cgpa
        date graduation_date
        string certificate_number "unique"
        string status "pending/hei_approved/moe_approved/rejected/revoked"
        string qr_code_path
        string pdf_path
        boolean is_flagged_for_fraud
        text fraud_flag_reason
        bigint submitted_by FK
        bigint hei_approved_by FK
        bigint moe_approved_by FK
        timestamp hei_approved_at
        timestamp moe_approved_at
        timestamps created_at
    }

    CREDENTIAL_DOCUMENTS {
        bigint id PK
        bigint graduate_id FK
        string document_type "original_cert/transcript/id_scan"
        string file_path
        string file_name
        bigint uploaded_by FK
        timestamps created_at
    }

    APPROVAL_WORKFLOWS {
        bigint id PK
        bigint graduate_id FK
        bigint actor_id FK
        string action "submitted/hei_approved/hei_rejected/moe_approved/moe_rejected/revoked"
        string stage "hei/moe"
        text remarks
        timestamps created_at
    }

    ERROR_REPORTS {
        bigint id PK
        bigint graduate_id FK
        bigint reported_by FK
        string field_in_error
        text description
        text graduate_expected_value
        string status "open/under_review/resolved/dismissed"
        bigint resolved_by FK
        text resolution_note
        timestamps created_at
    }

    VERIFICATIONS {
        bigint id PK
        string verifier_name
        string verifier_organization
        string verifier_email
        string verifier_ip
        string search_type "certificate_number/fayda_id/qr_code"
        string search_query
        bigint graduate_id FK "nullable"
        boolean was_found
        boolean was_valid
        timestamps created_at
    }

    BULK_VERIFICATIONS {
        bigint id PK
        bigint user_id FK
        string file_path
        int total_records
        int found_count
        int not_found_count
        string status "processing/completed/failed"
        string result_file_path
        timestamps created_at
    }

    NOTIFICATIONS_LOG {
        bigint id PK
        bigint user_id FK
        string type
        string title
        text body
        string channel "email/database/sms"
        timestamp read_at
        timestamps created_at
    }

    ACTIVITY_LOG {
        bigint id PK
        string log_name
        string description
        string subject_type
        bigint subject_id
        string causer_type
        bigint causer_id
        json properties
        timestamps created_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        string key
        text value
        string group
        timestamps created_at
    }

    FRAUD_FLAGS {
        bigint id PK
        bigint graduate_id FK
        bigint flagged_by FK
        string flag_type "duplicate_cert/mismatched_data/suspicious_pattern"
        text description
        string status "open/investigated/cleared/confirmed_fraud"
        bigint investigated_by FK
        text investigation_notes
        timestamps created_at
    }

    USERS ||--o{ MODEL_HAS_ROLES : "has"
    ROLES ||--o{ MODEL_HAS_ROLES : "assigned via"
    USERS ||--o{ USER_INSTITUTION : "belongs to"
    HIGHER_EDUCATION_INSTITUTIONS ||--o{ USER_INSTITUTION : "has members"
    USERS ||--o{ GRADUATES : "is graduate"
    HIGHER_EDUCATION_INSTITUTIONS ||--o{ GRADUATES : "awards"
    GRADUATES ||--o{ CREDENTIAL_DOCUMENTS : "has"
    GRADUATES ||--o{ APPROVAL_WORKFLOWS : "undergoes"
    GRADUATES ||--o{ ERROR_REPORTS : "reported on"
    GRADUATES ||--o{ VERIFICATIONS : "verified via"
    GRADUATES ||--o{ FRAUD_FLAGS : "flagged as"
    USERS ||--o{ BULK_VERIFICATIONS : "requests"
    USERS ||--o{ NOTIFICATIONS_LOG : "receives"
```

---

## 🔄 Workflow Flow Diagrams

### 🌟 Complete End-to-End Credential Lifecycle (Sequence)

```mermaid
sequenceDiagram
    autonumber
    
    box rgb(255, 239, 213) Higher Education Institution (HEI)
    actor Registrar
    actor HEI_Admin
    end
    
    box rgb(240, 248, 255) System Core
    participant System as NACVS Platform
    participant DB as National Database
    end
    
    box rgb(224, 255, 255) Ministry of Education
    actor MoE_Admin
    end
    
    box rgb(245, 245, 245) External
    actor Graduate
    actor Employer
    end

    %% Phase 1
    Note over Registrar, HEI_Admin: Phase 1: Data Entry & HEI Review
    Registrar->>System: Submit graduate data + ID + Transcript
    System->>DB: Save record (Status: PENDING)
    System--)HEI_Admin: Email alert: "New submissions need review"
    
    HEI_Admin->>System: Review the submission
    alt is Invalid
        HEI_Admin->>System: Reject with remarks
        System--)Registrar: Email: "Please fix submission"
    else is Valid
        HEI_Admin->>System: Approve submission
        System->>DB: Update Status: HEI_APPROVED
    end

    %% Phase 2
    Note over System, MoE_Admin: Phase 2: National Approval & Generation
    System--)MoE_Admin: Email alert: "Ready for MoE Approval"
    MoE_Admin->>System: Review HEI_APPROVED credentials
    
    alt is Fraudulent/Invalid
        MoE_Admin->>System: Reject submission
        System--)HEI_Admin: Email: "MoE Rejected"
    else is Valid
        MoE_Admin->>System: Final Approval
        System->>DB: Update Status: MOE_APPROVED
        System->>System: 1. Generate unique Certificate Hash (#)
        System->>System: 2. Generate QR Code linking to verification
        System->>System: 3. Render secure PDF Certificate
        System->>DB: Store Document Paths
    end

    %% Phase 3
    Note over System, Graduate: Phase 3: Graduate Access
    System--)Graduate: Email: "Your Credential is Live"
    Graduate->>System: Log in via Fayda ID
    System-->>Graduate: Display Dashboard
    Graduate->>System: Download PDF / View QR Code
    System->>DB: Log Activity: "Graduate downloaded PDF"

    %% Phase 4
    Note over Graduate, Employer: Phase 4: Verification & Fraud Detection
    Graduate->>Employer: Provide CV + QR Code / Cert #
    Employer->>System: Scan QR or Bulk Upload Excel
    System->>System: Analyze attempt via Fraud Engine
    System->>DB: Query Database
    
    alt If not found
        System-->>Employer: ❌ NOT FOUND (Alert MoE)
    else If found
        System-->>Employer: ✅ VERIFIED (Show details)
    end
```

### 1. Credential Submission & Approval Workflow

```mermaid
flowchart TD
    A([HEI Registrar Logs In]) --> B[Fill Graduate Data Form]
    B --> C{Data Validation Passes?}
    C -- No --> D[Show Validation Errors]
    D --> B
    C -- Yes --> E[Upload Supporting Documents]
    E --> F[Submit — Status: PENDING]
    F --> G[Notify HEI Admin via Email]
    G --> H{HEI Admin Reviews}
    H -- Reject --> I[Status: HEI_REJECTED + Remarks]
    I --> J[Notify Registrar]
    H -- Approve --> K[Status: HEI_APPROVED]
    K --> L[Notify Ministry Admin via Email]
    L --> M{Ministry Admin Reviews}
    M -- Reject --> N[Status: MOE_REJECTED + Remarks]
    N --> O[Notify HEI Admin + Registrar]
    M -- Approve --> P[Status: MOE_APPROVED]
    P --> Q[Generate Unique Certificate Number]
    Q --> R[Generate QR Code]
    R --> S[Generate PDF Certificate]
    S --> T[Notify Graduate via Email with PDF Link]
    T --> U[Record in Audit Log]
    U --> V([End — Credential Live])
```

### 2. Graduate Self-Service Portal Workflow

```mermaid
flowchart TD
    A([Graduate Visits Portal]) --> B{Logged In?}
    B -- No --> C[Register / Login with Fayda ID]
    C --> D[Email Verification]
    D --> B
    B -- Yes --> E[View Dashboard]
    E --> F{Action?}
    F -- View Credential --> G[Display Credential Card]
    F -- Download PDF --> H[Generate Signed PDF]
    H --> I[Track Download in Audit Log]
    F -- Share QR Code --> J[Display QR Code Image]
    J --> K[QR links to Public Verification Page]
    F -- Report Error --> L[Fill Error Report Form]
    L --> M[Submit Error Report]
    M --> N[Notify HEI Admin]
    N --> O{HEI Admin Reviews Error}
    O -- Valid --> P[Update Record + Notify Graduate]
    O -- Invalid --> Q[Dismiss + Notify Graduate]
```

### 3. Public Verification Workflow

```mermaid
flowchart TD
    A([Public / Employer Visits Verification Page]) --> B{Search Method?}
    B -- Certificate Number --> C[Enter Certificate Number]
    B -- Fayda National ID --> D[Enter Fayda ID + DOB]
    B -- QR Code Scan --> E[Camera Scans QR]
    B -- Bulk Excel Upload --> F[Upload Excel File]
    C --> G[Query Database]
    D --> G
    E --> G
    F --> H[Queue Bulk Processing Job]
    H --> I[Process Each Row]
    I --> G
    G --> J{Record Found?}
    J -- No --> K[Show: NOT FOUND — Possible Fraud]
    J -- Yes --> L{Status = MOE_APPROVED?}
    L -- No --> M[Show: FOUND but NOT VERIFIED]
    L -- Yes --> N[Show Full Credential Details]
    N --> O[Log Verification Attempt]
    K --> O
    M --> O
    O --> P{Suspicious Pattern?}
    P -- Yes --> Q[Trigger Fraud Alert to MoE Admin]
    P -- No --> R([Verification Complete])
    Q --> R
```

### 4. Fraud Detection Workflow

```mermaid
flowchart TD
    A[Trigger Event] --> B{Event Type?}
    B -- "Multiple verifications same cert in 1 hour" --> C[Unusual Lookup Pattern]
    B -- "Cert number in public but not in DB" --> D[Phantom Certificate Alert]
    B -- "Same Fayda ID, two certs" --> E[Duplicate Identity Alert]
    B -- "Graduate reports data mismatch" --> F[Error Report Created]
    C --> G[Create Fraud Flag Record]
    D --> G
    E --> G
    F --> G
    G --> H[Auto Email: Ministry Admin + Auditor]
    H --> I[Ministry Admin Investigates]
    I --> J{Decision}
    J -- "Not Fraud" --> K[Flag Status: CLEARED]
    J -- "Confirmed Fraud" --> L[Flag Status: CONFIRMED_FRAUD]
    L --> M[Revoke Credential]
    M --> N[Notify HEI + Graduate]
    N --> O[Record in Audit Log]
```

### 5. User Authentication & Role Assignment Flow

```mermaid
flowchart TD
    A([User Visits Site]) --> B{Has Account?}
    B -- No --> C[Register Form]
    C --> D[Email Verification Sent]
    D --> E{Email Verified?}
    E -- No --> F[Resend Verification]
    F --> E
    E -- Yes --> G[Super Admin Assigns Role]
    B -- Yes --> H[Login Form]
    H --> I{2FA Enabled?}
    I -- Yes --> J[Enter OTP]
    J --> K{OTP Valid?}
    K -- No --> L[Resend OTP]
    L --> J
    K -- Yes --> M[Dashboard]
    I -- No --> M
    G --> M
    M --> N{Role Check via Middleware}
    N -- super-admin --> O[Super Admin Dashboard]
    N -- ministry-admin --> P[MoE National Dashboard]
    N -- hei-admin --> Q[HEI Admin Portal]
    N -- hei-registrar --> R[Data Entry Portal]
    N -- graduate --> S[Graduate Self-Service]
    N -- employer --> T[Bulk Verification Portal]
    N -- auditor --> U[Audit Log Viewer]
```

---

## 📁 Folder Structure

```
nationalcredential/                          ← Laravel 11 Root
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── GenerateMonthlyReport.php
│   │       └── DetectFraudPatterns.php
│   ├── Events/
│   │   ├── CredentialApproved.php
│   │   ├── CredentialRejected.php
│   │   └── FraudFlagCreated.php
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                        ← Breeze Auth
│   │   │   ├── Admin/
│   │   │   │   ├── SuperAdminController.php
│   │   │   │   ├── UserManagementController.php
│   │   │   │   └── SystemSettingsController.php
│   │   │   ├── Ministry/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── CredentialReviewController.php
│   │   │   │   ├── FraudManagementController.php
│   │   │   │   └── AnalyticsController.php
│   │   │   ├── HEI/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── GraduateController.php
│   │   │   │   ├── ApprovalController.php
│   │   │   │   └── ErrorReportController.php
│   │   │   ├── Graduate/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── CredentialController.php
│   │   │   │   └── ErrorReportController.php
│   │   │   ├── Public/
│   │   │   │   ├── VerificationController.php
│   │   │   │   └── BulkVerificationController.php
│   │   │   └── Auditor/
│   │   │       └── AuditLogController.php
│   │   ├── Middleware/
│   │   │   ├── RoleMiddleware.php
│   │   │   ├── CheckLanguage.php
│   │   │   └── LogUserActivity.php
│   │   └── Requests/
│   │       ├── StoreGraduateRequest.php
│   │       ├── BulkVerificationRequest.php
│   │       └── ErrorReportRequest.php
│   ├── Jobs/
│   │   ├── ProcessBulkVerification.php
│   │   └── GenerateCredentialPDF.php
│   ├── Listeners/
│   │   ├── SendApprovalNotification.php
│   │   └── TriggerFraudCheck.php
│   ├── Mail/
│   │   ├── CredentialApprovedMail.php
│   │   ├── CredentialRejectedMail.php
│   │   └── FraudAlertMail.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── HigherEducationInstitution.php
│   │   ├── Graduate.php
│   │   ├── CredentialDocument.php
│   │   ├── ApprovalWorkflow.php
│   │   ├── ErrorReport.php
│   │   ├── Verification.php
│   │   ├── BulkVerification.php
│   │   ├── FraudFlag.php
│   │   └── SystemSetting.php
│   ├── Notifications/
│   │   ├── CredentialApproved.php
│   │   ├── CredentialRejected.php
│   │   └── FraudDetected.php
│   ├── Policies/
│   │   ├── GraduatePolicy.php
│   │   └── FraudFlagPolicy.php
│   └── Services/
│       ├── QrCodeService.php
│       ├── PdfService.php
│       ├── FraudDetectionService.php
│       ├── CertificateNumberService.php
│       └── BulkVerificationService.php
├── config/
│   ├── app.php
│   ├── nacvs.php                            ← Custom system config
│   └── permission.php                       ← Spatie
├── database/
│   ├── factories/
│   ├── migrations/
│   │   ├── 0001_create_users_table.php
│   │   ├── 0002_create_institutions_table.php
│   │   ├── 0003_create_graduates_table.php
│   │   ├── 0004_create_credential_documents_table.php
│   │   ├── 0005_create_approval_workflows_table.php
│   │   ├── 0006_create_error_reports_table.php
│   │   ├── 0007_create_verifications_table.php
│   │   ├── 0008_create_bulk_verifications_table.php
│   │   ├── 0009_create_fraud_flags_table.php
│   │   └── 0010_create_system_settings_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RolesAndPermissionsSeeder.php
│       └── SuperAdminSeeder.php
├── lang/
│   ├── en/
│   │   └── nacvs.php
│   └── am/                                  ← Amharic translations
│       └── nacvs.php
├── public/
│   ├── css/
│   ├── js/
│   └── images/
├── resources/
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php                ← Main authenticated layout
│       │   ├── guest.blade.php              ← Public layout
│       │   └── print.blade.php             ← PDF/Print layout
│       ├── components/
│       │   ├── credential-card.blade.php
│       │   ├── status-badge.blade.php
│       │   └── qr-display.blade.php
│       ├── admin/
│       ├── ministry/
│       ├── hei/
│       ├── graduate/
│       ├── public/
│       └── auditor/
├── routes/
│   ├── web.php
│   ├── admin.php
│   ├── ministry.php
│   ├── hei.php
│   ├── graduate.php
│   └── api.php
├── storage/
│   └── app/
│       ├── qrcodes/
│       └── credentials/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── .gitignore
├── composer.json
├── README.md
└── PROJECT_DOCUMENTATION.md
```

---

## 🚀 Installation Guide

```bash
# 1. Clone the repository
git clone https://github.com/YOUR_USERNAME/national-credentials-verification-system.git
cd national-credentials-verification-system

# 2. Install PHP dependencies
composer install

# 3. Create environment file
cp .env.example .env
php artisan key:generate

# 4. Configure .env (DB, Mail, etc.)
# Edit DB_DATABASE, DB_USERNAME, DB_PASSWORD
# Edit MAIL_* settings

# 5. Run migrations + seed initial data
php artisan migrate --seed

# 6. Link storage
php artisan storage:link

# 7. Start development server
php artisan serve
```

---

## 🌐 Deployment (GoogieHost)

Detailed deployment instructions are in [PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md#deployment).

---

## 📄 License

MIT License — Ethiopian Ministry of Education Senior Project

---

*Built with ❤️ for Ethiopia's national education infrastructure.*
