<?php

require_once dirname(__DIR__, 2) . '/includes/lib/upload.php';

const TEXT_CLIP_KEY = 'fn0123456789abcdef0123456789abcdef/clip.txt';

it('finds the storage key only for clips made with the text form', function (string $url, ?string $expected) {
    expect(textClipObjectKey($url))->toBe($expected);
})->with([
    'text clip' => ['https://files.interclip.app/' . TEXT_CLIP_KEY, TEXT_CLIP_KEY],
    'other file' => ['https://files.interclip.app/fn0123456789abcdef0123456789abcdef/notes.txt', null],
    'other host' => ['https://example.com/' . TEXT_CLIP_KEY, null],
    'plain http' => ['http://files.interclip.app/' . TEXT_CLIP_KEY, null],
    'no random prefix' => ['https://files.interclip.app/secret/clip.txt', null],
    'extra path' => ['https://files.interclip.app/x/' . TEXT_CLIP_KEY, null],
    'query string' => ['https://files.interclip.app/' . TEXT_CLIP_KEY . '?a=1', null],
    'trailing newline' => ['https://files.interclip.app/' . TEXT_CLIP_KEY . "\n", null],
    'encoded traversal' => ['https://files.interclip.app/fn0123456789abcdef0123456789abcdef%2F..%2Fclip.txt', null],
]);

it('finds text clips under the local bucket in development', function () {
    $env = $_ENV;
    $_ENV = ['ENVIRONMENT' => 'development', 'FILES_UPLOAD_HOST' => '127.0.0.1:8333', 'FILES_BUCKET' => 'interclip'];
    try {
        expect(textClipObjectKey('http://127.0.0.1:8333/interclip/' . TEXT_CLIP_KEY))->toBe(TEXT_CLIP_KEY)
            ->and(textClipObjectKey('https://files.interclip.app/' . TEXT_CLIP_KEY))->toBeNull();
    } finally {
        $_ENV = $env;
    }
});
