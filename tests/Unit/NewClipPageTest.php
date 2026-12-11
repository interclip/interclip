<?php

it('shows a new clip at /new/CODE so the page can be reloaded and bookmarked', function () {
    $router = file_get_contents(dirname(__DIR__, 2) . '/router.php');
    $start = strpos($router, "if (preg_match('#\\A/new/([A-Za-z0-9]{5})\\z#', \$routePath, \$newClip) === 1) {");
    expect($start)->toBeInt();
    $branch = substr($router, $start, strpos($router, "\n}\n", $start) - $start);

    expect($branch)->toContain("rejectHtmlMethod(['GET', 'HEAD'])")
        ->and($branch)->toContain('withRateLimitCaught(fn () => lookupClip($user_code))')
        ->and($branch)->toContain("renderReceiveForm(404, \$user_code, 'missing-clip');")
        ->and($branch)->toContain("require ROOT_DIR . '/public/new.php';");
});

it('adds the clip to recent clips only on the first view after creating it', function () {
    $controller = file_get_contents(dirname(__DIR__, 2) . '/public/core/set.php');
    $router = file_get_contents(dirname(__DIR__, 2) . '/router.php');

    expect($controller)->toContain("\$_SESSION['new-clip'] = \$usr;")
        ->and($router)->toContain("\$justCreated = (\$_SESSION['new-clip'] ?? null) === \$user_code;")
        ->and($router)->toContain("unset(\$_SESSION['new-clip']);");
});
