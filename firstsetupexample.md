# ✨ NACVS: First Setup & Complete End-to-End Workflow

This document provides a highly visual, step-by-step guide to testing the **National Academic Credentials Verification System (NACVS)** from start to finish. It covers everything from setting up unversities down to public verification.

---

## 🗺️ The Big Picture: Approval Workflow

Here is how data flows through the system:

```mermaid
sequenceDiagram
    participant S as Super Admin
    participant R as HEI Registrar
    participant A as HEI Admin
    participant M as Ministry Admin
    participant G as Graduate / Public

    S->>S: 1. Setup Universities & Users
    Note over R,A: HEI Level
    R->>A: 2. Submit Graduate Data
    A->>M: 3. Review & Approve (moves to Ministry)
    Note over M: Ministry Level
    M->>G: 4. Final Approval (Generates ETH-** Cert & QR)
    G->>G: 5. Publicly Verify or Download PDF
```

---

## 🔑 Your Testing Cast (Demo Credentials)

All users share the same test password: **`admin123456`** *(except Registrar which is `password123`)*.

| Role | Email | Password | What They Do |
|:---|:---|:---|:---|
| 🛡️ **Super Admin** | `admin@nacvs.gov.et` | `admin123456` | Creates Institutions & assigns role accounts. |
| 🎓 **HEI Registrar** | `registrar@aau.edu.et` | `password123` | Enters raw data for graduating students. |
| 🏛️ **HEI Admin** | `admin@aau.edu.et` | `admin123456` | Verifies Registrar data and sends to Ministry. |
| 🏛️ **Ministry Admin** | `ministry@nacvs.gov.et` | `admin123456` | Final check. Issues the official Certificate Number. |
| 🏢 **Employer** | `employer@nacvs.et` | `admin123456` | Verifies generated certificates. |
| 👨‍🎓 **Graduate** | `graduate@nacvs.et` | `admin123456` | Views their own credential & reports errors. |
| 👁️ **Auditor** | `auditor@nacvs.gov.et` | `admin123456` | Watches the audit logs for all actions. |

> **Note:** Ensure your server is running using `php artisan serve` before starting. Navigate to `http://127.0.0.1:8000` for all steps.

---

## 🎬 Step-by-Step Test Guide

### Step 1: System Setup (The Super Admin)
If you want to start from absolute scratch, you act as the Super Admin to configure the system.
*(Note: The `php artisan db:seed` command already did this for you, but you can test the UI).*

1. **Login:** `admin@nacvs.gov.et` / `admin123456`
2. **Action 1 - Institutions:** Go to **Institutions** on the sidebar. You can click "Add Institution" to create a new university (e.g., *Haramaya University*).
3. **Action 2 - Users:** Go to **Manage Users**. Click "Add User".
    * You can create a new Registrar for the university you just created.
    * Make sure to assign them the **HEI Registrar** role and link them to the specific institution.
4. **Logout** using the top-right menu.

---

### Step 2: Data Entry (The HEI Registrar)
Let's pretend a student named "Kebede" just graduated. We need to enter his data.

1. **Login:** `registrar@aau.edu.et` / `password123`
2. **Navigate:** Click **Add Graduate** in the sidebar.
3. **Action:** Fill out the form. 
    * Name: *Kebede Alemu*
    * Student ID: *AAU/2024/999*
    * Program: *Accounting*
4. Click **Submit**. You will see a success message. The record is now saved locally at the university level.
5. **Logout**.

---

### Step 3: University Verification (The HEI Admin)
The university must verify the Registrar's data before sending it to the government.

1. **Login:** `admin@aau.edu.et` / `admin123456`
2. **Navigate:** Click **Approvals** in the sidebar.
3. **Action:** You will see "Kebede Alemu" sitting in the pending list.
4. Click **Review**. Look over the details.
5. Click the green **Approve** button. 
    * *(Behind the scenes: The record's status changes to `hei_approved` and it is pushed up to the Ministry).*
6. **Logout**.

---

### Step 4: Final Certification (The Ministry Admin)
The Ministry of Education does the final check and issues the official national certificate.

1. **Login:** `ministry@nacvs.gov.et` / `admin123456`
2. **Navigate:** Click **Pending Approval** in the sidebar.
3. **Action:** You will see "Kebede Alemu" waiting here.
4. Click **Review**. 
5. Click **Approve**.
    * 🎉 **MAGIC HAPPENS HERE:** The system instantly generates a unique Certificate Number (e.g., `ETH-2024-AAU-000002`), saves a QR code, and builds a printable PDF.
6. **Logout**.

---

### Step 5: The Payoff! (Public Verification)
Now anyone in the world can verify this degree.

1. **Navigate:** Go to `http://127.0.0.1:8000/verify` (You do NOT need to be logged in).
2. **Action:** Enter the certificate number generated in Step 4 (or use the seeded one: `ETH-2024-AAU-000001`).
3. Click Verify.
4. **Result:** You will see a bright green screen showing the valid credential, the student's name, and their photo.

---

### Step 6: Graduate Self-Service (Optional)
The graduate can log in to download their PDF.
*(Testing with the seeded graduate user)*

1. **Login:** `graduate@nacvs.et` / `admin123456`
2. **Action:** You will immediately see your beautiful Credential Card.
3. Click **Download PDF** to get the official A4 certificate.
4. **Logout**.

---

### Step 7: The Watchdog (The Auditor)
Finally, let's verify that the system is secure and tracking everything.

1. **Login:** `auditor@nacvs.gov.et` / `admin123456`
2. **Navigate:** Click **Audit Logs**.
3. **Action:** Read the table. You will see an exact timeline of everything you just did:
    * *"Registrar logged in"*
    * *"Registrar created graduate record"*
    * *"HEI Admin approved record"*
    * *"Ministry Admin approved record"*
    * *"Public verification lookup performed"*
    
This ensures total accountability across the platform!
