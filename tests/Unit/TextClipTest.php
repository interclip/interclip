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

/**
 * Upload storage whose S3 client answers every request with $body.
 * Guzzle builds stream bodies through static helpers.
 *
 * @SuppressWarnings(PHPMD.StaticAccess)
 */
function textStorage(string $body, ?Aws\CommandInterface &$sent = null): UploadStorage
{
    $handler = new Aws\MockHandler([
        function (Aws\CommandInterface $command) use ($body, &$sent) {
            $sent = $command;
            return new Aws\Result(['Body' => GuzzleHttp\Psr7\Utils::streamFor($body)]);
        },
    ]);
    $client = new Aws\S3\S3Client([
        'version' => '2006-03-01', 'region' => 'eu-central-1',
        'endpoint' => 'https://storage.example.com', 'use_path_style_endpoint' => true,
        'credentials' => ['key' => 'test-key', 'secret' => 'test-secret'],
        'handler' => $handler,
    ]);
    return new UploadStorage($client, 'test-bucket');
}

it('reads a text clip with a byte range, a short timeout and no retries', function () {
    $preview = textStorage("Eggs\nmilk", $sent)->readTextPreview(TEXT_CLIP_KEY);

    expect($preview)->toBe(['text' => "Eggs\nmilk", 'truncated' => false])
        ->and($sent->getName())->toBe('GetObject')
        ->and($sent['Bucket'])->toBe('test-bucket')
        ->and($sent['Key'])->toBe(TEXT_CLIP_KEY)
        ->and($sent['Range'])->toBe('bytes=0-' . TEXT_CLIP_PREVIEW_BYTES)
        ->and($sent['@http']['timeout'])->toBeLessThanOrEqual(3)
        ->and($sent['@retries'])->toBe(0);
});

it('marks long text as truncated without splitting a character', function () {
    expect(textStorage('Eggs!')->readTextPreview(TEXT_CLIP_KEY, 4))->toBe(['text' => 'Eggs', 'truncated' => true])
        ->and(textStorage('ač!')->readTextPreview(TEXT_CLIP_KEY, 2))->toBe(['text' => 'a', 'truncated' => true]);
});

it('refuses to read anything but a text clip key', function () {
    expect(fn () => textStorage('x')->readTextPreview('fnrandom/../secret'))->toThrow(InvalidArgumentException::class);
});
