<?php

it('shows the receive form with Code not found when a short link has no clip', function () {
    $router = file_get_contents(dirname(__DIR__, 2) . '/router.php');
    $branch = substr($router, strpos($router, 'if (isValidClipCode($clipCode)) {'));
    $branch = substr($branch, 0, strpos($branch, "\n}\n"));

    expect($branch)->toContain('renderCodeNotFound($user_code);')
        ->and($branch)->not()->toContain('renderRouteError(404)')
        ->and($router)->toContain("\$receiveError = receiveFormError('missing-clip', \$code);")
        ->and($router)->toContain("require ROOT_DIR . '/public/receive.php';");
});
