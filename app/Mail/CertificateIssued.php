<?php

namespace App\Mail;

use App\Models\Graduate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

class CertificateIssued extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public Graduate $graduate)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your NACVS Academic Credential Certificate',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.certificate-issued',
            with: [
                'downloadUrl' => URL::temporarySignedRoute(
                    'public.certificate.download',
                    now()->addDays((int) config('nacvs.certificate_download_expiry_days', 7)),
                    ['graduate' => $this->graduate->id],
                ),
                'verificationUrl' => route('public.verify.show', $this->graduate->certificate_number),
            ],
        );
    }

    public function attachments(): array
    {
        return [
            // The local disk lives in storage/app/private, so resolve the file through the disk
            Attachment::fromStorageDisk('local', $this->graduate->pdf_path)
                ->as($this->graduate->certificate_number . '_certificate.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
