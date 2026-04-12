# 🧪 NACVS End-to-End Testing Guide

## 🌐 Live URL
```
https://national-academic-credentials-production.up.railway.app
```

---

## 🔑 CONFIRMED WORKING ACCOUNTS (All passwords: `admin123456`)

| # | Role | Email | What they can do |
|---|------|-------|-----------------|
| 1 | **Super Admin** | `admin@nacvs.gov.et` | Create institutions, users, manage everything |
| 2 | **Ministry Admin** | `ministry@nacvs.gov.et` | Final credential approval |
| 3 | **HEI Admin (AAU)** | `admin@aau.edu.et` | Approve graduates at institution level |
| 4 | **HEI Registrar (AAU)** | `registrar@aau.edu.et` | Add new graduate records |
| 5 | **HEI Admin (Jimma)** | `admin@ju.edu.et` | Approve graduates at Jimma University |
| 6 | **Graduate** | `graduate@nacvs.et` | View own credential & download PDF |
| 7 | **Employer** | `employer@nacvs.et` | Verify graduate credentials |
| 8 | **Auditor** | `auditor@nacvs.gov.et` | View system audit logs |

> ⚠️ **Use ONLY the accounts in the table above** — they are pre-loaded in the database.
> Do NOT use accounts you tried to create manually (those may not have been saved).

---

## 📋 COMPLETE FLOW TEST (Follow Steps 1–8 in Order)

---

### ✅ STEP 1 — Super Admin Dashboard Check

1. Go to: `https://national-academic-credentials-production.up.railway.app/login`
2. Login:
   - **Email:** `admin@nacvs.gov.et`
   - **Password:** `admin123456`
3. ✅ Expected: Dashboard shows **8 Users, 3 Institutions, 3 Graduates**
4. Click **"Institutions"** → Should see: Addis Ababa University, Jimma University, Bahir Dar University
5. Click **"Manage Users"** → Should see all 8 demo users
6. **Logout** (click your name/icon top right → Logout)

---

### ✅ STEP 2 — HEI Registrar Adds a New Graduate

1. Login with:
   - **Email:** `registrar@aau.edu.et`
   - **Password:** `admin123456`
2. ✅ Expected: HEI Dashboard for **Addis Ababa University**
3. Click **"Graduates"** in the sidebar
4. Click **"Add Graduate"** button
5. Fill in the form:
   - **Full Name:** `Dawit Tadesse`
   - **Gender:** `Male`
   - **Date of Birth:** `1998-05-15`
   - **Student ID:** `AAU/CS/2024/099`
   - **Program/Major:** `Computer Science`
   - **Department:** `Technology`
   - **Degree Level:** `Bachelor`
   - **Graduation Date:** `2024-07-20`
   - **GPA:** `3.65`
6. Click **Save / Submit**
7. ✅ Expected: Success message. Graduate appears with status **"Pending"**
8. **Logout**

---

### ✅ STEP 3 — HEI Admin Approves the Graduate at Institution Level

1. Login with:
   - **Email:** `admin@aau.edu.et`
   - **Password:** `admin123456`
2. ✅ Expected: HEI Dashboard for Addis Ababa University
3. Click **"Approvals"** or **"Pending Approvals"** in the sidebar
4. Find **"Dawit Tadesse"** in the list
5. Click **"Approve"**
6. ✅ Expected: Status changes to **"Approved"** — moves to Ministry queue
7. **Logout**

---

### ✅ STEP 4 — Ministry Admin Gives Final Approval

1. Login with:
   - **Email:** `ministry@nacvs.gov.et`
   - **Password:** `admin123456`
2. ✅ Expected: Ministry Dashboard with credential stats
3. Click **"Pending Credentials"** or **"Credentials"** in the sidebar
4. Find **"Dawit Tadesse"** in the list
5. Click **"Approve"** to give final Ministry-level approval
6. ✅ Expected: Status becomes **"Verified"** ✅
7. **Note the Certificate Number** shown (e.g. `NACVS-AAU-2024-XXXXX`)
8. **Logout**

---

### ✅ STEP 5 — Graduate Checks Own Dashboard

1. Login with:
   - **Email:** `graduate@nacvs.et`
   - **Password:** `admin123456`
2. ✅ Expected: Graduate Dashboard showing credential details
3. Look for: **QR code**, **Certificate Number**, **Download PDF** button
4. Click **"Download PDF"** → Should download a credential certificate
5. **Logout**

---

### ✅ STEP 6 — Public Credential Verification (No Login Needed)

1. Go to: `https://national-academic-credentials-production.up.railway.app/`
2. Find the **"Verify a Credential"** form on the landing page
3. Enter the **Certificate Number** from Step 4
4. Click **"Verify"**
5. ✅ Expected: Page shows verified graduate's details (name, institution, program, graduation date)

---

### ✅ STEP 7 — Employer Verification

1. Login with:
   - **Email:** `employer@nacvs.et`
   - **Password:** `admin123456`
2. ✅ Expected: Employer Dashboard with verification tools
3. Search for a graduate by name or certificate number
4. ✅ Expected: Shows credential status (Verified / Not Found)
5. **Logout**

---

### ✅ STEP 8 — Auditor Log Check

1. Login with:
   - **Email:** `auditor@nacvs.gov.et`
   - **Password:** `admin123456`
2. ✅ Expected: Audit log showing all system actions
3. You should see entries for the approvals done in Steps 3 & 4
4. **Logout**

---

## 🔄 The Approval Flow (Visual)

```
 [Registrar]  →  Creates Graduate Record
                         ↓
                  Status: PENDING 🟡
                         ↓
 [HEI Admin]  →  Approves at Institution Level
                         ↓
                  Status: HEI APPROVED 🟠
                         ↓
 [Ministry]   →  Final Ministry Approval
                         ↓
                  Status: VERIFIED ✅
                         ↓
           Certificate Number + QR Code generated
                         ↓
           Public can verify using certificate number
```

---

## ⚠️ Common Issues & Fixes

| Problem | Cause | Fix |
|---------|-------|-----|
| "Credentials do not match" | Using an account not in the table above | Only use accounts from the confirmed table |
| Page shows 500 error | Server error | Take a screenshot and tell me the URL |
| Login page looks unstyled | Old browser cache | Press Ctrl+Shift+R to hard-refresh |
| Can't find "Add Graduate" | Wrong role logged in | Must be Registrar, not HEI Admin |
| Graduate not showing in approvals | Must submit for approval first | Click "Submit for Approval" on the graduate record |

---

## 🎯 Testing Checklist

- [ ] **Step 1** — Super Admin dashboard loads with 8 users, 3 institutions
- [ ] **Step 2** — Registrar can add a new graduate
- [ ] **Step 3** — HEI Admin can approve the graduate
- [ ] **Step 4** — Ministry Admin gives final approval → status = Verified
- [ ] **Step 5** — Graduate dashboard shows credential + QR code + PDF download
- [ ] **Step 6** — Public verify page confirms the certificate
- [ ] **Step 7** — Employer can search and verify
- [ ] **Step 8** — Auditor sees logs of all actions
