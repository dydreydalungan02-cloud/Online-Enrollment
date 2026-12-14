
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the user is logged in.
if (($_SESSION['logcheck'] ?? 0) != 1 || ($_SESSION['user_type'] ?? '') !== 'student') {
    header("Location: ../index.php");
    exit();
}
?>
