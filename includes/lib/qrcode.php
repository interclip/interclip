<?php

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

function renderClipQrCode(string $clipUrl): string
{
    $matrix = Encoder::encode($clipUrl, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
    // Keep four clear modules around the code so scanners can locate its edges.
    $margin = 4;
    $size = $matrix->getWidth() + 2 * $margin;
    $path = '';

    for ($y = 0; $y < $matrix->getHeight(); $y++) {
        for ($x = 0; $x < $matrix->getWidth(); $x++) {
            if ($matrix->get($x, $y) === 1) {
                $left = $x + $margin;
                $top = $y + $margin;
                $path .= "M{$left} {$top}h1v1h-1z";
            }
        }
    }

    // Only numeric matrix coordinates enter the markup; the URL isn't interpolated.
    return '<svg id="qrcode" xmlns="http://www.w3.org/2000/svg"'
        . ' viewBox="0 0 ' . $size . ' ' . $size . '" width="240" height="240"'
        . ' role="img" aria-labelledby="qrcode-title" shape-rendering="crispEdges">'
        . '<title id="qrcode-title">Scan to open this clip</title>'
        . '<rect class="qr-background" width="100%" height="100%" fill="#fff"/>'
        . '<path class="qr-modules" fill="#1169d0" d="' . $path . '"/>'
        . '</svg>';
}
