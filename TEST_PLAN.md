# NACVS Manual Test Plan

This plan is for understanding and validating the National Academic Credentials Verification System locally.

## Test Environment

- Backend: Laravel 11 / PHP 8.2
- Database: SQLite (`database/database.sqlite`)
- Frontend: Blade + Vite
- Local URL: `http://127.0.0.1:8000`
- Demo password: `admin123456`

Start the application from PowerShell with:

```powershell
& "C:\xampp\php\php.exe" artisan serve --host=127.0.0.1 --port=8000
```

Use `npm run dev` in a second terminal when testing Vite-driven frontend changes. The committed/generated CSS may still allow the Blade screens to render without Vite.

## Result Recording

For every test, record:

1. Preconditions and account used.
2. Exact URL and action.
3. Expected result.
4. Actual result, screenshot, and relevant `storage/logs/laravel.log` entry.
5. Status: `PASS`, `FAIL`, `BLOCKED`, or `NOT IMPLEMENTED`.

Do not use production data for destructive tests. Use the seeded SQLite database or reset a disposable local database before repeating the full flow.

## Phase 0: Runtime and Data Baseline

| ID | Scenario | Expected |
|---|---|---|
| 0.1 | `php artisan about` | Laravel boots with local environment and SQLite |
| 0.2 | `php artisan migrate:status` | All migrations are applied |
| 0.3 | `php artisan route:list` | Public, auth, role dashboards, verification, chatbot routes exist |
| 0.4 | Visit `/` | Landing page loads with no 500 error |
| 0.5 | Visit `/verify` | Public verification form loads without login |
| 0.6 | Inspect seeded records | Roles, institutions, users, and sample graduates exist |

## Phase 1: Authentication and Authorization

Test login and logout for each seeded account:

- `admin@nacvs.gov.et` - Super Admin
- `ministry@nacvs.gov.et` - Ministry Admin
- `admin@aau.edu.et` - HEI Admin
- `dean@aau.edu.et` - HEI Dean
- `vp@aau.edu.et` - HEI Vice President
- `registrar@aau.edu.et` - HEI Registrar
- `graduate@nacvs.et` - Graduate
- `employer@nacvs.et` - Employer
- `auditor@nacvs.gov.et` - Auditor

Scenarios:

| ID | Scenario | Expected |
|---|---|---|
| 1.1 | Valid login | Redirects to the correct role dashboard |
| 1.2 | Invalid password | Validation/error message; no session |
| 1.3 | Logout | Session is invalidated and protected pages redirect to login |
| 1.4 | Guest opens protected URL | Redirects to `/login` |
| 1.5 | User opens another role's URL | Access denied or redirected; no data exposure |
| 1.6 | Unverified account | Email verification middleware behaves as intended |
| 1.7 | Dean/VP login | Both reach the HEI dashboard and see only their allowed actions |

## Phase 2: Super Admin and Institution Management

| ID | Scenario | Expected |
|---|---|---|
| 2.1 | Admin dashboard | Counts and summary widgets load |
| 2.2 | List institutions | Seeded institutions are visible |
| 2.3 | Create institution | New institution is saved and appears in list |
| 2.4 | Create user and assign role | User can log in with assigned role |
| 2.5 | Change role / deactivate user | Access changes immediately and safely |
| 2.6 | Update system settings | Settings persist after reload |
| 2.7 | Clear cache | Action completes without breaking routes or permissions |

## Phase 3: Credential Lifecycle

Run this as a fresh end-to-end record using a unique student ID.

| ID | Actor | Scenario | Expected |
|---|---|---|---|
| 3.1 | Registrar | Open graduate creation form | Form loads and institution is scoped correctly |
| 3.2 | Registrar | Submit valid graduate data | Record is created with `pending` status and workflow log |
| 3.3 | Registrar | Submit invalid/missing data | Validation prevents creation and preserves entered values |
| 3.4 | Registrar | Edit pending/rejected record | Allowed fields update; approved records cannot be edited |
| 3.5 | Dean | Approve pending record | Status becomes `dean_approved`, actor/time are recorded |
| 3.6 | Dean | Reject pending record | Status becomes `dean_rejected`; remarks are required |
| 3.7 | VP | Approve dean-approved record | Status becomes `vp_approved` |
| 3.8 | VP | Reject dean-approved record | Status becomes `vp_rejected`; remarks are required |
| 3.9 | Ministry | Approve VP-approved record | Certificate number, QR, PDF, status, actor/time are created |
| 3.10 | Ministry | Reject VP-approved record | Status becomes `moe_rejected`; remarks are stored |
| 3.11 | Ministry | Revoke approved record | Status becomes `revoked`; public verification is no longer valid |
| 3.12 | Any actor | Attempt an out-of-order approval | Request is rejected and status does not jump stages |
| 3.13 | Any actor | Access another institution's record | Request is denied unless super admin/ministry access is intended |

