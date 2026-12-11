<?php

include_once "includes/lib/init.php";
include_once "includes/lib/auth.php";

include_once "includes/lib/sentry.php";
include_once "includes/lib/headers.php";
header('X-Robots-Tag: noindex, nofollow, noarchive');
include_once "includes/lib/functions.php";
include_once "includes/components/redis.php";

if ($user === false) {
    header('Location: ' . ROOT . '/login/', true, 302);
    exit;
}

if (!$isStaff) {
    http_response_code(403);
}

global $isWindows;

if ($isStaff) {
    $osinfo = getOSInformation() ?? ['version' => 'Unknown'];
    $kernel = php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m');
    $mysqlVer = $conn instanceof mysqli ? $conn->server_info : 'n/a';
    $systemLoads = sys_getloadavg();
    $systemLoad = is_array($systemLoads) && isset($systemLoads[0]) ? (string) round($systemLoads[0], 2) : 'n/a';
    $uptime = "n/a";
    if (is_readable('/proc/uptime')) {
        $uptimeContents = file_get_contents('/proc/uptime');
        if (is_string($uptimeContents) && preg_match('/\A([0-9]+)(?:\.[0-9]+)?\s/', $uptimeContents, $matches) === 1) {
            $uptimeSeconds = (int) $matches[1];
            $uptime = floor($uptimeSeconds / 86400) . 'd ' . floor(($uptimeSeconds % 86400) / 3600) . 'h';
        }
    }
    $runtimeUser = get_current_user() ?: 'n/a';

    $sqlquery = "SELECT COUNT(*) AS clip_count FROM userurl";
    $result = $conn->query($sqlquery);
    $count = 0;

    while ($row = $result->fetch_assoc()) {
        $count = (int) $row['clip_count'];
        break;
    }

    $totalLinesQuery = $conn->prepare(
        'SELECT COALESCE(SUM(TABLE_ROWS), 0) AS total_rows '
        . 'FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?'
    );
    $databaseName = (string) ($_ENV['DB_NAME'] ?? '');
    $totalLinesQuery->bind_param('s', $databaseName);
    $totalLinesQuery->execute();
    $totalLines = (int) ($totalLinesQuery->get_result()->fetch_assoc()['total_rows'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include_once "includes/components/html/meta-tags.php"; ?>
    <title>Admin Dashboard | Interclip</title>
    <link rel="stylesheet" href="<?php echo ROOT ?>/css/admin.css">
</head>

<body>
    <a class="skip-link" href="#maincontent">Skip to main</a>
    <?php include_once "includes/menu.php"; ?>
    <?php if ($_ENV['ENVIRONMENT'] === 'staging') : ?>
        <main id="maincontent" class="page rise">
            <div class="page-intro">
                <h1>Not available on staging</h1>
                <p>The admin dashboard can’t be opened on staging.</p>
            </div>
            <div class="page-actions">
                <a class="button button--primary" href="<?php echo ROOT ?>/">Clip a link</a>
            </div>
        </main>
    <?php elseif ($isStaff) : ?>
        <main id="maincontent" class="page admin-page rise">
            <div class="page-intro">
                <h1>Hi, <?php echo escapeHtml($user["name"] ?? $user["nickname"] ?? 'there') ?></h1>
                <p>Interclip admin dashboard <span class="badge">Beta</span></p>
            </div>
            <div class="admin-grid">
                <section class="card admin-card" aria-labelledby="files-title">
                    <h2 id="files-title">Interclip files</h2>
                    <dl class="admin-stats">
                        <div><dt>Total files</dt><dd><span id="files">–</span></dd></div>
                        <div><dt>Total size</dt><dd><span id="filesize">–</span></dd></div>
                    </dl>
                </section>
                <section class="card admin-card" aria-labelledby="server-title">
                    <h2 id="server-title">Server metrics</h2>
                    <dl class="admin-stats">
                        <div><dt>Server load</dt><dd><?php echo escapeHtml($systemLoad) ?></dd></div>
                        <div><dt>Storage</dt><dd><?php echo formatBytes(disk_total_space('/') - disk_free_space('/')) . ' of ' . formatBytes(disk_total_space('/')) ?></dd></div>
                        <div><dt>Uptime</dt><dd><?php echo escapeHtml($uptime) ?></dd></div>
                    </dl>
                </section>
                <section class="card admin-card" aria-labelledby="runtime-title">
                    <h2 id="runtime-title">Runtime details</h2>
                    <dl class="admin-stats">
                        <div><dt>Used memory</dt><dd><?php echo formatBytes(memory_get_usage()) ?></dd></div>
                        <div><dt>PHP version</dt><dd><?php echo escapeHtml(phpversion()) ?></dd></div>
                        <div><dt>MySQL version</dt><dd><?php echo escapeHtml($mysqlVer) ?></dd></div>
                        <div><dt>Running as</dt><dd><?php echo escapeHtml($runtimeUser) ?></dd></div>
                    </dl>
                </section>
                <section class="card admin-card" aria-labelledby="service-title">
                    <h2 id="service-title">Service stats</h2>
                    <dl class="admin-stats">
                        <div><dt>Clips</dt><dd><?php echo escapeHtml(number_format($count)) ?></dd></div>
                        <div><dt>Database rows</dt><dd><?php echo escapeHtml(number_format($totalLines)) ?></dd></div>
                        <div><dt>Redis items</dt><dd><?php echo escapeHtml((string) getTotal()) ?></dd></div>
                    </dl>
                </section>
                <section class="card admin-card" aria-labelledby="status-title">
                    <h2 id="status-title">Service status</h2>
                    <dl class="admin-stats">
                        <div><dt>OS</dt><dd><?php echo escapeHtml(PHP_OS) ?></dd></div>
                        <div><dt>OS version</dt><dd><?php echo escapeHtml((string) $osinfo['version']) ?></dd></div>
                        <div><dt>Kernel</dt><dd><?php echo escapeHtml($kernel) ?></dd></div>
                    </dl>
                </section>
            </div>
        </main>
        <script data-cfasync="false" src="<?php echo ROOT; ?>/out/admin.js"></script>
    <?php else : ?>
        <main id="maincontent" class="page rise">
            <div class="page-intro">
                <h1>No access</h1>
                <p>Your account can’t open the admin dashboard. Error 403.</p>
            </div>
            <div class="page-actions">
                <a class="button button--primary" href="<?php echo ROOT ?>/">Clip a link</a>
            </div>
        </main>
    <?php endif; ?>
</body>

</html>
