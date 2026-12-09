<?php

namespace App\Services;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public function svgDataUri(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'scale' => $scale,
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public function svgMarkup(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'scale' => $scale,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($payload);
    }
}
