<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate — {{ $graduate->certificate_number }}</title>
    {{-- dompdf has no flexbox, calc(), gradients or emoji fonts: the layout uses fixed
         millimetre boxes, absolute positions and a table, so it always fits one A4 page. --}}
    <style>
        @page { margin: 0; size: A4 landscape; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'DejaVu Serif', serif; color: #333; }

        /* Ethiopian flag stripe along the top edge */
        .flag { position: absolute; top: 0; left: 0; width: 297mm; height: 3mm; border-collapse: collapse; }
        .flag td { padding: 0; height: 3mm; }

        .frame { position: absolute; top: 8mm; left: 8mm; width: 281mm; height: 194mm; border: 1mm solid #0a3d62; }
        .frame-inner { position: absolute; top: 1.5mm; left: 1.5mm; right: 1.5mm; bottom: 1.5mm; border: 0.3mm solid #c4a000; }

        .watermark {
            position: absolute; top: 85mm; left: 40mm; width: 220mm; text-align: center;
            font-size: 64pt; font-weight: bold; letter-spacing: 4px; color: #f1f4f7;
            transform: rotate(-24deg);
        }

        .content { position: absolute; top: 20mm; left: 20mm; width: 257mm; text-align: center; }
        .country { font-size: 9pt; letter-spacing: 2px; color: #666; text-transform: uppercase; }
        h1 { font-size: 24pt; color: #0a3d62; letter-spacing: 3px; text-transform: uppercase; margin: 3mm 0 1mm; }
        .issued-by { font-size: 9pt; color: #555; }
        .divider { width: 170mm; margin: 5mm auto; border-top: 0.4mm solid #c4a000; height: 0; }

        .preamble { font-size: 11pt; color: #444; }
        .name { font-size: 26pt; font-weight: bold; font-style: italic; color: #0a3d62; margin: 4mm 0 1mm; }
        .name-line { width: 150mm; margin: 0 auto 4mm; border-top: 0.5mm solid #c4a000; height: 0; }
        .degree-text { font-size: 11pt; color: #333; margin-bottom: 2mm; }
        .degree { font-size: 17pt; font-weight: bold; color: #0a3d62; }
        .program { font-size: 11pt; font-style: italic; color: #555; margin-top: 1mm; }

        .footer { position: absolute; top: 148mm; left: 20mm; width: 257mm; border-collapse: collapse; }
        .footer td { vertical-align: bottom; text-align: center; padding: 0; }
        .sig-line { width: 60mm; margin: 0 auto 2mm; border-top: 0.3mm solid #333; height: 0; }
        .sig-name { font-size: 9pt; font-weight: bold; }
        .sig-title { font-size: 7.5pt; color: #777; }
        .cert-num { font-size: 10pt; font-weight: bold; color: #0a3d62; font-family: 'DejaVu Sans Mono', monospace; }
        .meta { font-size: 7.5pt; color: #555; }
        .qr { width: 28mm; height: 28mm; margin: 1mm auto 0; }
        .qr-label { font-size: 6.5pt; color: #888; }
    </style>
</head>
<body>

<table class="flag"><tr>
    <td style="background:#078930;"></td><td style="background:#FCDD09;"></td><td style="background:#DA121A;"></td>
</tr></table>

<div class="frame"><div class="frame-inner"></div></div>
<div class="watermark">NACVS ETHIOPIA</div>

<div class="content">
    <div class="country">Federal Democratic Republic of Ethiopia</div>
    <h1>Certificate of Achievement</h1>
    <div class="issued-by">Ministry of Education · National Academic Credentials Verification System (NACVS)</div>

    <div class="divider"></div>

    <div class="preamble">This is to certify that</div>
    <div class="name">{{ $graduate->full_name }}</div>
    <div class="name-line"></div>
    <div class="degree-text">has successfully completed all requirements for the degree of</div>
    <div class="degree">{{ $graduate->degree_type }} in {{ $graduate->field_of_study }}</div>
    @if($graduate->program_name)<div class="program">{{ $graduate->program_name }}</div>@endif
    <div class="degree-text" style="margin-top:3mm;">
        at <strong>{{ $institution->name }}</strong>, Graduation Year <strong>{{ $graduate->graduation_year }}</strong>
        @if($graduate->cgpa) &nbsp;·&nbsp; CGPA: <strong>{{ $graduate->cgpa }} / 4.00</strong>@endif
    </div>
</div>

<table class="footer"><tr>
    <td style="width:36%;">
        <div class="sig-line"></div>
        <div class="sig-name">{{ $institution->name }}</div>
        <div class="sig-title">Registrar / Institution Seal</div>
    </td>
    <td style="width:28%;">
        @if($qrDataUri)
            <img class="qr" src="{{ $qrDataUri }}" alt="QR code">
            <div class="qr-label">Scan to verify</div>
        @endif
        <div class="cert-num">{{ $graduate->certificate_number }}</div>
        <div class="meta">Issued: {{ $issuedAt }}</div>
        <div class="meta">Verify at: {{ preg_replace('#^https?://#', '', $verifyUrl) }}</div>
    </td>
    <td style="width:36%;">
        <div class="sig-line"></div>
        <div class="sig-name">Minister of Education</div>
        <div class="sig-title">Federal Democratic Republic of Ethiopia</div>
    </td>
</tr></table>

</body>
</html>
