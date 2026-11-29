<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your NACVS staff account</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #0a3d62;">Your NACVS staff account</h2>

    <p>Dear {{ $staff->name }},</p>

    <p>
        {{ $institution->name }} has created a NACVS account for you as
        <strong>{{ $roleLabel }}</strong>. Use the button below to choose your password.
        Nobody else knows it, so do not share it.
    </p>

    <p>
        <a href="{{ $link }}" style="display:inline-block;background:#0a3d62;color:#fff;padding:12px 18px;text-decoration:none;border-radius:4px;">
            Set my password
        </a>
    </p>

    <p style="color:#6b7280;font-size:14px;">
        This link works for {{ $days }} days and only once. If it has expired, ask your university's HEI Admin to send a new invitation.
        If you do not work at {{ $institution->name }}, ignore this email.
    </p>

    <p>Regards,<br>National Academic Credentials Verification System</p>
</body>
</html>
