<?php

namespace App\Mail;

use App\Models\Graduate;
use App\Services\PdfService;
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
            // Built fresh rather than read from disk: the stored copy may be gone after a redeploy
            Attachment::fromData(fn () => app(PdfService::class)->render($this->graduate))
                ->as($this->graduate->certificate_number . '_certificate.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
