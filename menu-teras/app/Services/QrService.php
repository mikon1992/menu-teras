<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Menghasilkan SVG QR Code di server tanpa paket eksternal.
 *
 * Kontrak: svg(string $teks): string.
 */
final class QrService
{
    private const QUIET_ZONE = 4;

    public function svg(string $teks): string
    {
        $teks = trim($teks);

        if ($teks === '') {
            throw new InvalidArgumentException('Teks QR tidak boleh kosong.');
        }

        [$modules, $size] = QrCodeEncoder::generate($teks, 'Q');
        $quiet = self::QUIET_ZONE;
        $dimension = $size + ($quiet * 2);

        $dimensi = '';
        for ($row = 0; $row < $size; $row++) {
            for ($column = 0; $column < $size; $column++) {
                if (! $modules[$row][$column]) {
                    continue;
                }

                $x = $column + $quiet;
                $y = $row + $quiet;
                $dimensi .= "M{$x} {$y}h1v1h-1Z";
            }
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$dimension} {$dimension}\" "
            . "width=\"{$dimension}\" height=\"{$dimension}\" role=\"img\" "
            . 'aria-label="Kode QR" shape-rendering="crispEdges">'
            . "<rect width=\"{$dimension}\" height=\"{$dimension}\" fill=\"#ffffff\"/>"
            . "<path fill=\"#000000\" d=\"{$dimensi}\"/>"
            . '</svg>';
    }
}
