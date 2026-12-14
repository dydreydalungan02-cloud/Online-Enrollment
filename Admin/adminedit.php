
<?php
session_start();

include('includes/conn.php');
include('logcheck.php');

$message = "";
$messageType = "";

$username = "";


/* ================================================
   GET ADMINISTRATOR ACCOUNT
================================================ */

$getQuery = mysqli_query(
    $conn,
    "SELECT ID, username, password, fullname, user_type
     FROM usertbl
     WHERE user_type = 'admin'
     LIMIT 1"
);

if (!$getQuery) {
    die("Error retrieving administrator account.");
}

$rowFetch = mysqli_fetch_assoc($getQuery);

if (!$rowFetch) {
    die("Administrator account not found.");
}

$adminID = (int)$rowFetch['ID'];
$username = $rowFetch['username'];


/* ================================================
   PROCESS ACCOUNT UPDATE
================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    /* ============================================
       VALIDATION
    ============================================ */

    if ($username === '' || $password === '' || $confirmPassword === '') {

        $message = "Please complete all fields.";
        $messageType = "error";

    } elseif (strlen($username) > 50) {

        $message = "Username must not exceed 50 characters.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } elseif (
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9!@#$%^&*(),.?":{}|<>]/', $password)
    ) {

        $message = "Password must contain uppercase, lowercase, and at least one number or special character.";
        $messageType = "error";

    } elseif ($password !== $confirmPassword) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        /* ========================================
           CHECK IF USERNAME IS ALREADY USED
        ======================================== */

        $checkSQL = "
            SELECT ID
            FROM usertbl
            WHERE username = ?
            AND ID != ?
            LIMIT 1
        ";

        $checkStmt = mysqli_prepare($conn, $checkSQL);

        if (!$checkStmt) {

            $message = "Unable to validate username. Please try again.";
            $messageType = "error";

            error_log(mysqli_error($conn));

        } else {

            mysqli_stmt_bind_param(
                $checkStmt,
                "si",
                $username,
                $adminID
            );

            mysqli_stmt_execute($checkStmt);
            mysqli_stmt_store_result($checkStmt);

            $usernameExists = mysqli_stmt_num_rows($checkStmt) > 0;

            mysqli_stmt_close($checkStmt);


            if ($usernameExists) {

                $message = "Username is already being used by another account.";
                $messageType = "error";

            } else {

                /* =================================
                   HASH NEW PASSWORD
                ================================= */

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


                /* =================================
                   UPDATE ADMINISTRATOR ACCOUNT
                ================================= */

                $updateSQL = "
                    UPDATE usertbl
                    SET username = ?, password = ?
                    WHERE ID = ?
                    AND user_type = 'admin'
                ";

                $updateStmt = mysqli_prepare($conn, $updateSQL);

                if ($updateStmt) {

                    mysqli_stmt_bind_param(
                        $updateStmt,
                        "ssi",
                        $username,
                        $hashedPassword,
                        $adminID
                    );

                    if (mysqli_stmt_execute($updateStmt)) {

                        mysqli_stmt_close($updateStmt);

                        header("Location: adminedit.php?status=success");
                        exit();

                    } else {

                        $message = "Unable to update administrator account.";
                        $messageType = "error";

                        error_log(mysqli_stmt_error($updateStmt));

                        mysqli_stmt_close($updateStmt);
                    }

                } else {

                    $message = "Unable to prepare account update.";
                    $messageType = "error";

                    error_log(mysqli_error($conn));
                }
            }
        }
    }
}


/* ================================================
   SUCCESS MESSAGE AFTER REDIRECT
================================================ */

