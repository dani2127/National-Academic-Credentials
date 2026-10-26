<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your NACVS Certificate</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #0a3d62;">Your academic credential has been approved</h2>

    <p>Dear {{ $graduate->full_name }},</p>

    <p>
        The Ministry of Education has approved your academic credential in the
        National Academic Credentials Verification System.
    </p>

    <p>
        <strong>Certificate number:</strong> {{ $graduate->certificate_number }}<br>
        <strong>Institution:</strong> {{ $graduate->institution?->name }}<br>
        <strong>Degree:</strong> {{ $graduate->degree_type }} in {{ $graduate->program_name }}
    </p>

    <p>
        <a href="{{ $downloadUrl }}" style="display:inline-block;background:#0a3d62;color:#fff;padding:12px 18px;text-decoration:none;border-radius:4px;">
            Download Certificate PDF
        </a>
    </p>

    <p>The download link expires in {{ config('nacvs.certificate_download_expiry_days', 7) }} days.</p>

    <p>
        Anyone can verify this credential at:<br>
        <a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a>
    </p>

    <p>The PDF certificate is also attached to this email.</p>

    <p>Regards,<br>National Academic Credentials Verification System</p>
</body>
</html>
