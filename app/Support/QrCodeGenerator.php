<?php

namespace App\Support;

use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

class QrCodeGenerator
{
    /**
     * Genera un código QR local (sin servicios externos) y lo devuelve como
     * data URI SVG, formato que DomPDF puede incrustar en los PDF.
     *
     * Se usa SVG porque el backend PNG de BaconQrCode requiere la extensión
     * imagick, que no está disponible en este entorno.
     */
    public static function dataUri(string $texto, int $tamano = 300): ?string
    {
        try {
            $svg = QrCode::format('svg')
                ->size($tamano)
                ->margin(1)
                ->generate($texto);

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (Throwable $e) {
            return null;
        }
    }
}
