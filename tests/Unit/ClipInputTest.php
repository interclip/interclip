<?php

it('adds https:// to links typed without a scheme', function (string $input, string $expected) {
    expect(withDefaultScheme($input))->toBe($expected);
})->with([
    'domain and path' => ['youtu.be/dQw4w9WgXcQ', 'https://youtu.be/dQw4w9WgXcQ'],
    'subdomain' => ['docs.github.com', 'https://docs.github.com'],
    'port' => ['example.com:8080/a', 'https://example.com:8080/a'],
    'localhost' => ['localhost:3000', 'https://localhost:3000'],
    'ip address' => ['192.168.1.10/admin', 'https://192.168.1.10/admin'],
    'query right after host' => ['example.com?q=1', 'https://example.com?q=1'],
    'surrounding spaces' => ['  example.com  ', 'https://example.com'],
]);

it('leaves input with a scheme or without a host as it is', function (string $input) {
    expect(withDefaultScheme($input))->toBe(trim($input));
})->with([
    'https' => ['https://example.com'],
    'http' => ['http://example.com'],
    'mailto' => ['mailto:hello@example.com'],
    'custom scheme' => ['custom:opaque-value'],
    'single word' => ['hello'],
    'sentence' => ['buy milk.today please'],
    'empty' => [''],
]);
