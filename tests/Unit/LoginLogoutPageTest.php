<?php

function projectFile(string $path): string
{
    return file_get_contents(dirname(__DIR__, 2) . '/' . $path);
}

it('asks again with a fresh token when logging out from a page left open too long', function () {
    $logout = projectFile('public/logout.php');
    $check = strpos($logout, 'if (!validateCsrfToken(csrfTokenFromRequest())) {');
    $confirm = strpos($logout, "renderRouteError(403, ['Log out?',");

    expect($check)->toBeInt()
        ->and($confirm)->toBeInt()
        ->and($check)->toBeLessThan($confirm)
        ->and($confirm)->toBeLessThan(strpos($logout, 'destroySecureSession();'))
        ->and($logout)->toContain("'logout');")
        ->and($logout)->not()->toContain('validate();');
});

it('shows failed sign-ins on a page with a way to try again', function () {
    $login = projectFile('public/login.php');

    expect($login)->toContain("renderRouteError(401, null, 'login');")
        ->and($login)->not()->toContain("exit('Authentication failed");
});

it('offers the actions each message page needs', function () {
    $errorPage = projectFile('includes/error.php');
    $router = projectFile('router.php');

    expect($router)->toContain('function renderRouteError(int $status, ?array $copy = null, string $actions = \'home\'): never')
        ->and($errorPage)->toContain('[$errorTitle, $message] = $errorCopy ?? errorPageCopy($status);')
        ->and($errorPage)->toContain('<form method="POST" action="<?php echo ROOT ?>/logout">')
        ->and($errorPage)->toContain('value="<?php echo escapeHtml(store()) ?>"')
        ->and($errorPage)->toContain('href="<?php echo ROOT ?>/login">Try again</a>');
});

it('keeps Log out visible instead of revealing it on hover', function () {
    expect(projectFile('includes/components/html/adminbar.php'))->not()->toContain('subitem')
        ->and(projectFile('scss/_adminbar.scss'))->not()->toContain('.subitem')
        ->and(projectFile('js/menu.ts'))->not()->toContain('logoutButton');
});

it('lets accounts without admin access log out', function () {
    $admin = projectFile('public/admin.php');
    $noAccess = substr($admin, strpos($admin, '<h1>No access</h1>'));

    expect($noAccess)->toContain('form="logout-form"');
});
