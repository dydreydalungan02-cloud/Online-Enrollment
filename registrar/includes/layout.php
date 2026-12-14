<?php
function registrar_page($title) {
    $current = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($title) ?> | NumberOne University</title><link rel="stylesheet" href="../shared/portal.css"><link rel="stylesheet" href="css/registrar.css"></head>
<body class="registrar-body"><aside class="reg-sidebar"><a class="reg-brand" href="index.php"><img src="../assets/numberone-mark.svg" alt=""><span>NumberOne University<small>REGISTRAR PORTAL</small></span></a><nav aria-label="Registrar navigation"><small>MAIN MENU</small><a class="<?= $current !== 'setup.php' ? 'active' : '' ?>" href="index.php">▦ &nbsp; Dashboard &amp; Applications</a><a class="<?= $current === 'setup.php' ? 'active' : '' ?>" href="setup.php">▤ &nbsp; Academic Setup</a><a href="../student/includes/logout.php">↪ &nbsp; Sign out</a></nav></aside><div class="reg-shell"><header class="reg-header"><strong>Office of the Registrar</strong><span>Registrar Portal</span></header><main class="reg-main"><h1><?= h($title) ?></h1>
<?php }
function registrar_endpage() { ?>
</main><footer class="reg-footer"><div><strong>NumberOne University</strong><br>School Enrollment Management System · Registrar Portal</div><span>© <?= date('Y') ?> NumberOne University. All rights reserved.</span></footer></div></body></html>
<?php }
