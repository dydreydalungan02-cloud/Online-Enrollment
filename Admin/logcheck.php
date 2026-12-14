<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['logcheck']) ||
    $_SESSION['logcheck'] != 1 ||
    !isset($_SESSION['user_type']) ||
    !in_array($_SESSION['user_type'], ['admin', 'admins'], true)
) {
    header("Location: ../index.php");
    exit();
}

?>
