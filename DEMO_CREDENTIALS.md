# 🔐 NACVS Demo User Credentials

All demo accounts use the password: **`admin123456`**

Access the system at: **http://localhost:8000**

---

## 1️⃣ Super Admin (Full System Access)
**Role:** `super-admin`  
**Email:** `admin@nacvs.gov.et`  
**Password:** `admin123456`  
**Access:** User management, institution management, full system configuration

---

## 2️⃣ Ministry of Education Admin
**Role:** `ministry-admin`  
**Email:** `ministry@nacvs.gov.et`  
**Password:** `admin123456`  
**Access:** Final credential approval, fraud investigation, analytics, payment approvals

---

## 3️⃣ HEI Dean (Addis Ababa University)
**Role:** `hei-dean`  
**Email:** `dean@aau.edu.et`  
**Password:** `admin123456`  
**Access:** First-stage approval for AAU graduates (Dean level)

---

## 4️⃣ HEI Vice President (Addis Ababa University)
**Role:** `hei-vp`  
**Email:** `vp@aau.edu.et`  
**Password:** `admin123456`  
**Access:** Second-stage approval for AAU graduates (VP level)

---

## 5️⃣ HEI Registrar (Addis Ababa University)
**Role:** `hei-registrar`  
**Email:** `registrar@aau.edu.et`  
**Password:** `admin123456`  
**Access:** Data entry - create and submit AAU graduate records

---

## 6️⃣ HEI Dean (Jimma University)
**Role:** `hei-dean`  
**Email:** `dean@ju.edu.et`  
**Password:** `admin123456`  
**Access:** First-stage approval for JU graduates

---

## 7️⃣ HEI Vice President (Jimma University)
**Role:** `hei-vp`  
**Email:** `vp@ju.edu.et`  
**Password:** `admin123456`  
**Access:** Second-stage approval for JU graduates

---

## 8️⃣ HEI Admin (Legacy - Addis Ababa University)
**Role:** `hei-admin` (for backward compatibility)  
**Email:** `admin@aau.edu.et`  
**Password:** `admin123456`  
**Access:** General HEI administration for AAU

---

## 9️⃣ Graduate (Self-Service)
**Role:** `graduate`  
**Email:** `graduate@nacvs.et`  
**Password:** `admin123456`  
**Linked Graduate Record:** Abebe Bikila Demissie (Certificate: ETH-2024-AAU-000001)  
**Access:** View credential, download PDF certificate, report errors

---

## 🔟 Employer
**Role:** `employer`  
**Email:** `employer@nacvs.et`  
**Password:** `admin123456`  
**Organization:** Ethiopian Airlines HR  
**Access:** Verify credentials, bulk Excel upload, subscription management

---

## 1️⃣1️⃣ Auditor
**Role:** `auditor`  
**Email:** `auditor@nacvs.gov.et`  
**Password:** `admin123456`  
**Access:** Read-only access to full audit logs

---

## 1️⃣2️⃣ Chatbot Admin
**Role:** `chatbot-admin`  
**Email:** `chatbot@nacvs.gov.et`  
**Password:** `admin123456`  
**Access:** Manage chatbot FAQs and escalations

---

## 📊 Sample Data Created

### Institutions (3)
1. **Addis Ababa University (AAU)** - MOE-HEI-001
2. **Jimma University (JU)** - MOE-HEI-002
3. **Bahir Dar University (BDU)** - MOE-HEI-003

### Graduate Records (3)
1. **Abebe Bikila Demissie** (AAU)
   - Certificate: ETH-2024-AAU-000001
   - Status: MoE Approved ✅
   - Degree: BSc Computer Science
   - CGPA: 3.75

2. **Tigist Haile Gebreselassie** (AAU)
   - Status: VP Approved (pending Ministry)
   - Degree: BSc Electrical Engineering
   - CGPA: 3.50

3. **Dawit Kebede Tadesse** (JU)
   - Status: Pending (just submitted)
   - Degree: MSc Medicine
   - CGPA: 3.85

### Subscription Plans (3)
1. **Basic** - 500 ETB/month - 100 verifications
2. **Premium** - 1,500 ETB/month - 500 verifications
3. **Enterprise** - 5,000 ETB/month - Unlimited

---

## 🧪 Testing Workflows

### Workflow 1: Complete Approval Process
1. Login as **Registrar** (`registrar@aau.edu.et`) → Submit a new graduate
2. Login as **Dean** (`dean@aau.edu.et`) → Approve at Dean level
3. Login as **VP** (`vp@aau.edu.et`) → Approve at VP level
4. Login as **Ministry Admin** (`ministry@nacvs.gov.et`) → Final approval (generates certificate)

### Workflow 2: Graduate Self-Service
1. Login as **Graduate** (`graduate@nacvs.et`)
2. View your credential (ETH-2024-AAU-000001)
3. Download PDF certificate
4. Report an error (if needed)

### Workflow 3: Employer Verification
1. Login as **Employer** (`employer@nacvs.et`)
2. Choose a subscription plan
3. Verify a credential: **ETH-2024-AAU-000001**
4. Try bulk Excel upload

### Workflow 4: Fraud Investigation
1. Login as **Ministry Admin** (`ministry@nacvs.gov.et`)
2. Navigate to fraud detection dashboard
3. Review flagged verifications
4. Investigate suspicious patterns

### Workflow 5: Audit Trail
1. Login as **Auditor** (`auditor@nacvs.gov.et`)
2. View complete system activity logs
3. Filter by user, action, or date range

---

## 🌐 Public Verification (No Login Required)

Visit: **http://localhost:8000/verify**

Test certificate number: **ETH-2024-AAU-000001**

You'll see:
- Graduate full name
- Institution
- Degree details
- Graduation date
- QR code
- Verification timestamp

---

## 🔑 Quick Reference

| Role | Email | Primary Function |
|------|-------|------------------|
| Super Admin | admin@nacvs.gov.et | Full system control |
| Ministry Admin | ministry@nacvs.gov.et | Final approval & fraud |
| HEI Dean (AAU) | dean@aau.edu.et | First approval (AAU) |
| HEI VP (AAU) | vp@aau.edu.et | Second approval (AAU) |
| HEI Registrar (AAU) | registrar@aau.edu.et | Data entry (AAU) |
| HEI Dean (JU) | dean@ju.edu.et | First approval (JU) |
| HEI VP (JU) | vp@ju.edu.et | Second approval (JU) |
| Graduate | graduate@nacvs.et | View own credential |
| Employer | employer@nacvs.et | Verify & subscribe |
| Auditor | auditor@nacvs.gov.et | Audit logs |
| Chatbot Admin | chatbot@nacvs.gov.et | Manage chatbot |

**All passwords:** `admin123456`

---

## 🚀 Next Steps

1. ✅ Server is running at http://localhost:8000
2. ✅ All demo users seeded
3. ✅ Sample data created
4. ⏳ Add Chapa test keys to `.env` (see CHAPA_QUICK_START.md)
5. ⏳ Test subscription payment flow

Happy testing! 🎉
