<?php

namespace App\Services;

use App\Models\Graduate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    public function __construct(private QrCodeService $qrCodeService) {}

    /**
     * Generate a PDF certificate for an approved graduate.
     * Returns the storage path.
     */
    public function generateCertificate(Graduate $graduate): string
    {
        $graduate->load('institution', 'moeApprovedBy');

        $qrSvg = $this->qrCodeService->getInlineSvg($graduate);

        $pdf = Pdf::loadView('pdf.certificate', [
            'graduate'    => $graduate,
            'institution' => $graduate->institution,
            'qrSvg'       => $qrSvg,
            'issuedAt'    => now()->format('d F Y'),
        ])
        ->setPaper('a4', 'landscape')
        ->setOption('dpi', 150)
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isRemoteEnabled', true);

        $dir      = 'credentials';
        $filename = $graduate->certificate_number . '.pdf';
        $path     = "{$dir}/{$filename}";

        Storage::disk('local')->makeDirectory($dir);
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }
}
