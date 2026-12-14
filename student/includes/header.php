
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

if (!isset($conn)) {
    require_once __DIR__ . '/conn.php';
}

/*
|--------------------------------------------------------------------------
| GET STUDENT'S FULL NAME
|--------------------------------------------------------------------------
*/

$studentDisplayName = 'Student';

if (!empty($_SESSION['userID'])) {

    $accountID = (int) $_SESSION['userID'];

    $nameStmt = mysqli_prepare(
        $conn,
        "SELECT fname, minitial, lname
         FROM studenttbl
         WHERE accountID = ?
         LIMIT 1"
    );

    if ($nameStmt) {

        mysqli_stmt_bind_param($nameStmt, "i", $accountID);
        mysqli_stmt_execute($nameStmt);

        $nameResult = mysqli_stmt_get_result($nameStmt);
        $studentData = mysqli_fetch_assoc($nameResult);

        if ($studentData) {

            $studentDisplayName = trim(
                $studentData['fname'] . ' ' .
                (
                    !empty($studentData['minitial'])
                    ? $studentData['minitial'] . '. '
                    : ''
                ) .
                $studentData['lname']
            );

        }

        mysqli_stmt_close($nameStmt);
    }
}

/*
|--------------------------------------------------------------------------
| STUDENT INITIAL
|--------------------------------------------------------------------------
*/

$studentInitial = !empty($studentDisplayName)
    ? strtoupper(substr($studentDisplayName, 0, 1))
    : 'S';

?>

<!-- STUDENT PORTAL HEADER -->
<header class="student-shell-header">

    <div class="student-shell-header-inner">

        <!-- UNIVERSITY BRAND -->
        <a href="studentindex.php" class="student-shell-brand">

            <img
                src="../assets/numberone-mark.svg"
                alt="NumberOne University Logo"
            >

            <span class="student-shell-brand-text">

                <strong>NUMBERONE</strong>

                <small>UNIVERSITY</small>

            </span>

        </a>


        <!-- MOBILE NAVIGATION TOGGLE -->
        <button
            type="button"
            class="student-shell-toggle"
            id="studentShellToggle"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="studentShellNavigation"
        >

            <span></span>
            <span></span>
            <span></span>

        </button>


        <!-- MAIN NAVIGATION -->
        <nav
            class="student-shell-navigation"
            id="studentShellNavigation"
        >

            <a
                href="studentindex.php"
                class="<?php echo $currentPage === 'studentindex.php' ? 'active' : ''; ?>"
            >
                Dashboard
            </a>

            <a
                href="studentprofile.php"
                class="<?php echo $currentPage === 'studentprofile.php' ? 'active' : ''; ?>"
            >
                My Profile
            </a>

            <a
                href="enroll.php"
                class="<?php echo in_array($currentPage, ['enroll.php', 'showsubs.php']) ? 'active' : ''; ?>"
            >
                Enrollment
            </a>

            <a href="enrollment_details.php" class="<?= $currentPage === 'enrollment_details.php' ? 'active' : '' ?>">Records</a>
            <a href="changepass.php" class="<?= $currentPage === 'changepass.php' ? 'active' : '' ?>">Password</a>
            <a
                href="includes/logout.php"
                class="student-shell-logout"
            >
                Log Out
            </a>

        </nav>


        <!-- STUDENT ACCOUNT -->
        <div class="student-shell-account">

            <div class="student-shell-avatar">
                <?php echo htmlspecialchars($studentInitial, ENT_QUOTES, 'UTF-8'); ?>
            </div>

            <div class="student-shell-account-info">

                <strong>
                    <?php echo htmlspecialchars($studentDisplayName, ENT_QUOTES, 'UTF-8'); ?>
                </strong>

                <small>Student Account</small>

            </div>

        </div>

    </div>

</header>
