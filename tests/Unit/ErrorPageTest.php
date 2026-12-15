<?php

it('uses the design copy for missing pages', function () {
    expect(errorPageCopy(404))->toBe(['Page not found', 'Nothing lives at this address. Error 404.']);
});

it('names the status code on every error page', function (int $status) {
    [$title, $message] = errorPageCopy($status);

    expect($title)->not()->toBe('')
        ->and($message)->toEndWith("Error $status.");
})->with([400, 401, 403, 405, 408, 414, 500, 502, 504]);

it('falls back to a generic message for unknown statuses', function () {
    expect(errorPageCopy(418))->toBe(['Something went wrong', 'An unexpected error occurred. Error 418.']);
});
