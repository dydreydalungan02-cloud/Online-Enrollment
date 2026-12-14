
<?php
session_start();

require_once(__DIR__ . '/includes/conn.php');
require_once(__DIR__ . '/logcheck.php');

// Check student session.
if (!isset($_SESSION['userID'])) {
    header("Location: ../index.php");
    exit();
}

$getID = (int) $_SESSION['userID'];

// Escape output.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';

// Retrieve student information.
$profileStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM studenttbl WHERE accountID = ? LIMIT 1"
);

mysqli_stmt_bind_param($profileStmt, "i", $getID);
mysqli_stmt_execute($profileStmt);

$profileResult = mysqli_stmt_get_result($profileStmt);
$rows = mysqli_fetch_assoc($profileResult);

mysqli_stmt_close($profileStmt);

// Retrieve account information.
$accountStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM usertbl WHERE ID = ? LIMIT 1"
);

mysqli_stmt_bind_param($accountStmt, "i", $getID);
mysqli_stmt_execute($accountStmt);

$accountResult = mysqli_stmt_get_result($accountStmt);
$rowaccs = mysqli_fetch_assoc($accountResult);

mysqli_stmt_close($accountStmt);

// Process password change.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cpass'])) {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {

        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $oldpass = $_POST['opassword'] ?? '';
        $newpass = $_POST['password'] ?? '';
        $confirmPass = $_POST['password2'] ?? '';

        if ($oldpass === '' || $newpass === '' || $confirmPass === '') {

            $message = "Please complete all password fields.";
            $messageType = "error";

        } elseif ($newpass !== $confirmPass) {

            $message = "The new passwords do not match.";
            $messageType = "error";

        } elseif (strlen($newpass) < 8) {

            $message = "Your new password must contain at least 8 characters.";
            $messageType = "error";

        } elseif ($oldpass === $newpass) {

            $message = "Your new password must be different from your old password.";
            $messageType = "error";

        } else {

            // Verify current password.
            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT password FROM usertbl WHERE ID = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($checkStmt, "i", $getID);
            mysqli_stmt_execute($checkStmt);

            $checkResult = mysqli_stmt_get_result($checkStmt);
            $account = mysqli_fetch_assoc($checkResult);

            mysqli_stmt_close($checkStmt);

            if (!$account || !hash_equals((string)$account['password'], $oldpass)) {

                $message = "Your current password is incorrect. Please try again.";
                $messageType = "error";

            } else {

                /*
                 * The existing enrollment system uses plaintext passwords.
                 * Keep the same storage format for compatibility with its
                 * current login system.
                 */

                $updateStmt = mysqli_prepare(
                    $conn,
                    "UPDATE usertbl SET password = ? WHERE ID = ?"
                );

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "si",
                    $newpass,
                    $getID
                );

                if (mysqli_stmt_execute($updateStmt)) {

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $_SESSION['password_success'] =
                        "Your password has been successfully updated.";

                    mysqli_stmt_close($updateStmt);

                    header("Location: studentprofile.php");
                    exit();

                } else {

                    $message = "Unable to update your password. Please try again.";
                    $messageType = "error";

                }

                mysqli_stmt_close($updateStmt);
            }
        }
    }
}

// Display success message after redirect.
if (isset($_SESSION['password_success'])) {
    $message = $_SESSION['password_success'];
    $messageType = "success";

    unset($_SESSION['password_success']);
}

$studentName = '';

