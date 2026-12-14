
<?php
session_start();
include('conn.php');

if (isset($_POST['submit'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT ID, username, password, fullname, user_type
         FROM usertbl
         WHERE username = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log("Login preparation failed: " . mysqli_error($conn));
        $login_error = "Unable to process your login. Please try again.";

    } else {

        mysqli_stmt_bind_param($stmt, "s", $username);

        if (!mysqli_stmt_execute($stmt)) {

            error_log("Login execution failed: " . mysqli_stmt_error($stmt));
            $login_error = "Unable to process your login. Please try again.";

        } else {

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            $validPassword = false;

            if ($user) {

                $storedPassword = $user['password'];

                // Check whether the stored password is already hashed.
                $passwordInfo = password_get_info($storedPassword);

                if ($passwordInfo['algo'] !== null) {

                    // Verify an existing hashed password.
                    $validPassword = password_verify(
                        $password,
                        $storedPassword
                    );

                } else {

                    // Support existing plain-text passwords.
                    $validPassword = hash_equals(
                        $storedPassword,
                        $password
                    );

                    // Automatically upgrade plain-text passwords.
                    if ($validPassword) {

                        $newHash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $updateStmt = mysqli_prepare(
                            $conn,
                            "UPDATE usertbl SET password = ? WHERE ID = ?"
                        );

                        if ($updateStmt) {

                            mysqli_stmt_bind_param(
                                $updateStmt,
                                "si",
                                $newHash,
                                $user['ID']
                            );

                            if (!mysqli_stmt_execute($updateStmt)) {
                                error_log(
                                    "Password upgrade failed: " .
                                    mysqli_stmt_error($updateStmt)
                                );
                            }

                            mysqli_stmt_close($updateStmt);
                        }
                    }
                }
            }

            if (!$user || !$validPassword) {

                $login_error = "Incorrect username or password.";

            } else {

                session_regenerate_id(true);

                $accountType = strtolower(trim($user['user_type']));

                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['logcheck'] = 1;
                $_SESSION['userID'] = $user['ID'];

                // Keep both session variables for compatibility.
                $_SESSION['type'] = $accountType;
                $_SESSION['user_type'] = $accountType;

                if ($accountType === 'admins' || $accountType === 'admin') {

                    mysqli_stmt_close($stmt);

                    header("Location: Admin/adminindex.php");
                    exit();

                } elseif ($accountType === 'registrar') {
                    header('Location: registrar/index.php');
                    exit();
                } elseif ($accountType === 'student') {

                    $_SESSION['userID'] = $user['ID'];

                    mysqli_stmt_close($stmt);

                    header("Location: student/studentindex.php");
                    exit();

                } else {

                    // Do not allow unknown account types to log in.
                    $_SESSION = [];
                    session_destroy();

                    $login_error = "This account does not have a valid access role.";
                }
            }
        }

        mysqli_stmt_close($stmt);
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | NumberOne University</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="nou-login">

<div class="login-container">

    <div class="login-brand">

        <div class="university-logo">
            <img src="assets/numberone-mark.svg"
                 alt="NumberOne University Logo">
        </div>

        <div class="brand-content">
            <span class="brand-subtitle">WELCOME TO</span>

            <h1>
                NUMBERONE<br>
                UNIVERSITY
            </h1>

            <div class="gold-line"></div>

            <p>
                Learn with purpose.<br>
                Lead with confidence.
            </p>
        </div>

        <div class="brand-footer">
            EXCELLENCE • INTEGRITY • SERVICE
        </div>

    </div>


    <div class="login-section">

        <div class="login-card">

            <div class="mobile-logo">
                <img src="assets/numberone-mark.svg"
                     alt="University Logo">
                <span>NUMBERONE UNIVERSITY</span>
            </div>

            <span class="section-label">
                STUDENT & ADMIN PORTAL
            </span>

            <h2>Welcome back.</h2>

            <p class="login-description">
                Sign in to access your university account.
            </p>


            <?php if (!empty($login_error)): ?>

                <div class="login-error">
                    <?php
                    echo htmlspecialchars(
                        $login_error,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <div class="form-group">

                    <label for="username">
                        Username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        autocomplete="username"
                    >

                </div>


                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                </div>


                <button type="submit" name="submit" value="1"
                        class="login-button">

                    <span>Sign In to Your Account</span>
                    <span class="button-arrow">→</span>

                </button>

            </form>


            <div class="login-security">

                <span class="security-dot"></span>

                Authorized University Account Access

            </div>

        </div>


        <div class="copyright">
            © <?php echo date('Y'); ?> NumberOne University.
            All Rights Reserved.
        </div>

    </div>

</div>

</body>
</html>
