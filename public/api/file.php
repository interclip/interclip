<?php

include_once 'includes/lib/init.php';
include_once 'includes/lib/auth.php';
include_once 'includes/lib/upload.php';
include_once 'includes/anti-csrf.php';
include_once 'includes/components/rate.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow, noarchive');

function uploadApiResponse(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    uploadApiResponse(405, ['status' => 'error', 'result' => 'method not allowed']);
}
if (!filter_var($_ENV['FILE_UPLOAD_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    uploadApiResponse(503, ['status' => 'error', 'result' => 'file uploads are disabled']);
}
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    uploadApiResponse(400, ['status' => 'error', 'result' => 'invalid JSON body']);
}
if (!validateCsrfToken(csrfTokenFromRequest()) && !validUploadContinuation($body, $_SESSION, csrfTokenFromRequest(), time())) {
    uploadApiResponse(403, ['status' => 'error', 'result' => 'invalid or expired CSRF token']);
}
enforceRateLimit('upload-presign', 30, 60);

try {
    $storage = createUploadStorage($_ENV);
} catch (RuntimeException $error) {
    error_log('File storage is not configured.');
    uploadApiResponse(503, ['status' => 'error', 'result' => 'file uploads are unavailable']);
}

try {
    if (isset($body['action'])) {
        require __DIR__ . '/multipart.php';
        exit;
    }
    $name = $body['name'] ?? null;
    $type = $body['type'] ?? '';
    if (!validUploadMetadata($name, $type)) {
        uploadApiResponse(400, ['status' => 'error', 'result' => 'invalid file metadata']);
    }
    // Large account uploads use the multipart flow, never a single S3 POST.
    if (!validUploadSize($body['size'] ?? null, false)) {
        uploadApiResponse(413, ['status' => 'error', 'result' => 'file size is outside the allowed range']);
    }
    uploadApiResponse(200, $storage->presignSmallFile($name, $type, $body['size']));
} catch (InvalidArgumentException $error) {
    uploadApiResponse(400, ['status' => 'error', 'result' => $error->getMessage()]);
} catch (Throwable $error) {
    // Do not log signed URLs, credentials or storage request bodies.
    error_log('File storage operation failed: ' . get_class($error));
    uploadApiResponse(502, ['status' => 'error', 'result' => 'Storage operation failed. Please retry.']);
}
