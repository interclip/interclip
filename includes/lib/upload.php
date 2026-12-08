<?php

use Aws\S3\PostObjectV4;
use Aws\S3\S3Client;
use Aws\S3\S3ClientInterface;
use Aws\Credentials\CredentialsInterface;
use Aws\Signature\SignatureTrait;

const ANONYMOUS_UPLOAD_LIMIT = 1024 ** 3;

function validUploadSize(mixed $size): bool
{
    return is_int($size) && $size > 0 && $size <= ANONYMOUS_UPLOAD_LIMIT;
}

function validUploadMetadata(mixed $name, mixed $type): bool
{
    return is_string($name) && trim($name) !== '' && strlen($name) <= 255
        && !in_array($name, ['.', '..'], true) && !preg_match('/[\x00-\x1F\x7F\/\\\\]/', $name)
        && is_string($type) && strlen($type) <= 255 && !preg_match('/[\x00-\x1F\x7F]/', $type);
}

function uploadStorageConfig(array $env): array
{
    $host = strtolower(trim((string) ($env['FILES_UPLOAD_HOST'] ?? '')));
    $bucket = trim((string) ($env['FILES_BUCKET'] ?? ''));
    $region = trim((string) ($env['FILES_REGION'] ?? ''));
    $key = trim((string) ($env['FILES_ACCESS_KEY_ID'] ?? ''));
    $secret = trim((string) ($env['FILES_SECRET_ACCESS_KEY'] ?? ''));
    if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
        || !str_contains($host, '.') || preg_match('/\A[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]\z/D', $bucket) !== 1
        || preg_match('/\A[a-z0-9-]+\z/D', $region) !== 1 || $key === '' || $secret === '') {
        throw new RuntimeException('Configure FILES_UPLOAD_HOST, FILES_BUCKET, FILES_REGION, FILES_ACCESS_KEY_ID and FILES_SECRET_ACCESS_KEY before enabling uploads.');
    }
    return ['host' => $host, 'bucket' => $bucket, 'region' => $region, 'key' => $key, 'secret' => $secret];
}

function createUploadStorage(array $env): UploadStorage
{
    $config = uploadStorageConfig($env);
    return new UploadStorage(new S3Client([
        'version' => '2006-03-01',
        'region' => $config['region'],
        'endpoint' => 'https://' . $config['host'],
        'use_path_style_endpoint' => true,
        'signature_version' => 'v4',
        'credentials' => ['key' => $config['key'], 'secret' => $config['secret']],
        'http' => ['connect_timeout' => 5, 'timeout' => 60],
        'retries' => 2,
        'request_checksum_calculation' => 'when_required',
        'response_checksum_validation' => 'when_required',
    ]), $config['bucket']);
}

// Wasabi compares POST condition values without decoding JSON slash/Unicode escapes.
// Keep the SDK's conditions and credential scope, but sign the interoperable encoding.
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
        if (!validUploadSize($size) || !validUploadMetadata($name, $type)) {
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

    private function objectKey(string $name): string
    {
        return 'fn' . bin2hex(random_bytes(16)) . '/' . $name;
    }

}
