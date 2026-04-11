# 🇪🇹 NACVS — National Academic Credentials Verification System

[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php)](https://php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap)](https://getbootstrap.com)

A production-grade platform for the **Federal Democratic Republic of Ethiopia's Ministry of Education** to issue, manage, and verify national academic credentials for higher education graduates.

---

## ✨ Features

| Feature | Description |
|---|---|
| **7 Role-based Dashboards** | Super Admin, Ministry Admin, HEI Admin, HEI Registrar, Graduate, Employer, Auditor |
| **Dual Approval Workflow** | HEI → Ministry two-stage credential approval |
| **Certificate Generation** | Unique `ETH-YEAR-HEI-000001` certificate numbers |
| **PDF Certificates** | A4 landscape DomPDF with Ethiopian flag, watermark, dual signatures |
| **QR Code Verification** | SVG QR codes linking to instant public verification |
| **Fraud Detection** | Automated pattern analysis, duplicate identity detection, flag management |
| **Public Verification** | Anyone can verify a credential at `/verify` — no account needed |
| **Full Audit Trail** | Every action logged via Spatie ActivityLog |
| **Bulk Verification** | Employers can upload Excel lists for batch verification |
| **Error Reporting** | Graduates can dispute incorrect credential data |

---

## 🛠️ Tech Stack

- **Framework:** Laravel 11 (PHP 8.2)
- **Auth:** Laravel Breeze
- **Roles & Permissions:** Spatie Laravel Permission
- **Activity Logging:** Spatie Laravel ActivityLog
- **PDF Generation:** Barryvdh DomPDF
- **QR Codes:** SimpleSoftwareIO Simple QRCode
- **Excel Import/Export:** Maatwebsite Laravel Excel
- **UI:** Bootstrap 5.3 + Bootstrap Icons
- **Charts:** Chart.js (analytics dashboard)
- **Database:** MySQL / MariaDB

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.2+
- Composer
- MySQL 8+ / MariaDB
- XAMPP (or any PHP/MySQL stack)

### Installation

```bash
# Clone the repository
git clone https://github.com/dani2127/National-Academic-Credentials.git
cd National-Academic-Credentials

# Install dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Edit .env → set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# Run migrations and seed demo data
php artisan migrate --seed

# Start the development server
php artisan serve
```

Visit **http://127.0.0.1:8000**

---

## 🔑 Demo Credentials

| Role | Email | Password |
|---|---|---|
| Super Admin | `admin@nacvs.gov.et` | `admin123456` |
| Ministry Admin | `ministry@moe.gov.et` | `admin123456` |
| HEI Admin (AAU) | `hei.admin@aau.edu.et` | `admin123456` |
| HEI Registrar | `registrar@aau.edu.et` | `admin123456` |
| Graduate | `graduate@example.com` | `admin123456` |
| Employer | `employer@company.com` | `admin123456` |
| Auditor | `auditor@nacvs.gov.et` | `admin123456` |

---

## 🗂️ Architecture

```
app/
├── Http/Controllers/
│   ├── Admin/          SuperAdminController
│   ├── Ministry/       MinistryDashboardController
│   ├── HEI/            HEIDashboardController, GraduateController
│   ├── Graduate/       GraduateDashboardController
│   ├── Employer/       EmployerController
│   ├── Auditor/        AuditorController
│   └── Public/         VerificationController
├── Models/
│   ├── User, HigherEducationInstitution, Graduate
│   ├── ApprovalWorkflow, CredentialDocument, ErrorReport
│   ├── FraudFlag, Verification, BulkVerification
└── Services/
    ├── CertificateNumberService  (ETH-YEAR-HEI-000001)
    ├── QrCodeService             (SVG QR codes)
    ├── PdfService                (A4 landscape certificates)
    └── FraudDetectionService     (automated fraud analysis)
```

---

## 📋 Credential Workflow

```
Graduate Data Entry (HEI Registrar)
        ↓
  HEI Admin Review
  [Approve / Reject]
        ↓
Ministry of Education Review
  [Approve → Certificate Generated]
  [Reject → Returned to HEI]
        ↓
  Public Verification Available
  Graduate receives downloadable PDF
```

---

## 🌐 Key Routes

| Route | Description |
|---|---|
| `/` | Public landing page |
| `/verify` | Public credential verification (no login) |
| `/admin/dashboard` | Super Admin control panel |
| `/ministry/dashboard` | Ministry approval queue |
| `/ministry/analytics` | Credential analytics (charts) |
| `/ministry/fraud` | Fraud flag management |
| `/hei/graduates` | Graduate record management |
| `/graduate/dashboard` | Graduate self-service |
| `/employer/verify` | Employer verification portal |
| `/auditor/logs` | Full audit trail |

---

## 🔒 Security

- Role-based access control via Spatie Permission
- All state-changing routes use CSRF protection
- Soft deletes on graduate records (no data loss)
- Every approval action logged with actor, timestamp, and IP
- Automated fraud detection on suspicious verification patterns

---

## 📄 License

This project was developed for the Federal Democratic Republic of Ethiopia, Ministry of Education.
