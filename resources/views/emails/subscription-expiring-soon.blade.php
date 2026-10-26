<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your NACVS subscription expires soon</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h2 style="color: #0a3d62;">Your subscription expires soon</h2>

    <p>Dear {{ $subscription->user->name }},</p>

    <p>
        Your <strong>{{ $subscription->plan->name ?? ucfirst($subscription->plan_type) }}</strong> plan
        expires on <strong>{{ $subscription->expires_at->format('M d, Y') }}</strong>
        ({{ $subscription->days_until_expiry }} {{ $subscription->days_until_expiry === 1 ? 'day' : 'days' }} from now).
    </p>

    <p>
        After it expires you will not be able to verify credentials until you renew.
    </p>

    <p>
        <a href="{{ $renewUrl }}" style="display:inline-block;background:#0a3d62;color:#fff;padding:12px 18px;text-decoration:none;border-radius:4px;">
            Renew Subscription
        </a>
    </p>

    <p>Regards,<br>National Academic Credentials Verification System</p>
</body>
</html>
