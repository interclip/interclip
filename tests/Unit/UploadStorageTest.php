<?php

require_once dirname(__DIR__, 2) . '/includes/lib/upload.php';

function uploadTestClient(?Aws\MockHandler $handler = null): Aws\S3\S3Client
{
    return new Aws\S3\S3Client([
        'version' => '2006-03-01', 'region' => 'eu-central-1',
        'endpoint' => 'https://storage.example.com', 'use_path_style_endpoint' => true,
        'credentials' => ['key' => 'test-key', 'secret' => 'test-secret'],
        'signature_provider' => static fn ($version, $service, $region) => new UploadSignatureV4($service, $region),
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

it('requires a signed-in account but no administrator role to start multipart uploads', function () {
    $handler = new Aws\MockHandler([new Aws\Result(['UploadId' => 'test-upload'])]);
    $storage = new UploadStorage(uploadTestClient($handler), 'test-bucket');
    expect(fn () => $storage->startMultipart('file.bin', '', ACCOUNT_UPLOAD_LIMIT, false, 100))->toThrow(InvalidArgumentException::class);
    $grant = $storage->startMultipart('file.bin', '', ACCOUNT_UPLOAD_LIMIT, true, 100);
    expect($grant['size'])->toBe(ACCOUNT_UPLOAD_LIMIT)
        ->and($grant['uploadId'])->toBe('test-upload')
        ->and($grant['expires'])->toBe(100 + UPLOAD_GRANT_LIFETIME);
});

it('signs exact part numbers and lengths with a fifteen-minute expiry', function () {
    $storage = new UploadStorage(uploadTestClient(), 'test-bucket');
    $grant = ['key' => 'fnrandom/file.bin', 'uploadId' => 'upload-id', 'size' => UPLOAD_PART_SIZE + 1, 'state' => 'active'];
    $parts = $storage->signedParts($grant, 1)['parts'];
    expect($parts)->toHaveCount(2);
    parse_str(parse_url($parts[1]['url'], PHP_URL_QUERY), $query);
    expect($query['partNumber'])->toBe('2')
        ->and($query['uploadId'])->toBe('upload-id')
        ->and($query['X-Amz-Expires'])->toBe('900')
        ->and(explode(';', $query['X-Amz-SignedHeaders']))->toContain('content-length');
    expect(fn () => $storage->signedParts($grant, 3))->toThrow(InvalidArgumentException::class);
});

it('rejects oversized or missing stored parts instead of trusting browser sizes', function () {
    foreach ([[], [['PartNumber' => 1, 'Size' => UPLOAD_PART_SIZE, 'ETag' => 'one'], ['PartNumber' => 2, 'Size' => 2, 'ETag' => 'two']]] as $parts) {
        $handler = new Aws\MockHandler([new Aws\Result(['Parts' => $parts, 'IsTruncated' => false])]);
        $storage = new UploadStorage(uploadTestClient($handler), 'test-bucket');
        $grant = ['key' => 'fnrandom/file.bin', 'uploadId' => 'upload-id', 'size' => UPLOAD_PART_SIZE + 1];
        expect(fn () => $storage->completeMultipart($grant))->toThrow(InvalidArgumentException::class);
        expect($handler->getLastCommand()->getName())->toBe('ListParts');
    }
});

it('completes verified parts and aborts only the granted upload', function () {
    // The SDK can represent S3's long-valued Size fields as decimal strings.
    $parts = [['PartNumber' => 1, 'Size' => (string) UPLOAD_PART_SIZE, 'ETag' => 'one'], ['PartNumber' => 2, 'Size' => '1', 'ETag' => 'two']];
    $handler = new Aws\MockHandler([new Aws\Result(['Parts' => $parts, 'IsTruncated' => false]), new Aws\Result(), new Aws\Result()]);
    $storage = new UploadStorage(uploadTestClient($handler), 'test-bucket');
    $grant = ['key' => 'fnrandom/file.bin', 'uploadId' => 'upload-id', 'size' => UPLOAD_PART_SIZE + 1];
    $storage->completeMultipart($grant);
    expect($handler->getLastCommand()->getName())->toBe('CompleteMultipartUpload')
        ->and($handler->getLastCommand()['MultipartUpload']['Parts'])->toBe([['PartNumber' => 1, 'ETag' => 'one'], ['PartNumber' => 2, 'ETag' => 'two']]);
    $storage->abortMultipart($grant);
    expect($handler->getLastCommand()->getName())->toBe('AbortMultipartUpload')
        ->and($handler->getLastCommand()['UploadId'])->toBe('upload-id');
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

it('allows a loopback port only in development and keeps hosted storage on HTTPS', function () {
    $local = ['FILES_UPLOAD_HOST' => '127.0.0.1:8333'];
    expect(uploadOrigin($local + ['ENVIRONMENT' => 'development']))->toBe('http://127.0.0.1:8333')
        ->and(uploadOrigin($local + ['ENVIRONMENT' => 'production']))->toBeNull()
        ->and(uploadOrigin(['FILES_UPLOAD_HOST' => 'storage.example.com']))->toBe('https://storage.example.com');
});

it('uses the local bucket for development downloads and the public file host elsewhere', function () {
    $local = ['ENVIRONMENT' => 'development', 'FILES_UPLOAD_HOST' => '127.0.0.1:8333', 'FILES_BUCKET' => 'interclip'];
    expect(publicFilesBase($local))->toBe('http://127.0.0.1:8333/interclip')
        ->and(publicFilesBase([]))->toBe('https://files.interclip.app');
});

it('lets the browser read files from the local bucket or the hosted files and their redirect target', function () {
    $local = ['ENVIRONMENT' => 'development', 'FILES_UPLOAD_HOST' => '127.0.0.1:8333', 'FILES_BUCKET' => 'interclip'];
    expect(publicFileOrigins($local))->toBe(['http://127.0.0.1:8333'])
        ->and(publicFileOrigins([]))->toBe(['https://files.interclip.app', 'https://s3.eu-central-1.wasabisys.com']);
});
