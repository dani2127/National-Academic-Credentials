<?php

namespace App\Services;

use App\Models\Graduate;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;

class QrCodeService
{
    /**
     * The QR code for a verified credential, as SVG markup. It encodes the public
     * verification URL. Built fresh each time instead of read from storage: hosts such
     * as Render's free plan wipe the disk on every restart, and a stored file would keep
     * whatever site address it was first generated under.
     */
    public function svg(Graduate $graduate): ?string
    {
        if (!$graduate->isVerified() || !$graduate->certificate_number) {
            return null;
        }

        return QrCode::format('svg')
            ->size(300)
            ->margin(2)
            ->errorCorrection('H')
            ->color(10, 94, 171)    // Ethiopian blue
            ->backgroundColor(255, 255, 255)
            ->generate(route('public.verify.show', $graduate->certificate_number))
            ->toHtml();
    }

    /**
     * Save the QR code at approval time (kept as a downloadable copy).
     * Returns the storage path.
     */
    public function generate(Graduate $graduate): string
    {
        $path = 'qrcodes/' . $graduate->certificate_number . '.svg';

        Storage::disk('local')->makeDirectory('qrcodes');
        Storage::disk('local')->put($path, (string) $this->svg($graduate));

        return $path;
    }

    /**
     * QR code as a data URI, for <img> tags in views and PDFs (dompdf can't draw inline <svg>).
     */
    public function getBase64(Graduate $graduate): ?string
    {
        $svg = $this->svg($graduate);

        return $svg ? 'data:image/svg+xml;base64,' . base64_encode($svg) : null;
    }

    /**
     * QR code as inline SVG markup.
     */
    public function getInlineSvg(Graduate $graduate): ?string
    {
        return $this->svg($graduate);
    }
}
