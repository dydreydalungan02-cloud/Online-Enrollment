
<?php
session_start();

require_once('logcheck.php');
require_once('includes/conn.php');

/* ================================================
   CHECK REQUEST METHOD
================================================ */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: userreg.php");
    exit();
}

/* ================================================
   VALIDATE CSRF TOKEN
================================================ */

if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    header("Location: userreg.php?error=invalid_request");
    exit();
}

/* ================================================
   VALIDATE STUDENT ID
================================================ */

if (
    !isset($_POST['accid']) ||
    !is_string($_POST['accid']) ||
    !ctype_digit($_POST['accid'])
) {
    header("Location: userreg.php?error=invalid_id");
    exit();
}

$studentID = (int) $_POST['accid'];

if ($studentID <= 0) {
    header("Location: userreg.php?error=invalid_id");
    exit();
}

/* ================================================
   START DATABASE TRANSACTION
================================================ */

if (!mysqli_begin_transaction($conn)) {
    header("Location: userreg.php?error=1");
    exit();
}

try {

    /* ============================================
       FIND CONNECTED ACCOUNT
    ============================================ */

    $stmt = mysqli_prepare(
        $conn,
        "SELECT accountID FROM studenttbl WHERE ID = ? LIMIT 1"
    );

    if (!$stmt) {
        throw new Exception("Unable to prepare student query.");
    }

    mysqli_stmt_bind_param($stmt, "i", $studentID);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Unable to retrieve student.");
    }

    mysqli_stmt_bind_result($stmt, $accountID);

    if (!mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Student not found.");
    }

    mysqli_stmt_close($stmt);

    /* ============================================
       DELETE STUDENT PROFILE
    ============================================ */

    $deleteStudent = mysqli_prepare(
        $conn,
        "DELETE FROM studenttbl WHERE ID = ?"
    );

    if (!$deleteStudent) {
        throw new Exception("Unable to prepare student deletion.");
    }

    mysqli_stmt_bind_param($deleteStudent, "i", $studentID);

    if (
        !mysqli_stmt_execute($deleteStudent) ||
        mysqli_stmt_affected_rows($deleteStudent) !== 1
    ) {
        mysqli_stmt_close($deleteStudent);
        throw new Exception("Unable to delete student profile.");
    }

    mysqli_stmt_close($deleteStudent);

    /* ============================================
       CHECK REMAINING STUDENT PROFILES
    ============================================ */

    if ($accountID !== null && $accountID !== '') {

        $checkAccount = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) FROM studenttbl WHERE accountID = ?"
        );

        if (!$checkAccount) {
            throw new Exception("Unable to check account profiles.");
        }

        // accountID is VARCHAR in your database.
        $accountID = (string) $accountID;

        mysqli_stmt_bind_param($checkAccount, "s", $accountID);

        if (!mysqli_stmt_execute($checkAccount)) {
            mysqli_stmt_close($checkAccount);
            throw new Exception("Unable to check remaining profiles.");
        }

        mysqli_stmt_bind_result($checkAccount, $remainingProfiles);
        mysqli_stmt_fetch($checkAccount);
        mysqli_stmt_close($checkAccount);

        /* ========================================
           DELETE LOGIN ACCOUNT IF UNUSED
        ======================================== */

        if ((int) $remainingProfiles === 0) {

            $deleteAccount = mysqli_prepare(
                $conn,
                "DELETE FROM usertbl WHERE ID = ?"
            );

            if (!$deleteAccount) {
                throw new Exception("Unable to prepare account deletion.");
            }

            mysqli_stmt_bind_param($deleteAccount, "i", $accountID);

            if (!mysqli_stmt_execute($deleteAccount)) {
                mysqli_stmt_close($deleteAccount);
                throw new Exception("Unable to delete login account.");
            }

            mysqli_stmt_close($deleteAccount);
        }
    }

    /* ============================================
       COMMIT TRANSACTION
    ============================================ */

    if (!mysqli_commit($conn)) {
        throw new Exception("Unable to commit deletion.");
    }

    // Generate a new CSRF token.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    header("Location: userreg.php?deleted=1");
    exit();

} catch (Exception $e) {

    mysqli_rollback($conn);

    error_log("Student deletion error: " . $e->getMessage());

    if (strpos($e->getMessage(), "Student not found") !== false) {
        header("Location: userreg.php?error=notfound");
    } else {
        header("Location: userreg.php?error=1");
    }

    exit();
}
?>
