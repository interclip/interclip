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
        <div class="card receive-card">
            <form id="inputform" name="form" action="<?php echo ROOT ?>/get" method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars(store(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
                <label for="code">Clip code</label>
                <div class="code-input">
                    <input
                        type="text"
                        name="user"
                        id="code"
                        minlength="5"
                        maxlength="5"
                        pattern="[A-Za-z0-9]{5}"
                        title="Five letters or digits"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        required
                        autofocus>
                </div>
                <button type="submit" class="button button--primary button--large">Retrieve</button>
            </form>
        </div>
    </main>

</body>

</html>
