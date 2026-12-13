<?php

require_once __DIR__ . '/upload-origin.php';

use Aws\S3\PostObjectV4;
use Aws\S3\S3Client;
use Aws\S3\S3ClientInterface;
use Aws\Credentials\CredentialsInterface;
use Aws\Signature\SignatureTrait;

const ANONYMOUS_UPLOAD_LIMIT = 1024 ** 3;
const ACCOUNT_UPLOAD_LIMIT = 100 * ANONYMOUS_UPLOAD_LIMIT;
const UPLOAD_PART_SIZE = 256 * 1024 ** 2;
const UPLOAD_GRANT_LIFETIME = 72 * 60 * 60;
/** How long the storage bucket keeps uploaded files, as told to people. */
const FILE_RETENTION_DAYS = 5;
const TEXT_CLIP_PREVIEW_BYTES = 64 * 1024;
const TEXT_CLIP_KEY_PATTERN = '#^fn[0-9a-f]{32}/clip\.txt$#';

/** The storage key of a clip made with the text form, or null for anything else. */
function textClipObjectKey(string $url): ?string
{
    $parts = parse_url($url);
    $isFilesUrl = ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'files.interclip.app';
    if (!$isFilesUrl || isset($parts['query']) || isset($parts['fragment'])) {
        return null;
    }
    $key = ltrim($parts['path'] ?? '', '/');
    return preg_match(TEXT_CLIP_KEY_PATTERN, $key) === 1 ? $key : null;
}

function uploadSizeLimit(bool $authenticated): int
{
    return $authenticated ? ACCOUNT_UPLOAD_LIMIT : ANONYMOUS_UPLOAD_LIMIT;
}

function validUploadSize(mixed $size, bool $authenticated): bool
{
    return is_int($size) && $size > 0 && $size <= uploadSizeLimit($authenticated);
}

function validUploadMetadata(mixed $name, mixed $type): bool
{
    return is_string($name) && trim($name) !== '' && strlen($name) <= 255
        && !in_array($name, ['.', '..'], true) && !preg_match('/[\x00-\x1F\x7F\/\\\\]/', $name)
        && is_string($type) && strlen($type) <= 255 && !preg_match('/[\x00-\x1F\x7F]/', $type);
}

// A specific upload can outlive the page's CSRF expiry, but still requires both
// the original session CSRF secret and its unexpired, session-owned upload grant.
function validUploadContinuation(array $body, array $session, ?string $csrf, int $now): bool
{
    $ticket = $body['ticket'] ?? null;
    return in_array($body['action'] ?? null, ['parts', 'complete', 'abort', 'status'], true)
        && is_string($ticket) && preg_match('/\A[a-f0-9]{64}\z/D', $ticket) === 1
        && is_string($csrf) && is_string($session['token'] ?? null)
        && hash_equals($session['token'], $csrf)
        && ($session['multipart_uploads'][hash('sha256', $ticket)]['expires'] ?? 0) > $now;
}

function uploadStorageConfig(array $env): array
{
    $origin = uploadOrigin($env);
    $bucket = trim((string) ($env['FILES_BUCKET'] ?? ''));
    $region = trim((string) ($env['FILES_REGION'] ?? ''));
    $key = trim((string) ($env['FILES_ACCESS_KEY_ID'] ?? ''));
    $secret = trim((string) ($env['FILES_SECRET_ACCESS_KEY'] ?? ''));
    if ($origin === null || preg_match('/\A[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]\z/D', $bucket) !== 1
        || preg_match('/\A[a-z0-9-]+\z/D', $region) !== 1 || $key === '' || $secret === '') {
        throw new RuntimeException('Configure FILES_UPLOAD_HOST, FILES_BUCKET, FILES_REGION, FILES_ACCESS_KEY_ID and FILES_SECRET_ACCESS_KEY before enabling uploads.');
    }
    return ['origin' => $origin, 'bucket' => $bucket, 'region' => $region, 'key' => $key, 'secret' => $secret];
}

function createUploadStorage(array $env): UploadStorage
{
    $config = uploadStorageConfig($env);
    return new UploadStorage(new S3Client([
        'version' => '2006-03-01',
        'region' => $config['region'],
        'endpoint' => $config['origin'],
        'use_path_style_endpoint' => true,
        'signature_version' => 'v4',
        'signature_provider' => static fn ($version, $service, $region) => new UploadSignatureV4($service, $region),
        'credentials' => ['key' => $config['key'], 'secret' => $config['secret']],
        'http' => ['connect_timeout' => 5, 'timeout' => 60],
        'retries' => 2,
        'request_checksum_calculation' => 'when_required',
        'response_checksum_validation' => 'when_required',
    ]), $config['bucket']);
}

// The SDK normally omits Content-Length from signatures. Bind it for browser
// Blob PUTs so a part URL cannot be used to store a larger body than authorized.
final class UploadSignatureV4 extends \Aws\Signature\S3SignatureV4
{
    protected function getHeaderBlacklist()
    {
        $headers = parent::getHeaderBlacklist();
        unset($headers['content-length']);
        return $headers;
    }
}

// Wasabi does not like condition values that encode characters in its policy JSON.
// We decode and encode again without escaping slashes and unicode, and hope for the best.
final class StoragePostObjectV4 extends PostObjectV4
{
    use SignatureTrait;

