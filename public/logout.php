<?php
require_once "includes/lib/init.php";
require_once "includes/lib/auth.php";
require_once "includes/anti-csrf.php";
require_once "includes/lib/headers.php";

header('X-Robots-Tag: noindex, nofollow, noarchive');

if (!validateCsrfToken(csrfTokenFromRequest())) {
    // Usually a page left open past its token's lifetime: ask again with a
    // fresh token rather than failing, so logging out never needs a reload.
    renderRouteError(403, ['Log out?', 'This page was open for a while, so you weren’t logged out yet.'], 'logout');
}

// End this application's session, preserving the shared SSO session.
destroySecureSession();
header('Clear-Site-Data: "storage"');
header('Location: ' . (ROOT . '/'), true, 302);
exit;
