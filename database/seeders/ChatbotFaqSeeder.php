<?php

namespace Database\Seeders;

use App\Models\ChatbotFaq;
use Illuminate\Database\Seeder;

class ChatbotFaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            // ── Verification ──
            [
                'category' => 'verification',
                'language' => 'en',
                'keywords' => ['verify', 'check certificate', 'how to verify', 'verification'],
                'question' => 'How do I verify a certificate?',
                'answer'   => "**How to verify a credential on NACVS:**\n\n1️⃣ Enter the **Certificate Number** (e.g. `ETH-2024-AAU-000042`) on the homepage\n2️⃣ Or scan the **QR code** on the physical certificate\n3️⃣ Or search by **Fayda National ID**\n\n✅ A valid credential will display the graduate's name, institution, degree, and Ministry approval status.",
            ],
            [
                'category' => 'verification',
                'language' => 'en',
                'keywords' => ['qr code', 'scan', 'qr'],
                'question' => 'How does QR code verification work?',
                'answer'   => "Every approved credential gets a unique QR code. Scan it with any phone camera — it links directly to the NACVS verification page showing the real-time status of that credential.",
            ],
            [
                'category' => 'verification',
                'language' => 'en',
                'keywords' => ['employer', 'hiring', 'bulk verify', 'multiple candidates'],
                'question' => 'I am an employer — how do I verify multiple candidates?',
                'answer'   => "Employers can verify credentials individually on the homepage, or log in to the **Employer Portal** to use the bulk verification feature. Upload a spreadsheet of certificate numbers and get results for all candidates at once.",
            ],

            // ── Process ──
            [
                'category' => 'process',
                'language' => 'en',
                'keywords' => ['how long', 'processing time', 'waiting', 'when approved'],
                'question' => 'How long does credential approval take?',
                'answer'   => "Processing times:\n• **HEI Review:** 1–5 business days\n• **Ministry (MoE) Review:** 3–7 business days\n\nYou can check your status anytime by logging in to your graduate portal.",
            ],
            [
                'category' => 'process',
                'language' => 'en',
                'keywords' => ['rejected', 'why rejected', 'rejection'],
                'question' => 'My credential was rejected. What do I do?',
                'answer'   => "If your credential was rejected, the reason is shown in your graduate portal under **My Credential → Status**. Common reasons include missing data or mismatched information. Contact your university registrar to correct and resubmit.",
            ],
            [
                'category' => 'process',
                'language' => 'en',
                'keywords' => ['submit', 'submission', 'how to submit', 'registrar submit'],
                'question' => 'How does a university submit graduate records?',
                'answer'   => "University registrars log in to the **HEI Portal**, navigate to **Add Graduate**, and fill in personal + academic details. The record is then approved by the university's Dean and Vice President, and finally by the Ministry of Education. Only accredited institutions can submit.",
            ],
            [
                'category' => 'process',
                'language' => 'en',
                'keywords' => ['status', 'pending', 'my status', 'check status'],
                'question' => 'How do I check my credential status?',
                'answer'   => "Log in to your **Graduate Portal** at the NACVS website. Your dashboard shows your current credential status:\n• **Pending** – Waiting for the Dean\n• **Dean Approved** – Waiting for the Vice President\n• **VP Approved** – Waiting for the Ministry of Education\n• **Verified** – Fully approved and publicly verifiable\n• **Rejected** – See the reason and contact your registrar",
            ],

            // ── Institutions ──
            [
                'category' => 'institutions',
                'language' => 'en',
                'keywords' => ['accredited', 'registered university', 'official university', 'list universities'],
                'question' => 'Which universities are registered in NACVS?',
                'answer'   => "All universities registered in NACVS are officially accredited by the Ethiopian Ministry of Education. This includes public universities (AAU, Bahir Dar, Jimma, etc.) and accredited private universities (St. Mary's, Unity, etc.). You can search for a specific institution by name here.",
            ],

            // ── Security & Fraud ──
            [
                'category' => 'fraud',
                'language' => 'en',
                'keywords' => ['fake', 'suspicious', 'fraud', 'forgery', 'counterfeit'],
                'question' => 'I think a certificate is fake. How do I report it?',
                'answer'   => "⚠️ To report a suspected fraudulent certificate:\n\n1️⃣ Provide the **certificate number** from the document\n2️⃣ I will escalate your report to our **Fraud Officer** at the Ministry of Education\n3️⃣ An investigation will be opened and the document holder may be contacted\n\nWould you like to proceed with a fraud report?",
            ],

            // ── General ──
            [
                'category' => 'general',
                'language' => 'en',
                'keywords' => ['fayda', 'national id', 'digital id'],
                'question' => 'What is a Fayda National ID?',
                'answer'   => "The **Fayda National ID** is Ethiopia's digital identity system. In NACVS, it is used to prevent duplicate and fraudulent credential submissions. Each graduate's record is linked to their unique Fayda ID, ensuring one person cannot have multiple fraudulent credentials.",
            ],
            [
                'category' => 'general',
                'language' => 'en',
                'keywords' => ['what is nacvs', 'about nacvs', 'what does nacvs do'],
                'question' => 'What is NACVS?',
                'answer'   => "**NACVS** (National Academic Credentials Verification System) is Ethiopia's official government platform for verifying university degrees, diplomas, and certificates. It is operated under the Ministry of Education and ensures every academic credential from registered institutions is authentic and tamper-proof.",
            ],
            [
                'category' => 'general',
                'language' => 'en',
                'keywords' => ['download', 'pdf', 'my certificate', 'print'],
                'question' => 'How do I download my digital certificate?',
                'answer'   => "Log in to your **Graduate Portal** and go to **My Credential**. If your credential is fully approved (status: Verified), you will see a **Download PDF** button. The PDF includes a QR code for instant verification.",
            ],
            [
                'category' => 'general',
                'language' => 'en',
                'keywords' => ['foreign', 'abroad', 'embassy', 'international', 'visa'],
                'question' => 'Can foreign institutions verify Ethiopian credentials through NACVS?',
                'answer'   => "Yes. NACVS is publicly accessible. Any foreign university, embassy, or employer can verify an Ethiopian academic credential by entering the certificate number on our public verification page. No account is required for basic verification.",
            ],

            // ── Amharic FAQs ──
            [
                'category' => 'verification',
                'language' => 'am',
                'keywords' => ['ማረጋገጥ', 'ሰርተፊኬት', 'እንዴት', 'ማረጋገጫ'],
                'question' => 'ሰርተፊኬቴን እንዴት ማረጋገጥ እችላለሁ?',
                'answer'   => "**የምስክር ወረቀት ማረጋገጫ:**\n\n1️⃣ የሰርተፊኬት ቁጥርዎን ያስገቡ (ለምሳሌ `ETH-2024-AAU-000042`)\n2️⃣ ወይም በምስክር ወረቀቱ ላይ ያለውን **QR ኮድ** ይቃኙ\n3️⃣ ወይም በ**ፋይዳ ብሄራዊ መታወቂያ** ይፈልጉ",
            ],
            [
                'category' => 'general',
                'language' => 'am',
                'keywords' => ['ምንድን', 'ስርዓት', 'ናክቭስ'],
                'question' => 'NACVS ምንድን ነው?',
                'answer'   => "**NACVS** (ብሄራዊ የአካዳሚክ ማስረጃ ማረጋገጫ ስርዓት) የኢትዮጵያ ኦፊሴላዊ የመንግስት መድረክ ነው። ከተመዘገቡ ዩኒቨርሲቲዎች የሚሰጡ ዲግሪዎችን፣ ዲፕሎማዎችን እና ሰርተፊኬቶችን ለማረጋገጥ ያገለግላል።",
            ],
        ];

        foreach ($faqs as $faq) {
            ChatbotFaq::updateOrCreate(
                ['question' => $faq['question'], 'language' => $faq['language']],
                $faq,
            );
        }
    }
}
