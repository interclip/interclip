<?php

it('describes a link by its host and a shortened address', function (string $url, array $expected) {
    expect(describeClipUrl($url))->toBe($expected);
})->with([
    'https with path' => [
        'https://github.com/interclip/interclip',
        ['kind' => 'link', 'host' => 'github.com', 'label' => 'github.com/interclip/interclip'],
    ],
    'http with trailing slash' => [
        'http://example.com/',
        ['kind' => 'link', 'host' => 'example.com', 'label' => 'example.com'],
    ],
    'query string is kept' => [
        'https://youtu.be/dQw4w9WgXcQ?t=42',
        ['kind' => 'link', 'host' => 'youtu.be', 'label' => 'youtu.be/dQw4w9WgXcQ?t=42'],
    ],
    'other schemes stay as they are' => [
        'mailto:hello@example.com',
        ['kind' => 'link', 'host' => '', 'label' => 'mailto:hello@example.com'],
    ],
]);

it('shows the decoded file name for uploaded files', function () {
    expect(describeClipUrl('https://files.interclip.app/a1b2c3/holiday%20photos.zip'))->toBe([
        'kind' => 'file',
        'host' => 'files.interclip.app',
        'label' => 'holiday photos.zip',
    ]);
});

it('falls back to the link when a files URL has no file name', function () {
    expect(describeClipUrl('https://files.interclip.app/'))->toBe([
        'kind' => 'link',
        'host' => 'files.interclip.app',
        'label' => 'files.interclip.app',
    ]);
});

it('shows the file name for files in the local bucket in development', function () {
    $env = $_ENV;
    $_ENV = ['ENVIRONMENT' => 'development', 'FILES_UPLOAD_HOST' => '127.0.0.1:8333', 'FILES_BUCKET' => 'interclip'];
    try {
        expect(describeClipUrl('http://127.0.0.1:8333/interclip/a1b2c3/notes.txt'))->toBe([
            'kind' => 'file',
            'host' => '127.0.0.1',
            'label' => 'notes.txt',
        ]);
    } finally {
        $_ENV = $env;
    }
});
