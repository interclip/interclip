<?php

require_once dirname(__DIR__, 2) . '/includes/lib/upload.php';

it('allows 100 GiB for any authenticated account and only 1 GiB anonymously', function () {
    expect(validUploadSize(1024 ** 3, false))->toBeTrue()
        ->and(validUploadSize(1024 ** 3 + 1, false))->toBeFalse()
        ->and(validUploadSize(100 * 1024 ** 3, true))->toBeTrue()
        ->and(validUploadSize(100 * 1024 ** 3 + 1, true))->toBeFalse();
    foreach ([0, -1, 1.5, '100', null, false] as $invalid) {
        expect(validUploadSize($invalid, true))->toBeFalse();
    }
});

it('requires both the session secret and an unexpired owned ticket to continue a long upload', function () {
    $body = ['action' => 'parts', 'ticket' => str_repeat('a', 64)];
    $session = ['token' => 'csrf-secret', 'multipart_uploads' => [hash('sha256', str_repeat('a', 64)) => ['expires' => 200]]];
    expect(validUploadContinuation($body, $session, 'csrf-secret', 100))->toBeTrue()
        ->and(validUploadContinuation($body, $session, 'wrong', 100))->toBeFalse()
        ->and(validUploadContinuation($body, $session, 'csrf-secret', 200))->toBeFalse()
        ->and(validUploadContinuation($body, [], 'csrf-secret', 100))->toBeFalse()
        ->and(validUploadContinuation(['action' => 'start', 'ticket' => str_repeat('a', 64)], $session, 'csrf-secret', 100))->toBeFalse()
        ->and(validUploadContinuation(['action' => 'parts', 'ticket' => 'other-ticket'], $session, 'csrf-secret', 100))->toBeFalse();
});
