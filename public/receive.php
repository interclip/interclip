<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include_once "includes/header.php";
    ?>
    <title>Receive link | Interclip</title>

    <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/receive.css?v=<?php echo filemtime(ROOT_DIR . '/css/receive.css'); ?>">
</head>

<body>
    <a class="skip-link" href="#maincontent">Skip to main</a>

    <?php
    require_once "includes/anti-csrf.php";
    store();
    include "includes/menu.php";
    ?>
    <main id="maincontent" class="page rise">
        <div class="page-intro">
            <h1>Receive a clip</h1>
            <p>Type or paste the 5-character code.</p>
        </div>
        <?php include "includes/components/html/receive-form.php"; ?>
    </main>

</body>

</html>
