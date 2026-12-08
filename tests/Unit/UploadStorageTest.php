<?php

require_once dirname(__DIR__, 2) . '/includes/lib/upload.php';

function uploadTestClient(?Aws\MockHandler $handler = null): Aws\S3\S3Client
{
    return new Aws\S3\S3Client([
        'version' => '2006-03-01', 'region' => 'eu-central-1',
        'endpoint' => 'https://storage.example.com', 'use_path_style_endpoint' => true,
        'credentials' => ['key' => 'test-key', 'secret' => 'test-secret'],
        'handler' => $handler ?? new Aws\MockHandler(),
        'request_checksum_calculation' => 'when_required',
    ]);
}

it('pins anonymous POST policies to an exact key, type and declared size', function () {
    $storage = new UploadStorage(uploadTestClient(), 'test-bucket');
    $post = $storage->presignSmallFile('file.txt', 'text/plain', 123);
    $policy = json_decode(base64_decode($post['fields']['Policy']), true);
    expect($post['url'])->toBe('https://storage.example.com/test-bucket')
        ->and($policy['conditions'])->toContain(['content-length-range', 123, 123])
        ->and($policy['conditions'])->toContain(['eq', '$key', $post['fields']['key']])
        ->and($policy['conditions'])->toContain(['eq', '$Content-Type', 'text/plain']);
});

it('rejects path-bearing filenames and incomplete storage configuration', function () {
    foreach (['../file', 'dir/file', 'dir\\file', '..', "bad\nname"] as $name) {
        expect(validUploadMetadata($name, 'text/plain'))->toBeFalse();
    }
    expect(fn () => uploadStorageConfig([]))->toThrow(RuntimeException::class);
});

it('signs the unescaped POST policy accepted by Wasabi', function () {
    $post = (new UploadStorage(uploadTestClient(), 'test-bucket'))->presignSmallFile('příloha.txt', 'text/plain', 123);
    $fields = $post['fields'];
    $json = base64_decode($fields['Policy']);
    expect($json)->toContain($fields['key'])->toContain('text/plain')->not->toContain('\\/')->not->toContain('\\u');
    $scope = explode('/', $fields['X-Amz-Credential']);
    $key = 'AWS4test-secret';
    foreach (array_slice($scope, 1) as $part) {
        $key = hash_hmac('sha256', $part, $key, true);
    }
    expect($fields['X-Amz-Signature'])->toBe(hash_hmac('sha256', $fields['Policy'], $key));
});

it('preserves the inclusive 1 GiB limit and rejects invalid sizes', function () {
    expect(validUploadSize(ANONYMOUS_UPLOAD_LIMIT))->toBeTrue()
        ->and(validUploadSize(ANONYMOUS_UPLOAD_LIMIT + 1))->toBeFalse();
    foreach ([0, -1, 1.5, '100', null, false] as $size) {
        expect(validUploadSize($size))->toBeFalse();
    }
});
