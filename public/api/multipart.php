<?php

// Included by file.php only, after CSRF, configuration and rate-limit checks.
if (!isset($body, $storage)) {
    http_response_code(404);
    exit;
}
$action = $body['action'];
if (!in_array($action, ['start', 'parts', 'complete', 'abort', 'status'], true)) {
    uploadApiResponse(400, ['result' => 'Invalid upload action.']);
}
$_SESSION['multipart_uploads'] ??= [];
$_SESSION['multipart_uploads'] = array_filter($_SESSION['multipart_uploads'], static fn ($grant) => $grant['expires'] > time());
if ($action === 'start') {
    if ($user === false) {
        uploadApiResponse(401, ['result' => 'Sign in to upload files larger than 1 GB.']);
    }
    if (!validUploadSize($body['size'] ?? null, true)) {
        uploadApiResponse(413, ['result' => 'Files must be between 1 byte and 100 GB.']);
    }
    if (!validUploadMetadata($body['name'] ?? null, $body['type'] ?? '')) {
        uploadApiResponse(400, ['result' => 'Invalid file metadata.']);
    }
    if (count(array_filter($_SESSION['multipart_uploads'], static fn ($grant) => $grant['state'] === 'active')) >= 4) {
        uploadApiResponse(429, ['result' => 'Too many unfinished uploads. Cancel an upload before starting another.']);
    }
    $ticket = bin2hex(random_bytes(32));
    $grant = $storage->startMultipart($body['name'], $body['type'] ?? '', $body['size'], $user !== false, time());
    $_SESSION['multipart_uploads'][hash('sha256', $ticket)] = $grant;
    uploadApiResponse(200, ['ticket' => $ticket, 'key' => $grant['key'], 'partSize' => UPLOAD_PART_SIZE]);
}

// A valid login in another session does not authorize this grant. Browser-supplied
// keys, bucket names, sizes, upload IDs or ETags are never used for continuation.
if (!validUploadContinuation($body, $_SESSION, csrfTokenFromRequest(), time())) {
    uploadApiResponse(403, ['result' => 'This upload does not belong to your session or has expired.']);
}
$grantId = hash('sha256', $body['ticket']);
$grant = $_SESSION['multipart_uploads'][$grantId];
if ($action === 'status') {
    uploadApiResponse(200, ['active' => $grant['state'] === 'active']);
}
if ($grant['state'] === 'complete') {
    if ($action === 'complete') {
        $_SESSION['token-expire'] = time() + CSRF_TOKEN_LIFETIME;
        uploadApiResponse(200, ['key' => $grant['key']] + $storage->downloadFields($grant['key']));
    }
    uploadApiResponse(409, ['result' => 'Upload is already complete.']);
}
if ($action === 'parts') {
    if (!is_int($body['firstPart'] ?? null)) {
        uploadApiResponse(400, ['result' => 'Invalid part number.']);
    }
    uploadApiResponse(200, $storage->signedParts($grant, $body['firstPart']));
}
if ($action === 'abort') {
    $storage->abortMultipart($grant);
    unset($_SESSION['multipart_uploads'][$grantId]);
    uploadApiResponse(200, ['aborted' => true]);
}
$storage->completeMultipart($grant);
// Keep a short receipt so a lost completion response can be retried safely.
$_SESSION['multipart_uploads'][$grantId]['state'] = 'complete';
$_SESSION['multipart_uploads'][$grantId]['expires'] = time() + 600;
// The next browser action creates the clip using the page's original CSRF token.
$_SESSION['token-expire'] = time() + CSRF_TOKEN_LIFETIME;
uploadApiResponse(200, ['key' => $grant['key']] + $storage->downloadFields($grant['key']));
