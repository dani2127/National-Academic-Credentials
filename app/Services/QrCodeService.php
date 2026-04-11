<?php

namespace App\Services;

use App\Models\Graduate;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;

class QrCodeService
{
    /**
     * Generate a QR code for a graduate's verified credential.
     * The QR encodes the public verification URL.
     * Returns the storage path.
     */
    public function generate(Graduate $graduate): string
    {
        $url      = route('public.verify.show', $graduate->certificate_number);
        $filename = $graduate->certificate_number . '.svg';
        $dir      = 'qrcodes';
        $path     = "{$dir}/{$filename}";

        // Ensure directory exists
        Storage::disk('local')->makeDirectory($dir);

        // Generate and save QR code
        $qrContent = QrCode::format('svg')
            ->size(300)
            ->margin(2)
            ->errorCorrection('H')
            ->color(10, 94, 171)    // Ethiopian blue
            ->backgroundColor(255, 255, 255)
            ->generate($url);

        Storage::disk('local')->put($path, $qrContent);

        return $path;
    }

    /**
     * Get QR code as base64 for embedding in views/PDFs.
     */
    public function getBase64(Graduate $graduate): ?string
    {
        if (!$graduate->qr_code_path) return null;

        $content = Storage::disk('local')->get($graduate->qr_code_path);
        if (!$content) return null;

        return 'data:image/svg+xml;base64,' . base64_encode($content);
    }

    /**
     * Get QR code as inline SVG.
     */
    public function getInlineSvg(Graduate $graduate): ?string
    {
        if (!$graduate->qr_code_path) return null;
        return Storage::disk('local')->get($graduate->qr_code_path);
    }
}