## Phase 4: Credential Artifacts and Graduate Self-Service

| ID | Scenario | Expected |
|---|---|---|
| 4.1 | Graduate dashboard | Linked graduate record and current status are visible |
| 4.2 | Approved graduate opens credential | Certificate details are complete |
| 4.3 | Download PDF | PDF downloads successfully and is readable |
| 4.4 | View QR | QR response/image loads and points to `/verify/{certificate}` |
| 4.5 | Submit error report | Report is saved and visible to authorized staff |
| 4.6 | Graduate without linked record | Graceful empty state, no exception |

## Phase 5: Public Verification and Fraud Detection

| ID | Scenario | Expected |
|---|---|---|
| 5.1 | Search valid certificate | Shows verified status and public-safe details |
| 5.2 | Search pending certificate | Shows not-yet-verified status |
| 5.3 | Search unknown certificate | Shows not found result without leaking data |
| 5.4 | Search valid Fayda ID | Finds approved credential |
| 5.5 | Search invalid Fayda ID | Shows not found result |
| 5.6 | Open QR URL | Logs a QR verification and shows the same result |
| 5.7 | Repeat lookup over threshold | Creates one open suspicious-pattern fraud flag |
| 5.8 | Duplicate Fayda ID approval | Creates a duplicate identity fraud flag |
| 5.9 | Ministry resolves fraud flag | Flag becomes resolved and graduate fraud state clears when no open flags remain |
| 5.10 | Verify revoked credential | Result is not presented as valid |

## Phase 6: Employer Verification and Bulk Upload

| ID | Scenario | Expected |
|---|---|---|
| 6.1 | Employer dashboard | Dashboard loads without SQL/column errors |
| 6.2 | Employer verification page | Individual verification UI is usable |
| 6.3 | Search valid/invalid credential | Correct result and verification log |
| 6.4 | Upload valid CSV/XLSX | Upload record is created |
| 6.5 | Upload oversized/invalid file | Validation rejects it |
| 6.6 | Process bulk result | Result file and counts become available |

The current code creates a `BulkVerification` record but leaves processing as a TODO. Treat 6.6 as `NOT IMPLEMENTED` until a queue/job processor exists.

## Phase 7: Chatbot and Administration

| ID | Scenario | Expected |
|---|---|---|
| 7.1 | Public chatbot widget | Widget opens and sends a message |
| 7.2 | FAQ question | FAQ response is returned without external API use |
| 7.3 | Certificate number lookup | Database-backed status/details are returned |
| 7.4 | Unknown certificate | Not-found response and fraud-report option are shown |
| 7.5 | Groq unavailable | Graceful escalation fallback; no user-facing 500 |
| 7.6 | Chatbot admin dashboard | Conversations/escalations/FAQ screens load |
| 7.7 | Create/update/delete FAQ | FAQ lifecycle works and affects responses |
| 7.8 | Resolve escalation | Escalation status and notes update |
| 7.9 | Diagnose endpoint | Configuration status is reported without exposing secrets |

## Phase 8: Audit, Localization, UI, and Resilience

| ID | Scenario | Expected |
|---|---|---|
| 8.1 | Auditor dashboard/logs | Approval and verification events are visible |
| 8.2 | Switch language | `en`/`am` selection persists and visible strings change where translated |
| 8.3 | Mobile viewport | Navigation, tables, forms, and chatbot remain usable |
| 8.4 | Direct bookmarked URLs | Correct auth/role behavior after refresh |
| 8.5 | Missing PDF/QR file | Application shows a controlled error or regeneration path |
| 8.6 | Duplicate approval request | No duplicate certificates or workflow records are created |
| 8.7 | External Groq failure | Timeout/error is logged and fallback response works |
| 8.8 | CSRF and validation | State-changing requests require CSRF and reject malformed input |

## Known Risks to Confirm During Testing

1. `EmployerController` references `verified_by_user_id` and `result`, while the verification migration defines `verified_by`, `was_found`, and `was_valid`.
2. `User::getDashboardRoute()` does not explicitly route `hei-dean` or `hei-vp`.
3. Ministry approval does not visibly guard against approving a record outside `vp_approved`.
4. Certificate sequence generation uses a count and can collide under concurrent approvals.
5. Employer bulk processing is not implemented beyond file storage and record creation.
6. The fraud threshold is configured but the service uses a hard-coded constant.
7. Core credential workflows have limited automated test coverage.
8. Local PHP emits a duplicate `openssl` module warning; this is an environment configuration issue, not necessarily an application failure.

## Current Test Status

Update this section during execution:

- Phase 0: `IN PROGRESS`
- Phase 1: `NOT STARTED`
- Phase 2: `NOT STARTED`
- Phase 3: `NOT STARTED`
- Phase 4: `NOT STARTED`
- Phase 5: `NOT STARTED`
- Phase 6: `NOT STARTED`
- Phase 7: `NOT STARTED`
- Phase 8: `NOT STARTED`
