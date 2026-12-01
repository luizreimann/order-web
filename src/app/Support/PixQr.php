<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;

/**
 * PNG do copia-e-cola do Pix, em base64 cru.
 *
 * Único lugar que faz essa conversão. O modal já espera o base64 sem o prefixo
 * `data:` (`safeQrBase64`). Vazio ou só espaços devolve null. O texto entra no
 * QR: não baixa URL e não chama a rede.
 */
final class PixQr
{
    public static function base64(string $emv): ?string
    {
        if (trim($emv) === '') {
            return null;
        }

        $png = (new QRCode([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
        ]))->render($emv);

        if (! is_string($png) || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        return base64_encode($png);
    }
}