if ($rows) {
    $studentName = trim(
        $rows['fname'] . ' ' .
        (!empty($rows['minitial']) ? $rows['minitial'] . '. ' : '') .
        $rows['lname']
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account Security | NumberOne University</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="student-shell.css?v=2">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #F3F6FB;
            color: #26364A;
            font-family: Arial, sans-serif;
        }

        /* MAIN CONTENT */

        .page-container {
            width: 100%;
            max-width: 1100px;
            margin: 0 auto;
            padding: 45px 25px;
            min-height: 65vh;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        .page-eyebrow {
            color: #B58A37;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .page-heading h1 {
            margin: 9px 0;
            color: #10284B;
            font-family: Georgia, serif;
            font-size: 30px;
        }

        .page-heading p {
            margin: 0;
            color: #64748B;
            font-size: 14px;
            line-height: 1.6;
        }

        /* PASSWORD CARD */

        .security-card {
            max-width: 700px;
            background: #FFFFFF;
            border: 1px solid #E1E7F0;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(16,40,75,.05);
            overflow: hidden;
        }

        .security-card-header {
            padding: 22px 28px;
            background: #10284B;
            color: #FFFFFF;
        }

        .security-card-header h2 {
            margin: 0 0 6px;
            font-family: Georgia, serif;
            font-size: 20px;
        }

        .security-card-header p {
            margin: 0;
            color: #DCE5F1;
            font-size: 12px;
            line-height: 1.6;
        }

        .security-card-body {
            padding: 30px;
        }

        .student-account-info {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 25px;
            padding: 16px;
            background: #F3F6FB;
            border-left: 3px solid #D7AD55;
            border-radius: 4px;
        }

        .student-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #10284B;
            color: #E8C778;
            font-family: Georgia, serif;
            font-size: 19px;
            font-weight: bold;
        }

        .student-account-info strong {
            display: block;
            color: #10284B;
            font-size: 13px;
        }

        .student-account-info span {
            display: block;
            margin-top: 5px;
            color: #64748B;
            font-size: 11px;
        }

        /* FORM */

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #26364A;
            font-size: 13px;
            font-weight: bold;
        }

        .password-input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            height: 47px;
            padding: 0 75px 0 14px;
            border: 1px solid #D5DEE9;
            border-radius: 5px;
            outline: none;
            background: #FFFFFF;
            color: #26364A;
            font-size: 13px;
            transition: .2s ease;
        }

        .form-group input:focus {
            border-color: #B58A37;
            box-shadow: 0 0 0 3px rgba(215,173,85,.12);
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 13px;
            transform: translateY(-50%);
            padding: 5px;
            border: none;
            background: transparent;
            color: #64748B;
            font-size: 11px;
            font-weight: bold;
            cursor: pointer;
        }

        .password-hint {
            margin-top: 7px;
            color: #8491A3;
            font-size: 11px;
        }

        /* ALERT */

        .alert {
            margin-bottom: 22px;
            padding: 13px 15px;
            border-radius: 5px;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-success {
            background: #EAF6EF;
            border: 1px solid #B9E0C7;
            color: #27633D;
        }

        .alert-error {
            background: #FFF0F0;
            border: 1px solid #F0C4C4;
            color: #A83232;
        }

        /* FORM BUTTONS */

        .form-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 30px;
            padding-top: 23px;
            border-top: 1px solid #E8EDF3;
        }

        .btn {
            min-height: 43px;
            padding: 0 22px;
            border: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s ease;
        }

        .btn-primary {
            background: #10284B;
            color: #FFFFFF;
        }

        .btn-primary:hover {
            background: #1B3D69;
        }

        .btn-secondary {
            background: #EAF0F7;
            color: #26364A;
        }

        .btn-secondary:hover {
            background: #DCE5F1;
        }

        /* FOOTER */

        .student-footer {
            padding: 24px 20px;
            background: #FFFFFF;
            border-top: 1px solid #E1E7F0;
            text-align: center;
        }

        .student-footer p {
            margin: 15px 0 0;
            color: #8491A3;
            font-size: 11px;
        }

        /* RESPONSIVE */

        @media (max-width: 650px) {

            .student-header {
                padding: 14px 18px;
            }

            .student-brand img {
                width: 43px;
                height: 43px;
            }

            .student-brand-name {
                font-size: 16px;
            }

            .student-header-label {
                display: none;
            }

            .student-navigation {
                padding: 0 10px;
                overflow-x: auto;
            }

            .student-nav-list {
                width: max-content;
            }

            .student-nav-list a {
                padding: 15px 12px;
                font-size: 11px;
            }

            .page-container {
                padding: 30px 16px;
            }

            .page-heading h1 {
                font-size: 25px;
            }

            .security-card-body {
                padding: 20px 16px;
            }

            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .btn {
                width: 100%;
            }

        }

    </style>

<link rel="stylesheet" href="student-ui.css?v=3">
</head>

<body class="student-ui legacy-student">

<!-- SHARED STUDENT HEADER AND NAVIGATION -->
<?php include(__DIR__ . '/includes/header.php'); ?>

    <!-- MAIN CONTENT -->
    <main class="page-container">

        <div class="page-heading">

            <span class="page-eyebrow">
                STUDENT ACCOUNT
            </span>

            <h1>Account Security</h1>

            <p>
                Manage your account password and keep your student
                portal access secure.
            </p>

        </div>


        <section class="security-card">

            <div class="security-card-header">

                <h2>Change Password</h2>

                <p>
                    Update your password regularly to help protect
                    your university account.
                </p>

            </div>


            <div class="security-card-body">

                <!-- STUDENT INFORMATION -->
                <div class="student-account-info">

                    <div class="student-avatar">
                        <?php
                        echo !empty($studentName)
                            ? e(strtoupper(substr($studentName, 0, 1)))
                            : 'S';
                        ?>
                    </div>

                    <div>

                        <strong>
                            <?php echo e($studentName ?: 'Student Account'); ?>
                        </strong>

                        <span>
                            NumberOne University Student
                        </span>

                    </div>

                </div>


                <!-- ALERT MESSAGE -->
                <?php if ($message !== ''): ?>

                    <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                        <?php echo e($message); ?>
                    </div>

                <?php endif; ?>


                <!-- PASSWORD FORM -->
                <form method="POST" action="studentprofile.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo e($_SESSION['csrf_token']); ?>"
                    >


                    <div class="form-group">

                        <label for="opassword">
                            Current Password
                        </label>

                        <div class="password-input-wrapper">

                            <input
                                type="password"
                                id="opassword"
                                name="opassword"
                                placeholder="Enter your current password"
                                required
                                autocomplete="current-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('opassword', this)"
                            >
                                SHOW
                            </button>

                        </div>

                    </div>


                    <div class="form-group">

                        <label for="password">
                            New Password
                        </label>

                        <div class="password-input-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your new password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('password', this)"
                            >
                                SHOW
                            </button>

                        </div>

                        <div class="password-hint">
                            Your new password must contain at least 8 characters.
                        </div>

                    </div>


                    <div class="form-group">

                        <label for="password2">
                            Confirm New Password
                        </label>

                        <div class="password-input-wrapper">

                            <input
                                type="password"
                                id="password2"
                                name="password2"
                                placeholder="Re-enter your new password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('password2', this)"
                            >
                                SHOW
                            </button>

                        </div>

                    </div>


                    <div class="form-actions">

                        <button
                            type="submit"
                            name="cpass"
                            value="1"
                            class="btn btn-primary"
                        >
                            Update Password
                        </button>

                        <button
                            type="reset"
                            class="btn btn-secondary"
                        >
                            Clear Fields
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
<?php include __DIR__.'/includes/footer.php'; ?>


    <script>

        function togglePassword(inputId, button) {

            const passwordInput = document.getElementById(inputId);

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                button.textContent = 'HIDE';
            } else {
                passwordInput.type = 'password';
                button.textContent = 'SHOW';
            }

        }

    </script>
<script src="student-shell.js"></script>
</body>
</html>
