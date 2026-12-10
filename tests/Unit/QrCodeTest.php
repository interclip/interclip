<?php

require_once __DIR__ . '/../../includes/lib/qrcode.php';

it('renders a standalone accessible SVG with a four-module quiet zone', function () {
    $document = new DOMDocument();
    expect($document->loadXML(renderClipQrCode('https://interclip.app/Ab123')))->toBeTrue();
    $svg = $document->documentElement;
    expect($svg->localName)->toBe('svg')
        ->and($svg->getAttribute('role'))->toBe('img')
        ->and($svg->getAttribute('aria-labelledby'))->toBe('qrcode-title')
        ->and($document->getElementsByTagName('title')->item(0)->textContent)->toBe('Scan to open this clip');

    expect($document->getElementsByTagName('rect')->length)->toBe(0)
        ->and($document->getElementsByTagName('path')->item(0)->getAttribute('fill'))->toBe('currentColor');

    $viewBox = array_map('intval', explode(' ', $svg->getAttribute('viewBox')));
    expect($viewBox[2])->toBe($viewBox[3])->toBeGreaterThan(8);
    $patternWidth = (int) $svg->getAttribute('width') * ($viewBox[2] - 8) / $viewBox[2];
    expect(abs($patternWidth - 240))->toBeLessThan(1);
    $path = $document->getElementsByTagName('path')->item(0)->getAttribute('d');
    preg_match_all('/M(\d+) (\d+)h1v1h-1z/', $path, $modules, PREG_SET_ORDER);
    expect($modules)->not->toBeEmpty();
    $x = array_map('intval', array_column($modules, 1));
    $y = array_map('intval', array_column($modules, 2));
    expect(min($x))->toBeGreaterThanOrEqual(4)
        ->and(min($y))->toBeGreaterThanOrEqual(4)
        ->and(max($x))->toBeLessThan($viewBox[2] - 4)
        ->and(max($y))->toBeLessThan($viewBox[3] - 4);
});

it('encodes content without inserting it into SVG markup', function () {
    $svg = renderClipQrCode('https://example.com/"><script>alert(1)</script>');
    expect($svg)->not->toContain('<script', 'example.com', 'alert(1)');
    $document = new DOMDocument();
    expect($document->loadXML($svg))->toBeTrue();
});
