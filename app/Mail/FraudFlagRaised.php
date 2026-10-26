<?php

namespace App\Mail;

use App\Models\FraudFlag;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FraudFlagRaised extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public FraudFlag $flag)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'NACVS fraud alert: ' . $this->flag->type_label,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.fraud-flag-raised',
            with: ['reviewUrl' => route('ministry.fraud')],
        );
    }
}
