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

    $diskTotal = disk_total_space('/');
    $diskFree = disk_free_space('/');
    $diskUsedPercent = null;
    $storage = 'n/a';
    if (is_float($diskTotal) && is_float($diskFree) && $diskTotal > 0) {
        $storage = formatBytes($diskTotal - $diskFree) . ' of ' . formatBytes($diskTotal);
        $diskUsedPercent = (int) round(($diskTotal - $diskFree) / $diskTotal * 100);
    }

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

/** One dashboard row. Missing values are shown muted. */
$statRow = function (string $label, string $value, string $extra = ''): string {
    $muted = in_array($value, ['n/a', 'Unknown', 'Unavailable'], true) ? ' class="is-muted"' : '';
    return '<div><dt>' . escapeHtml($label) . '</dt><dd' . $muted . '>' . escapeHtml($value) . '</dd>' . $extra . '</div>';
};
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
                <?php if (($_ENV['AUTH_TYPE'] ?? 'account') === 'account') : ?>
                    <button type="submit" form="logout-form" class="button">Log out</button>
                <?php endif; ?>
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
                    <h2 id="files-title"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z M14 3v5h5"/></svg>Interclip files</h2>
                    <dl class="admin-stats">
                        <div><dt>Total files</dt><dd id="files">–</dd></div>
                        <div><dt>Total size</dt><dd id="filesize">–</dd></div>
                    </dl>
                    <p class="admin-note" id="filesNote" hidden>File statistics could not be read on this server.</p>
                </section>
                <section class="card admin-card" aria-labelledby="server-title">
                    <h2 id="server-title"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v6H4z M4 14h16v6H4z M7 7h.5 M7 17h.5"/></svg>Server metrics</h2>
                    <dl class="admin-stats">
                        <?php echo $statRow('Storage', $storage, $diskUsedPercent === null ? '' : '<div class="admin-meter" role="meter" aria-label="Storage used" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $diskUsedPercent . '"><span style="width: ' . $diskUsedPercent . '%"></span></div>') ?>
                        <?php echo $statRow('Server load', $systemLoad) ?>
                        <?php echo $statRow('Uptime', $uptime) ?>
                    </dl>
                </section>
                <section class="card admin-card" aria-labelledby="runtime-title">
                    <h2 id="runtime-title"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6l-6 6 6 6 M16 6l6 6-6 6"/></svg>Runtime details</h2>
                    <dl class="admin-stats">
                        <?php echo $statRow('PHP', phpversion()) ?>
                        <?php echo $statRow('MySQL', $mysqlVer) ?>
                        <?php echo $statRow('Used memory', formatBytes(memory_get_usage())) ?>
                        <?php echo $statRow('Running as', $runtimeUser) ?>
                    </dl>
                </section>
                <section class="card admin-card admin-card--wide" aria-labelledby="service-title">
                    <h2 id="service-title"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 20V10 M12 20V4 M19 20v-7"/></svg>Service stats</h2>
                    <dl class="admin-stats">
                        <?php echo $statRow('Clips', number_format($count)) ?>
                        <?php echo $statRow('Redis items', (string) getTotal()) ?>
                        <?php echo $statRow('Database rows (estimate)', number_format($totalLines)) ?>
                    </dl>
                </section>
                <section class="card admin-card admin-card--wide" aria-labelledby="status-title">
                    <h2 id="status-title"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>Service status</h2>
                    <dl class="admin-stats">
                        <?php echo $statRow('OS', PHP_OS) ?>
                        <?php echo $statRow('OS version', (string) $osinfo['version']) ?>
                        <?php echo $statRow('Kernel', $kernel) ?>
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
                <?php if (($_ENV['AUTH_TYPE'] ?? 'account') === 'account') : ?>
                    <button type="submit" form="logout-form" class="button">Log out</button>
                <?php endif; ?>
            </div>
        </main>
    <?php endif; ?>
</body>

</html>