if (isset($_GET['status']) && $_GET['status'] === 'success') {

    $message = "Administrator account successfully updated.";
    $messageType = "success";
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account Settings | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=12">

    <style>
        .account-settings-container {
            max-width: 850px;
            margin: 0 auto;
        }

        .account-settings-card {
            background: #FFFFFF;
            border: 1px solid #E4EAF2;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 4px 18px rgba(16, 40, 75, 0.04);
        }

        .settings-card-heading {
            padding-bottom: 22px;
            margin-bottom: 25px;
            border-bottom: 1px solid #E8EDF4;
        }

        .settings-card-heading h2 {
            color: #10284B;
            font-family: Georgia, serif;
            font-size: 22px;
            margin: 0 0 8px;
        }

        .settings-card-heading p {
            color: #718096;
            font-size: 13px;
            margin: 0;
            line-height: 1.6;
        }

        .settings-form-group {
            margin-bottom: 22px;
        }

        .settings-form-group label {
            display: block;
            color: #26364A;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .settings-form-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 13px 15px;
            border: 1px solid #DCE3EC;
            border-radius: 7px;
            background: #FBFCFE;
            color: #26364A;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .settings-form-group input:focus {
            border-color: #D7AD55;
            box-shadow: 0 0 0 3px rgba(215, 173, 85, 0.13);
            background: #FFFFFF;
        }

        .settings-form-group small {
            display: block;
            color: #8491A3;
            font-size: 11px;
            margin-top: 7px;
        }

        /* PASSWORD FIELD */
        .password-input-wrapper {
            position: relative;
        }

        .password-input-wrapper input {
            padding-right: 75px;
        }

        .toggle-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #526176;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            padding: 6px;
        }

        .toggle-password:hover {
            color: #10284B;
        }

        /* PASSWORD STRENGTH */
        .password-strength {
            margin-top: 12px;
        }

        .strength-bars {
            display: flex;
            gap: 5px;
            margin-bottom: 7px;
        }

        .strength-bars span {
            height: 5px;
            flex: 1;
            border-radius: 10px;
            background: #E5EAF0;
            transition: background 0.2s;
        }

        .strength-label {
            font-size: 11px;
            color: #8491A3;
        }

        .password-guidelines {
            background: #F5F7FA;
            border: 1px solid #E7ECF2;
            border-radius: 8px;
            padding: 14px 16px;
            margin-top: 14px;
        }

        .password-guidelines strong {
            display: block;
            color: #34465D;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .password-guidelines ul {
            padding-left: 18px;
            margin: 0;
        }

        .password-guidelines li {
            color: #718096;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .password-guidelines li:last-child {
            margin-bottom: 0;
        }

        .password-match-message {
            display: block;
            font-size: 11px;
            margin-top: 7px;
        }

        .settings-notice {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .settings-notice.success {
            background: #EAF6EE;
            color: #27643B;
            border: 1px solid #CBE8D2;
        }

        .settings-notice.error {
            background: #FCEEEE;
            color: #A83232;
            border: 1px solid #F2D0D0;
        }

        .settings-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid #E8EDF4;
            margin-top: 25px;
        }

        .settings-button {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 6px;
            border: none;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .settings-button.cancel {
            background: #EEF2F7;
            color: #526176;
        }

        .settings-button.cancel:hover {
            background: #E0E6EF;
        }

        .settings-button.save {
            background: #10284B;
            color: #FFFFFF;
        }

        .settings-button.save:hover {
            background: #1B3D68;
        }

        @media (max-width: 600px) {
            .account-settings-card {
                padding: 22px 18px;
            }

            .settings-actions {
                flex-direction: column-reverse;
            }

            .settings-button {
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout" id="adminLayout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">

        <a href="adminindex.php" class="sidebar-brand">
            <div class="brand-logo">
                <img src="../assets/numberone-mark.svg" alt="NumberOne University Logo">
            </div>

            <div class="brand-text">
                <span class="brand-name">NUMBERONE</span>
                <span class="brand-university">UNIVERSITY</span>
            </div>
        </a>

        <div class="sidebar-label">ADMINISTRATION</div>

        <?php include('includes/menu1.php'); ?>

        <div class="sidebar-bottom">
            <div class="sidebar-bottom-line"></div>
            <span class="sidebar-bottom-label">THE UNIVERSITY PORTAL</span>
            <p>Excellence begins here.</p>
            <span class="sidebar-bottom-name">NumberOne University</span>
        </div>

    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- TOPBAR -->
        <header class="admin-topbar">

			<button
				type="button"
				class="mobile-menu-button"
				id="mobileMenuButton"
				aria-label="Open navigation menu"
			>
				<span></span>
				<span></span>
				<span></span>
			</button>

            <div class="topbar-heading">
                <div class="university-identity">

                    <div class="university-identity-mark">
                        <img src="../assets/numberone-mark.svg" alt="NumberOne University">
                    </div>

                    <div class="university-identity-text">
                        <span class="university-name">NUMBERONE UNIVERSITY</span>
                        <span class="university-tagline">EXCELLENCE • INTEGRITY • SERVICE</span>
                    </div>

                    <span class="university-identity-divider"></span>

                    <div class="university-current-section">
                        <span>ADMINISTRATION</span>
                        <strong>Account Settings</strong>
                    </div>

                </div>
            </div>

            <div class="admin-account">
                <div class="admin-account-info">
                    <span class="admin-account-label">SIGNED IN AS</span>
                    <strong>Administrator</strong>
                    <span class="admin-account-role">University Portal</span>
                </div>

                <div class="admin-account-avatar">
                    <span>A</span>
                    <div class="admin-account-online"></div>
                </div>
            </div>

        </header>

        <!-- PAGE CONTENT -->
        <div class="admin-content">

            <div class="page-heading">
				<div>
					<h1>Account Settings</h1>
					<p>Manage your administrator login credentials.</p>
				</div>
			</div>

            <div class="account-settings-container">

                <div class="account-settings-card">

                    <div class="settings-card-heading">
                        <h2>Administrator Account</h2>
                        <p>
                            Update your username and password to keep your
                            university administration account secure.
                        </p>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="settings-notice <?php echo $messageType; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="adminedit.php" method="POST" id="accountSettingsForm">

                        <div class="settings-form-group">
                            <label for="username">Administrator Username</label>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                value="<?php echo htmlspecialchars($rowFetch['username']); ?>"
                                placeholder="Enter administrator username"
                                required
                            >
                        </div>

                        <div class="settings-form-group">

                            <label for="password">New Password</label>

                            <div class="password-input-wrapper">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Create a new password"
                                    minlength="8"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password"
                                    onclick="togglePassword('password', this)"
                                >
                                    Show
                                </button>
                            </div>

                            <div class="password-strength">
                                <div class="strength-bars">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>

                                <span class="strength-label" id="strengthLabel">
                                    Password strength
                                </span>
                            </div>

                            <div class="password-guidelines">
                                <strong>Password requirements</strong>
                                <ul>
                                    <li>At least 8 characters</li>
                                    <li>At least one uppercase letter</li>
                                    <li>At least one lowercase letter</li>
                                    <li>At least one number or special character</li>
                                </ul>
                            </div>

                        </div>

                        <div class="settings-form-group">

                            <label for="confirm_password">Confirm New Password</label>

                            <div class="password-input-wrapper">
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    placeholder="Re-enter your new password"
                                    minlength="8"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password"
                                    onclick="togglePassword('confirm_password', this)"
                                >
                                    Show
                                </button>
                            </div>

                            <span
                                class="password-match-message"
                                id="passwordMatchMessage"
                            ></span>

                        </div>

                        <div class="settings-actions">

                            <a href="userreg.php" class="settings-button cancel">
                                Cancel
                            </a>

                            <button
                                type="submit"
                                name="register"
                                class="settings-button save"
                            >
                                Save Changes
                            </button>

                        </div>

                    </form>

                </div>

            </div>

            <footer class="admin-page-footer">
                <span>© <?php echo date('Y'); ?> NumberOne University</span>
                <span>Account Settings</span>
            </footer>

        </div>

    </main>

</div>

<script>
    // SHOW / HIDE PASSWORD
    function togglePassword(inputId, button) {
        const input = document.getElementById(inputId);

        if (input.type === "password") {
            input.type = "text";
            button.textContent = "Hide";
        } else {
            input.type = "password";
            button.textContent = "Show";
        }
    }

    // PASSWORD STRENGTH CHECKER
    const passwordInput = document.getElementById('password');
    const strengthBars = document.querySelectorAll('.strength-bars span');
    const strengthLabel = document.getElementById('strengthLabel');

    passwordInput.addEventListener('input', function () {

        const password = this.value;
        let strength = 0;

        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[0-9!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;

        const labels = [
            "Password strength",
            "Weak password",
            "Fair password",
            "Good password",
            "Strong password"
        ];

        const strengthColors = [
            "#E5EAF0",
            "#D9534F",
            "#E9A23B",
            "#D7AD55",
            "#3A9B62"
        ];

        strengthBars.forEach(function (bar, index) {
            bar.style.background = index < strength
                ? strengthColors[strength]
                : "#E5EAF0";
        });

        strengthLabel.textContent = labels[strength];
        strengthLabel.style.color = strengthColors[strength];
    });

    // CONFIRM PASSWORD CHECKER
    const confirmPasswordInput = document.getElementById('confirm_password');
    const passwordMatchMessage = document.getElementById('passwordMatchMessage');

    function checkPasswordMatch() {

        if (confirmPasswordInput.value === "") {
            passwordMatchMessage.textContent = "";
            return;
        }

        if (passwordInput.value === confirmPasswordInput.value) {
            passwordMatchMessage.textContent = "Passwords match.";
            passwordMatchMessage.style.color = "#27643B";
        } else {
            passwordMatchMessage.textContent = "Passwords do not match.";
            passwordMatchMessage.style.color = "#A83232";
        }
    }

    passwordInput.addEventListener('input', checkPasswordMatch);
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);

    // MOBILE SIDEBAR
    const adminLayout = document.getElementById('adminLayout');
    const mobileMenuButton = document.getElementById('mobileMenuButton');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function closeSidebar() {
        if (adminLayout) {
            adminLayout.classList.remove('sidebar-open');
        }

        document.body.classList.remove('menu-open');
    }

    if (mobileMenuButton && adminLayout) {
        mobileMenuButton.addEventListener('click', function () {
            adminLayout.classList.toggle('sidebar-open');
            document.body.classList.toggle('menu-open');
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    // FINAL PASSWORD VALIDATION
    document.getElementById('accountSettingsForm').addEventListener('submit', function (event) {

        if (passwordInput.value.length < 8) {
            event.preventDefault();
            alert("Password must contain at least 8 characters.");
            return;
        }

        if (passwordInput.value !== confirmPasswordInput.value) {
            event.preventDefault();
            alert("Your passwords do not match.");
            confirmPasswordInput.focus();
        }
    });
</script>

</body>
</html>
