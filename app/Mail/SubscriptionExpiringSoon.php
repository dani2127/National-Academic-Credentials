<?php

namespace App\Mail;

use App\Models\EmployerSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SubscriptionExpiringSoon extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public EmployerSubscription $subscription)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your NACVS subscription expires soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-expiring-soon',
            with: [
                'renewUrl' => route('employer.subscriptions.renew'),
            ],
        );
    }
}