    protected function getPolicyAndSignature(CredentialsInterface $credentials, array $policy)
    {
        $fields = parent::getPolicyAndSignature($credentials, $policy);
        $policy = json_decode(base64_decode($fields['Policy']), true, 512, JSON_THROW_ON_ERROR);
        $fields['Policy'] = base64_encode(json_encode($policy, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $key = $this->getSigningKey(
            substr($fields['X-Amz-Date'], 0, 8), $this->getClient()->getRegion(), 's3', $credentials->getSecretKey()
        );
        $fields['X-Amz-Signature'] = hash_hmac('sha256', $fields['Policy'], $key);
        return $fields;
    }
}

final class UploadStorage
{
    public function __construct(private S3ClientInterface $s3, private string $bucket)
    {
    }

    public function presignSmallFile(string $name, string $type, int $size): array
    {
        if (!validUploadSize($size, false) || !validUploadMetadata($name, $type)) {
            throw new InvalidArgumentException('Invalid file metadata or size.');
        }
        $key = $this->objectKey($name);
        $type = $type === '' ? 'application/octet-stream' : $type;
        $post = new StoragePostObjectV4($this->s3, $this->bucket, ['key' => $key, 'Content-Type' => $type], [
            ['bucket' => $this->bucket], ['eq', '$key', $key], ['eq', '$Content-Type', $type],
            ['content-length-range', $size, $size],
        ], '+15 minutes');
        return ['url' => $post->getFormAttributes()['action'], 'fields' => $post->getFormInputs()];
    }

    public function startMultipart(string $name, string $type, int $size, bool $authenticated, int $now): array
    {
        if (!$authenticated || !validUploadSize($size, true) || !validUploadMetadata($name, $type)) {
            throw new InvalidArgumentException('A signed-in account and valid file metadata are required.');
        }
        $key = $this->objectKey($name);
        $result = $this->s3->createMultipartUpload([
            'Bucket' => $this->bucket, 'Key' => $key,
            'ContentType' => $type === '' ? 'application/octet-stream' : $type,
        ]);
        if (!is_string($result['UploadId']) || $result['UploadId'] === '') {
            throw new RuntimeException('Storage returned an invalid upload ID.');
        }
        return ['key' => $key, 'uploadId' => $result['UploadId'], 'size' => $size, 'expires' => $now + UPLOAD_GRANT_LIFETIME, 'state' => 'active'];
    }

    public function signedParts(array $grant, int $firstPart): array
    {
        $count = (int) ceil($grant['size'] / UPLOAD_PART_SIZE);
        if ($firstPart < 1 || $firstPart > $count || $grant['state'] !== 'active') {
            throw new InvalidArgumentException('Invalid upload part.');
        }
        $parts = [];
        for ($part = $firstPart; $part <= min($firstPart + 15, $count); $part++) {
            $command = $this->s3->getCommand('UploadPart', $this->uploadParameters($grant) + [
                'PartNumber' => $part, 'ContentLength' => $this->partSize($grant['size'], $part),
            ]);
            $parts[] = ['part' => $part, 'url' => (string) $this->s3->createPresignedRequest($command, '+15 minutes')->getUri()];
        }
        return ['parts' => $parts];
    }

    public function completeMultipart(array $grant): void
    {
        $parameters = $this->uploadParameters($grant);
        // Check storage's sizes/ETags, never the browser's. 100 GiB is at most 400 parts.
        $result = $this->s3->listParts($parameters + ['MaxParts' => 1000]);
        $parts = $result['Parts'] ?? [];
        if ($result['IsTruncated'] || count($parts) !== (int) ceil($grant['size'] / UPLOAD_PART_SIZE)) {
            throw new InvalidArgumentException('Upload is incomplete.');
        }
        $verified = [];
        foreach ($parts as $index => $part) {
            if (($part['PartNumber'] ?? null) !== $index + 1
                || filter_var($part['Size'] ?? null, FILTER_VALIDATE_INT) !== $this->partSize($grant['size'], $index + 1)
                || !is_string($part['ETag'] ?? null) || $part['ETag'] === '') {
                throw new InvalidArgumentException('Upload has an invalid part size.');
            }
            $verified[] = ['PartNumber' => $part['PartNumber'], 'ETag' => $part['ETag']];
        }
        $this->s3->completeMultipartUpload($parameters + ['MultipartUpload' => ['Parts' => $verified]]);
    }

    public function abortMultipart(array $grant): void
    {
        $this->s3->abortMultipartUpload($this->uploadParameters($grant));
    }

    private function uploadParameters(array $grant): array
    {
        return ['Bucket' => $this->bucket, 'Key' => $grant['key'], 'UploadId' => $grant['uploadId']];
    }

    /**
     * The start of a text clip, read with a short timeout so a slow store
     * cannot hold up the page. Throws on any storage error.
     *
     * @return array{text: string, truncated: bool}
     */
    public function readTextPreview(string $key, int $limit = TEXT_CLIP_PREVIEW_BYTES): array
    {
        if (preg_match(TEXT_CLIP_KEY_PATTERN, $key) !== 1) {
            throw new InvalidArgumentException('Not a text clip.');
        }
        // One byte past the limit tells us whether there is more.
        $result = $this->s3->getObject([
            'Bucket' => $this->bucket, 'Key' => $key, 'Range' => 'bytes=0-' . $limit,
            '@http' => ['connect_timeout' => 2, 'timeout' => 3], '@retries' => 0,
        ]);
        $body = (string) $result['Body'];
        $text = substr($body, 0, $limit);
        // Drop a multi-byte character the cut split in two.
        if (preg_match('//u', $text) !== 1) {
            $text = (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*$/', '', $text);
        }
        return ['text' => $text, 'truncated' => strlen($body) > $limit];
    }

    private function objectKey(string $name): string
    {
        return 'fn' . bin2hex(random_bytes(16)) . '/' . $name;
    }

    private function partSize(int $size, int $part): int
    {
        return min(UPLOAD_PART_SIZE, $size - ($part - 1) * UPLOAD_PART_SIZE);
    }
}
