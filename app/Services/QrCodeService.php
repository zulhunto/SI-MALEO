<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * Generate QR Code SVG dengan logo di bagian tengah.
     * Default menggunakan logo SMK ('smk') sesuai permintaan pengguna.
     *
     * @param string $url URL atau teks yang akan di-encode ke QR Code
     * @param int $size Ukuran dasar SVG (default 120 agar modul tajam saat di-scale)
     * @param string $logoType 'smk' | 'maleo'
     * @return string Konten XML SVG lengkap
     */
    public static function generateWithLogo(string $url, int $size = 120, string $logoType = 'smk'): string
    {
        // Tentukan path logo
        if ($logoType === 'maleo') {
            $logoPath = public_path('logo aplikasi/maleo_logo_icon.png');
        } else {
            // Default: Logo SMK Negeri 1 Gorontalo
            $logoPath = public_path('kop-surat/images/logo-smk.png');
        }

        // Generate QR code dengan Error Correction H (High ~30% toleransi area tertutup)
        $svg = (string) QrCode::size($size)
            ->errorCorrection('H')
            ->margin(0)
            ->generate($url);

        // Jika file logo tidak ditemukan, kembalikan SVG standar
        if (!file_exists($logoPath)) {
            return $svg;
        }

        // Pastikan namespace xlink tersedia untuk kompatibilitas peramban & DomPDF
        if (!str_contains($svg, 'xmlns:xlink=')) {
            $svg = str_replace('<svg ', '<svg xmlns:xlink="http://www.w3.org/1999/xlink" ', $svg);
        }

        $mime = pathinfo($logoPath, PATHINFO_EXTENSION) === 'svg' ? 'image/svg+xml' : 'image/png';
        $base64 = base64_encode(file_get_contents($logoPath));
        $dataUri = "data:{$mime};base64,{$base64}";

        // Baca dimensi viewBox jika ada
        $w = (float) $size;
        $h = (float) $size;
        if (preg_match('/viewBox="0 0 (\d+(?:\.\d+)?) (\d+(?:\.\d+)?)"/', $svg, $m)) {
            $w = (float) $m[1];
            $h = (float) $m[2];
        }

        // Ukuran box logo di tengah: ~32% dari lebar QR code (optimal untuk Error Correction Level H)
        $boxSize = round($w * 0.32, 1);
        $imgSize = round($boxSize * 0.90, 1);
        $rectX   = round(($w - $boxSize) / 2, 1);
        $rectY   = round(($h - $boxSize) / 2, 1);
        $imgX    = round(($w - $imgSize) / 2, 1);
        $imgY    = round(($h - $imgSize) / 2, 1);
        $radius  = round($boxSize * 0.16, 1);

        $logoSvg = sprintf(
            '<g id="qr-center-logo">' .
            '<rect x="%s" y="%s" width="%s" height="%s" rx="%s" fill="#ffffff" stroke="#ffffff" stroke-width="0.5"/>' .
            '<image href="%s" xlink:href="%s" x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="xMidYMid meet"/>' .
            '</g>',
            $rectX, $rectY, $boxSize, $boxSize, $radius,
            $dataUri, $dataUri, $imgX, $imgY, $imgSize, $imgSize
        );

        return str_replace('</svg>', $logoSvg . '</svg>', $svg);
    }

    /**
     * Generate QR Code Tanda Tangan Digital Waka Sarpras (Sendy Trias Nugraha, S.Kom)
     * dengan Logo SMK di tengahnya.
     *
     * @param string $jenis Kategori / Jenis Dokumen (e.g. 'bast-distribusi', 'bast-bhp', 'inventaris-aset', dll.)
     * @param string|null $kode Kode dokumen / ID transaksi jika ada
     * @return string Konten XML SVG QR Code lengkap
     */
    public static function generateWakaQr(string $jenis, ?string $kode = null): string
    {
        $cleanJenis = trim($jenis, '/');
        $url = $kode 
            ? url("/verifikasi-waka/{$cleanJenis}/" . urlencode($kode))
            : url("/verifikasi-waka/{$cleanJenis}");

        return self::generateWithLogo($url, 120, 'smk');
    }

    /**
     * Generate Data URI (base64) SVG QR Code Waka Sarpras.
     * Sangat kompatibel untuk DomPDF dan browser printing.
     *
     * @param string $jenis
     * @param string|null $kode
     * @return string data:image/svg+xml;base64,...
     */
    public static function generateWakaQrDataUri(string $jenis, ?string $kode = null): string
    {
        $svg = self::generateWakaQr($jenis, $kode);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Generate elemen <img> HTML siap pakai untuk QR Code TTD Waka di PDF & Print Preview.
     *
     * @param string $jenis
     * @param string|null $kode
     * @param int $displaySize Ukuran pixel tampilan (default 46px sesuai standar BAST)
     * @return string HTML tag <img>
     */
    public static function generateWakaQrHtml(string $jenis, ?string $kode = null, int $displaySize = 46): string
    {
        $dataUri = self::generateWakaQrDataUri($jenis, $kode);
        return '<img src="' . $dataUri . '" width="' . $displaySize . '" height="' . $displaySize . '" style="width: ' . $displaySize . 'px; height: ' . $displaySize . 'px; display: inline-block; vertical-align: middle;" alt="QR Tanda Tangan Digital Waka Sarpras" />';
    }

    /**
     * Helper Data URI untuk URL bebas (misalnya untuk Pihak Kedua BAST).
     */
    public static function generateDataUri(string $url, int $size = 120, string $logoType = 'smk'): string
    {
        $svg = self::generateWithLogo($url, $size, $logoType);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}

