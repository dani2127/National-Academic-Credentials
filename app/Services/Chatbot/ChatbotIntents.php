<?php

namespace App\Services\Chatbot;

/**
 * Built-in intents of the NACVS assistant (zero tokens): greetings, how-to answers,
 * and recognising "yes" / fraud talk. Bilingual: English words match as whole words
 * ("hi" must not match "this"); Amharic words match anywhere, because Amharic adds
 * suffixes to words (ማረጋገጫ → ማረጋገጫውን).
 *
 * Admin-managed FAQs (FaqMatcher) are checked before these.
 */
class ChatbotIntents
{
    /**
     * name => [English triggers, Amharic triggers]. Order matters: first match wins.
     */
    private const TRIGGERS = [
        'fraud'      => [['fake', 'fraud', 'fraudulent', 'forged', 'forgery', 'suspicious', 'not real'], ['ማጭበርበር', 'የተጭበረበረ', 'ሐሰተኛ', 'ሀሰተኛ', 'ውሸት', 'ፎርጅድ']],
        'verify'     => [['how to verify', 'how do i verify', 'how can i verify', 'verify a certificate', 'verify certificate', 'check certificate', 'check a certificate', 'verification process'], ['ማረጋገጥ', 'ማረጋገጫ', 'አረጋግጥ', 'ማጣራት']],
        'processing' => [['how long', 'processing time', 'when will', 'waiting time'], ['ስንት ቀን', 'ጊዜ ይወስዳል', 'መቼ ነው', 'ምን ያህል ጊዜ']],
        'download'   => [['download certificate', 'download my certificate', 'get pdf', 'my certificate', 'print certificate', 'download pdf'], ['ማውረድ', 'አውርድ', 'ማተም']],
        'accredited' => [['accredited', 'accreditation', 'registered universities', 'list of universities', 'official university'], ['እውቅና', 'የተመዘገቡ ዩኒቨርሲቲዎች']],
        'fayda'      => [['fayda', 'national id', 'digital id'], ['ፋይዳ', 'ብሔራዊ መታወቂያ', 'መታወቂያ']],
        'rejected'   => [['rejected', 'rejection', 'why reject'], ['ውድቅ']],
        'who'        => [['who are you', 'what are you', 'what is nacvs'], ['ማን ነህ', 'ማን ነሽ', 'ምንድን ነህ', 'ምንድን ነሽ', 'NACVS ምንድን']],
        'thanks'     => [['thank you', 'thanks', 'thank', 'thx'], ['አመሰግናለሁ', 'እናመሰግናለን', 'አመሰግናለው', 'ግሩም']],
        'greeting'   => [['hello', 'hi', 'hey', 'greetings', 'good morning', 'good afternoon', 'good evening', 'selam', 'salam', 'selamnew', 'tena yistilign'], ['ሰላም', 'ጤና ይስጥልኝ', 'እንደምን', 'ሰላምታ']],
    ];

    /** Replies a visitor can give to "report this as suspicious?" */
    private const AFFIRMATIVE = '/^\s*(yes|y|yeah|yep|yes please|ok|okay|sure|report|report it|please report|አዎ|አዎን|እሺ|ሪፖርት አድርግ)\s*[.!]*\s*$/iu';

    public function answer(string $message, string $lang): ?string
    {
        foreach (self::TRIGGERS as $intent => [$english, $amharic]) {
            if ($this->mentions($message, $english, $amharic)) {
                return $this->reply($intent, $this->replyLanguage($message, $lang));
            }
        }

        return null;
    }

    public function isAffirmative(string $message): bool
    {
        return (bool) preg_match(self::AFFIRMATIVE, $message);
    }

    /**
     * "staff", "talk to a human", "ሰራተኛ": the whole message asks for a person, so a
     * question like "staff approval time?" is still answered normally.
     */
    private const STAFF_REQUEST = '/^\s*(please\s+)?((i\s+)?(want|need|would like)\s+(to\s+)?|can\s+i\s+|let\s+me\s+)?((talk|speak|chat)\s+(to|with)\s+)?'
        . '(a\s+|the\s+|your\s+)?(staff|human|person|real\s+person|agent|someone|support(\s+team)?|customer\s+service)(\s+please)?\s*[.!?]*\s*$/iu';

