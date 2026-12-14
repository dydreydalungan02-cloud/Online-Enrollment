
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

/* ================================================
   CHECK REQUEST METHOD
================================================ */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: subjectreg.php");
    exit();
}

/* ================================================
   CHECK CSRF TOKEN
================================================ */

if (
    !isset($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header("Location: subjectreg.php?status=invalid");
    exit();
}

/* ================================================
   VALIDATE SUBJECT ID
================================================ */

$subjectID = filter_var(
    $_POST['accid'] ?? null,
    FILTER_VALIDATE_INT
);

if ($subjectID === false || $subjectID === null || $subjectID <= 0) {
    header("Location: subjectreg.php?status=invalid");
    exit();
}

/* ================================================
   DELETE SUBJECT
================================================ */

$deleteQuery = mysqli_prepare(
    $conn,
    "DELETE FROM subjecttbl WHERE ID = ?"
);

if (!$deleteQuery) {
    header("Location: subjectreg.php?status=error");
    exit();
}

mysqli_stmt_bind_param($deleteQuery, "i", $subjectID);

if (mysqli_stmt_execute($deleteQuery)) {

    if (mysqli_stmt_affected_rows($deleteQuery) > 0) {
        mysqli_stmt_close($deleteQuery);
        header("Location: subjectreg.php?status=deleted");
        exit();
    } else {
        mysqli_stmt_close($deleteQuery);
        header("Location: subjectreg.php?status=notfound");
        exit();
    }

} else {
    mysqli_stmt_close($deleteQuery);
    header("Location: subjectreg.php?status=error");
    exit();
}
?>
