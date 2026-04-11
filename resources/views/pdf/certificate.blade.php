<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate — {{ $graduate->certificate_number }}</title>
    <style>
        @page { margin: 0; size: A4 landscape; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Serif', serif;
            background: #fff;
            width: 297mm;
            height: 210mm;
            position: relative;
            overflow: hidden;
        }

        /* Ethiopian flag stripe at top */
        .flag-stripe {
            display: flex;
            height: 8px;
            width: 100%;
        }
        .flag-stripe .g { background: #078930; flex: 1; }
        .flag-stripe .y { background: #FCDD09; flex: 1; }
        .flag-stripe .r { background: #DA121A; flex: 1; }

        .outer-border {
            margin: 6mm;
            border: 3px solid #0a3d62;
            height: calc(100% - 12mm);
            position: relative;
            padding: 8mm 12mm;
        }

        .inner-border {
            position: absolute;
            inset: 4px;
            border: 1px solid #c4a000;
        }

        /* HEADER */
        .cert-header {
            text-align: center;
            margin-bottom: 6mm;
            position: relative;
            z-index: 1;
        }

        .cert-header .ethiopia {
            font-size: 9pt;
            color: #666;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .cert-header h1 {
            font-size: 22pt;
            color: #0a3d62;
            font-weight: bold;
            margin: 2mm 0 1mm;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .cert-header .issued-by {
            font-size: 9pt;
            color: #555;
        }

        /* GOLD DIVIDER */
        .divider {
            border: none;
            height: 2px;
            background: linear-gradient(to right, transparent, #c4a000, transparent);
            margin: 3mm 10mm;
        }

        /* BODY */
        .cert-body {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .cert-body .preamble {
            font-size: 10pt;
            color: #444;
            margin-bottom: 3mm;
        }

        .cert-body .graduate-name {
            font-size: 26pt;
            color: #0a3d62;
            font-weight: bold;
            font-style: italic;
            border-bottom: 2px solid #c4a000;
            display: inline-block;
            padding: 0 20mm 2mm;
            margin: 2mm 0 3mm;
        }

        .cert-body .degree-text {
            font-size: 11pt;
            color: #333;
            margin-bottom: 2mm;
        }

        .cert-body .degree-highlight {
            font-size: 16pt;
            font-weight: bold;
            color: #0a3d62;
        }

        .cert-body .program {
            font-size: 11pt;
            color: #555;
            font-style: italic;
        }

        /* FOOTER */
        .cert-footer {
            position: absolute;
            bottom: 8mm;
            left: 12mm;
            right: 12mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            z-index: 1;
        }

        .cert-footer .sig-block { text-align: center; }
        .cert-footer .sig-line {
            border-top: 1px solid #333;
            width: 45mm;
            margin: 0 auto 2mm;
        }
        .cert-footer .sig-name { font-size: 8pt; font-weight: bold; color: #333; }
        .cert-footer .sig-title { font-size: 7pt; color: #777; }

        .cert-footer .cert-meta {
            text-align: center;
            font-size: 7pt;
            color: #555;
        }

        .cert-footer .cert-meta .cert-num {
            font-weight: bold;
            color: #0a3d62;
            font-size: 8pt;
        }

        .qr-block { text-align: center; }
        .qr-block img { width: 22mm; }
        .qr-block .qr-label { font-size: 6pt; color: #999; margin-top: 1mm; }

        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 80pt;
            color: rgba(10, 61, 98, 0.04);
            font-weight: bold;
            letter-spacing: 5px;
            white-space: nowrap;
            z-index: 0;
            pointer-events: none;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

<div class="flag-stripe">
    <div class="g"></div><div class="y"></div><div class="r"></div>
</div>

<div class="outer-border">
    <div class="inner-border"></div>
    <div class="watermark">NACVS ETHIOPIA</div>

    {{-- HEADER --}}
    <div class="cert-header">
        <div class="ethiopia">🇪🇹 Federal Democratic Republic of Ethiopia</div>
        <h1>Certificate of Achievement</h1>
        <div class="issued-by">Ministry of Education · National Academic Credentials Verification System (NACVS)</div>
    </div>

    <hr class="divider">

    {{-- BODY --}}
    <div class="cert-body">
        <div class="preamble">This is to certify that</div>
        <div class="graduate-name">{{ $graduate->full_name }}</div>
        <div class="degree-text" style="margin-top:3mm;">has successfully completed all requirements for the degree of</div>
        <div class="degree-highlight">{{ $graduate->degree_type }} in {{ $graduate->field_of_study }}</div>
        <div class="program">{{ $graduate->program_name }}</div>
        <div class="degree-text" style="margin-top:2mm;">
            at <strong>{{ $institution->name }}</strong>, Graduation Year <strong>{{ $graduate->graduation_year }}</strong>
            @if($graduate->cgpa) &nbsp;·&nbsp; CGPA: <strong>{{ $graduate->cgpa }} / 4.00</strong>@endif
        </div>
    </div>

    <hr class="divider">

    {{-- FOOTER --}}
    <div class="cert-footer">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-name">{{ $institution->name }}</div>
            <div class="sig-title">Registrar / Institution Seal</div>
        </div>

        <div class="cert-meta">
            <div class="cert-num">{{ $graduate->certificate_number }}</div>
            <div>Issued: {{ $issuedAt }}</div>
            <div>Verify at: nacvs.gov.et/verify</div>
            <div style="margin-top:1mm;">
                @if($qrSvg)
                <div class="qr-block">
                    {!! $qrSvg !!}
                    <div class="qr-label">Scan to verify</div>
                </div>
                @endif
            </div>
        </div>

        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-name">Minister of Education</div>
            <div class="sig-title">Federal Democratic Republic of Ethiopia</div>
        </div>
    </div>
</div>

</body>
</html>