    public function isStaffRequest(string $message): bool
    {
        return (bool) preg_match(self::STAFF_REQUEST, $message)
            || (bool) preg_match('/^\s*(ሰራተኛ|ሠራተኛ|ከሰው\s*ጋር|ሰው\s*እፈልጋለሁ|ከሠራተኛ\s*ጋር\s*ማውራት\s*እፈልጋለሁ)\s*[.!?።]*\s*$/u', $message);
    }

    public function isAboutFraud(string $message): bool
    {
        return $this->mentions($message, ...self::TRIGGERS['fraud']);
    }

    /** Answer in Amharic when the visitor writes Ethiopic script, whatever the toggle says. */
    public function replyLanguage(string $message, string $lang): string
    {
        return preg_match('/\p{Ethiopic}/u', $message) ? 'am' : $lang;
    }

    /**
     * @param string[] $english whole words / phrases
     * @param string[] $amharic substrings
     */
    public function mentions(string $message, array $english, array $amharic = []): bool
    {
        $text = mb_strtolower($message);

        foreach ($english as $phrase) {
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote(mb_strtolower($phrase), '/') . '(?![\p{L}\p{N}])/u', $text)) {
                return true;
            }
        }
        foreach ($amharic as $word) {
            if (str_contains($text, $word)) {
                return true;
            }
        }

        return false;
    }

    public function reply(string $intent, string $lang): string
    {
        return self::REPLIES[$intent][$lang === 'am' ? 'am' : 'en'];
    }

    private const REPLIES = [
        'fraud' => [
            'en' => "⚠️ To report a suspected fraudulent certificate, type its **certificate number** here. If it is not in the national register, I'll offer to send a report to the Ministry of Education's Fraud Officer.",
            'am' => "⚠️ የተጭበረበረ መስሎ የሚታይ ሰርተፊኬትን ሪፖርት ለማድረግ **የሰርተፊኬት ቁጥሩን** እዚህ ይጻፉ። ቁጥሩ በብሔራዊ መዝገቡ ውስጥ ከሌለ ሪፖርቱን ለትምህርት ሚኒስቴር የማጭበርበር ኦፊሰር እንድልክ እጠይቅዎታለሁ።",
        ],
        'verify' => [
            'en' => "**How to verify a credential on NACVS:**\n\n1️⃣ Enter the **Certificate Number** (e.g. `ETH-2024-AAU-000042`) in the search box on the homepage\n2️⃣ Or scan the **QR code** on the physical certificate\n3️⃣ Signed-in employers can also search by **Fayda National ID**\n\n✅ A verified credential shows the graduate's name, institution, degree and Ministry approval.\n\nYou can also type a certificate number here and I'll verify it instantly!",
            'am' => "**በNACVS ማስረጃን እንዴት ማረጋገጥ ይቻላል:**\n\n1️⃣ በዋናው ገጽ የፍለጋ ሳጥን ውስጥ **የሰርተፊኬት ቁጥሩን** (ለምሳሌ `ETH-2024-AAU-000042`) ያስገቡ\n2️⃣ ወይም በሰርተፊኬቱ ላይ ያለውን **QR ኮድ** ይቃኙ\n3️⃣ የገቡ አሠሪዎች በ**ፋይዳ ብሔራዊ መታወቂያ**ም መፈለግ ይችላሉ\n\n✅ የተረጋገጠ ማስረጃ የተመራቂውን ስም፣ ተቋም፣ ዲግሪ እና የሚኒስቴሩን ማረጋገጫ ያሳያል።\n\nየሰርተፊኬት ቁጥሩን እዚህ ቢጽፉም ወዲያውኑ አረጋግጣለሁ!",
        ],
        'processing' => [
            'en' => "Processing times: the institution's review (Dean, then Vice President) usually takes 1–5 business days, and the Ministry of Education review 3–7 business days. Graduates can follow their status any time in the graduate portal.",
            'am' => "የሂደት ጊዜ፦ የተቋሙ ግምገማ (ዲን፣ ከዚያ ምክትል ፕሬዚዳንት) ብዙውን ጊዜ 1–5 የሥራ ቀናት፣ የትምህርት ሚኒስቴር ግምገማ ደግሞ 3–7 የሥራ ቀናት ይወስዳል። ተመራቂዎች ሁኔታቸውን በማንኛውም ጊዜ በተመራቂ ገጻቸው መከታተል ይችላሉ።",
        ],
        'download' => [
            'en' => "Sign in to your graduate portal and open **My Credential** to download your PDF certificate. If there is no download button yet, your credential is still waiting for Ministry approval.",
            'am' => "ወደ ተመራቂ ገጽዎ ገብተው **My Credential** ውስጥ የPDF ሰርተፊኬትዎን ያውርዱ። የማውረጃ ቁልፉ ገና ካልታየ ማስረጃዎ አሁንም የሚኒስቴሩን ማረጋገጫ እየጠበቀ ነው።",
        ],
        'accredited' => [
            'en' => "All universities registered in NACVS are accredited by the Ethiopian Ministry of Education. To check one, ask for example: *Is AAU accredited?*",
            'am' => "በNACVS የተመዘገቡ ሁሉም ዩኒቨርሲቲዎች በኢትዮጵያ ትምህርት ሚኒስቴር እውቅና ያገኙ ናቸው። አንድን ተቋም ለማረጋገጥ ለምሳሌ፦ *Is AAU accredited?* ብለው ይጠይቁ።",
        ],
        'fayda' => [
            'en' => "The Fayda National ID is Ethiopia's digital identity system. NACVS uses it to prevent duplicate and fraudulent credential submissions: each graduate record is linked to a unique Fayda ID.",
            'am' => "የፋይዳ ብሔራዊ መታወቂያ የኢትዮጵያ ዲጂታል መታወቂያ ሥርዓት ነው። NACVS የተባዙና የተጭበረበሩ ማስረጃዎችን ለመከላከል ይጠቀምበታል፤ እያንዳንዱ የተመራቂ መዝገብ ከልዩ የፋይዳ መታወቂያ ጋር ይያያዛል።",
        ],
        'rejected' => [
            'en' => "If your credential was rejected, the reason is shown in your graduate portal under **My Credential → Status**. Common reasons are missing information or data that doesn't match. Contact your university registrar to correct and resubmit.",
            'am' => "ማስረጃዎ ውድቅ ከተደረገ ምክንያቱ በተመራቂ ገጽዎ **My Credential → Status** ውስጥ ይታያል። የተለመዱ ምክንያቶች የጎደለ ወይም የማይመሳሰል መረጃ ናቸው። ለማስተካከልና እንደገና ለማስገባት የዩኒቨርሲቲዎን ሬጅስትራር ያነጋግሩ።",
        ],
        'who' => [
            'en' => "I'm the NACVS Assistant, the chatbot of Ethiopia's national academic credential verification system. I can verify certificates, answer questions about the system, and pass your question to staff when needed.",
            'am' => "እኔ የNACVS ረዳት ነኝ — የኢትዮጵያ ብሔራዊ የትምህርት ማስረጃ ማረጋገጫ ሥርዓት ቻትቦት። ሰርተፊኬቶችን አረጋግጣለሁ፣ ስለ ሥርዓቱ ጥያቄዎችን እመልሳለሁ፣ ሲያስፈልግም ጥያቄዎን ለሠራተኞች አስተላልፋለሁ።",
        ],
        'thanks' => [
            'en' => "You're welcome! If you have more questions about NACVS, just ask. 🎓",
            'am' => "ምንም አይደለም! ስለ NACVS ሌላ ጥያቄ ካለዎት ይጠይቁ። 🎓",
        ],
        'greeting' => [
            'en' => "👋 Hello! I'm the NACVS Assistant. I can verify credentials, answer questions about Ethiopia's academic credential system, or pass your question to the right person. What can I help you with?",
            'am' => "👋 ሰላም! እኔ የNACVS ረዳት ነኝ። ማስረጃዎችን አረጋግጣለሁ፣ ስለ ኢትዮጵያ የትምህርት ማስረጃ ሥርዓት ጥያቄዎችን እመልሳለሁ፣ ወይም ጥያቄዎን ለሚመለከተው ሰው አስተላልፋለሁ። ምን ልርዳዎት?",
        ],
    ];
}
