<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NACVS fraud alert</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #b91c1c;">Fraud alert: {{ $flag->type_label }}</h2>

    <p>
        <strong>Graduate:</strong> {{ $flag->graduate?->full_name ?? '—' }}<br>
        <strong>Institution:</strong> {{ $flag->graduate?->institution?->name ?? '—' }}<br>
        <strong>Certificate number:</strong> {{ $flag->graduate?->certificate_number ?? '—' }}
    </p>

    <p>{{ $flag->description }}</p>

    <p>
        <a href="{{ $reviewUrl }}" style="display:inline-block;background:#0a3d62;color:#fff;padding:12px 18px;text-decoration:none;border-radius:4px;">
            Review fraud flags
        </a>
    </p>

    <p>Regards,<br>National Academic Credentials Verification System</p>
</body>
</html>
