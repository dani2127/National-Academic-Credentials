<?php

namespace App\Services;

use App\Models\Graduate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    public function __construct(private QrCodeService $qrCodeService) {}

    /**
     * The certificate PDF for a verified graduate, as bytes. Downloads and e-mail
     * attachments use this directly, so they work even when the stored copy is gone
     * (Render's free plan wipes the disk on every restart).
     */
    public function render(Graduate $graduate): string
    {
        $graduate->loadMissing('institution', 'moeApprovedBy');

        return Pdf::loadView('pdf.certificate', [
            'graduate'    => $graduate,
            'institution' => $graduate->institution,
            'qrDataUri'   => $this->qrCodeService->getBase64($graduate),
            'verifyUrl'   => route('public.verify.show', $graduate->certificate_number),
            'issuedAt'    => ($graduate->moe_approved_at ?? now())->format('d F Y'),
        ])
        ->setPaper('a4', 'landscape')
        ->setOption('dpi', 150)
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isRemoteEnabled', false)   // everything it needs is inline
        ->output();
    }

    /**
     * Save the certificate PDF at approval time. Returns the storage path.
     */
    public function generateCertificate(Graduate $graduate): string
    {
        $path = 'credentials/' . $graduate->certificate_number . '.pdf';

        Storage::disk('local')->makeDirectory('credentials');
        Storage::disk('local')->put($path, $this->render($graduate));

        return $path;
    }
}
