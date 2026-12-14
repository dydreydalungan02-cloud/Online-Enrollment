
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

/* ================================================
   GENERATE CSRF TOKEN
================================================ */

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ================================================
   HELPER FUNCTION
================================================ */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ================================================
   RETRIEVE STUDENT RECORDS
================================================ */

$sql = "
    SELECT
        s.ID AS student_id,
        s.accountID,
        s.studnum,
        s.fname,
        s.minitial,
        s.lname,
        s.course,
        s.yearlvl,
        s.emailaddress,
        s.contact,
        u.username
    FROM studenttbl s
    LEFT JOIN usertbl u ON s.accountID = u.ID
    ORDER BY s.lname ASC, s.fname ASC
";

$getusers = mysqli_query($conn, $sql);

if (!$getusers) {
    die("Unable to retrieve registered students: " . mysqli_error($conn));
}

$totalUsers = mysqli_num_rows($getusers);

/* ================================================
   COUNT ACADEMIC PROGRAMS
================================================ */

$courseQuery = mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT course) AS total_courses
     FROM studenttbl
     WHERE course IS NOT NULL AND course <> ''"
);

if (!$courseQuery) {
    die("Unable to retrieve academic programs: " . mysqli_error($conn));
}

$courseData = mysqli_fetch_assoc($courseQuery);
$totalCourses = $courseData['total_courses'] ?? 0;

/* ================================================
   COUNT LINKED ACCOUNTS
================================================ */

$accountQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS linked_accounts
     FROM studenttbl s
     INNER JOIN usertbl u ON s.accountID = u.ID"
);

if (!$accountQuery) {
    die("Unable to retrieve linked accounts: " . mysqli_error($conn));
}

$accountData = mysqli_fetch_assoc($accountQuery);
$linkedAccounts = $accountData['linked_accounts'] ?? 0;

/* ================================================
   DELETION STATUS
================================================ */

$deleted = isset($_GET['deleted']) && $_GET['deleted'] === '1';

$error = isset($_GET['error']) && is_string($_GET['error'])
    ? $_GET['error']
    : '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Management | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=10">

    <style>
        /* ================================================
           STUDENT ACTION BUTTONS
        ================================================ */

        .student-action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .student-action-buttons form {
            margin: 0;
            padding: 0;
        }

        .student-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 12px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: 0.2s ease;
            white-space: nowrap;
        }

        /* VIEW BUTTON */

        .view-btn {
            background: #EAF0F8;
            color: #10284B;
            border-color: #D5DFEC;
        }

        .view-btn:hover {
            background: #DCE6F2;
        }

        /* EDIT BUTTON */

        .edit-btn {
            background: #FFF5DF;
            color: #8A641E;
            border-color: #EAD49F;
        }

        .edit-btn:hover {
            background: #F9EAC7;
        }

        /* DELETE BUTTON */

        .delete-btn {
            background: #FDECEC;
            color: #B52E2E;
            border-color: #F3CCCC;
        }

        .delete-btn:hover {
            background: #F8DADA;
        }

        /* ACTION COLUMN */

        .user-directory-table th:last-child,
        .user-directory-table td:last-child {
            min-width: 190px;
        }

        /* MOBILE ACTION BUTTONS */

        @media screen and (max-width: 760px) {
            .student-action-buttons {
                min-width: 190px;
            }
        }
    </style>

</head>

<body>

<div class="admin-layout" id="adminLayout">

    <!-- MOBILE MENU BUTTON -->
    <button
        type="button"
        class="mobile-menu-button"
        id="mobileMenuButton"
        aria-label="Open navigation menu"
        aria-controls="adminSidebar"
        aria-expanded="false"
    >
        <span></span>
        <span></span>
        <span></span>
    </button>


    <!-- SIDEBAR OVERLAY -->
    <button
        type="button"
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-label="Close navigation menu"
        tabindex="-1"
    ></button>


    <!-- SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">

        <a href="adminindex.php" class="sidebar-brand">

            <div class="brand-logo">
                <img
                    src="../assets/numberone-mark.svg"
                    alt="NumberOne University Logo"
                >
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

            <span class="sidebar-bottom-label">
                THE UNIVERSITY PORTAL
            </span>

            <p>Excellence begins here.</p>

            <span class="sidebar-bottom-name">
                NumberOne University
            </span>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- TOPBAR -->
        <header class="admin-topbar">

            <div class="topbar-heading">

                <div class="university-identity">

                    <div class="university-identity-mark">
                        <img
                            src="../assets/numberone-mark.svg"
                            alt="NumberOne University"
                        >
                    </div>

                    <div class="university-identity-text">

                        <span class="university-name">
                            NUMBERONE UNIVERSITY
                        </span>

                        <span class="university-tagline">
                            EXCELLENCE • INTEGRITY • SERVICE
                        </span>

                    </div>

                    <span class="university-identity-divider"></span>

                    <div class="university-current-section">
                        <span>ADMINISTRATION</span>
                        <strong>Student Management</strong>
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
        <section class="user-management-content">

            <!-- PAGE INTRO -->
            <div class="user-page-heading">

                <div>

                    <span class="user-eyebrow">
                        UNIVERSITY RECORDS
                    </span>

                    <h2>Student Directory</h2>

                </div>

                <div class="user-page-actions">

                    <a href="adminedit.php" class="user-outline-button">
                        Edit Admin Details
                    </a>

                    <a href="addnewuser.php" class="user-add-button">
                        <span class="add-symbol">+</span>
                        Add New Student
                    </a>

                </div>

            </div>


            <!-- SUMMARY CARDS -->
            <div class="user-stats-grid">

                <div class="user-stat-card">

                    <div class="user-stat-top">
                        <span>REGISTERED STUDENTS</span>
                        <span class="user-stat-number">01</span>
                    </div>

                    <strong>
                        <?php echo number_format($totalUsers); ?>
                    </strong>

                    <p>Total student profiles in the database</p>

                </div>


                <div class="user-stat-card">

                    <div class="user-stat-top">
                        <span>ACADEMIC PROGRAMS</span>
                        <span class="user-stat-number">02</span>
                    </div>

                    <strong>
                        <?php echo number_format($totalCourses); ?>
                    </strong>

                    <p>Distinct courses represented in the directory</p>

                </div>


                <div class="user-stat-card">

                    <div class="user-stat-top">
                        <span>LINKED ACCOUNTS</span>
                        <span class="user-stat-number">03</span>
                    </div>

                    <strong>
                        <?php echo number_format($linkedAccounts); ?>
                    </strong>

                    <p>Student profiles with login accounts</p>

                </div>

            </div>


            <!-- SUCCESS / ERROR MESSAGE -->
            <?php if ($deleted): ?>

                <div class="user-notice user-notice-success">
                    Student record successfully deleted.
                </div>

            <?php elseif ($error !== ''): ?>

                <div class="user-notice user-notice-error">

                    <?php
                    if ($error === 'invalid_request' || $error === 'csrf') {
                        echo 'Your request could not be verified. Please refresh the page and try again.';
                    } elseif ($error === 'invalid_id') {
                        echo 'Invalid student ID.';
                    } elseif ($error === 'notfound') {
                        echo 'The selected student record was not found.';
                    } else {
                        echo 'Unable to delete the selected student record. Please try again.';
                    }
                    ?>

                </div>

            <?php endif; ?>


            <!-- STUDENT DIRECTORY -->
            <div class="user-directory-panel">

                <div class="user-directory-heading">

                    <div>

                        <span class="user-eyebrow">
                            STUDENT DATABASE
                        </span>

                        <h3>All Student Records</h3>

                        <p>
                            Search and review student information
                            registered in the university.
                        </p>

                    </div>

                    <div class="user-directory-count">
                        <span class="directory-count-dot"></span>
                        <?php echo number_format($totalUsers); ?> RECORDS
                    </div>

                </div>


                <!-- SEARCH -->
                <div class="user-search-area">

                    <div class="user-search-box">

                        <span class="user-search-icon">⌕</span>

                        <input
                            type="search"
                            id="studentSearch"
                            placeholder="Search by student ID, name, username, or course..."
                            aria-label="Search student records"
                        >

                    </div>

                    <span class="user-search-hint">
                        Search student information
                    </span>

                </div>


                <!-- TABLE -->
                <div class="user-table-container">

                    <table
                        class="user-directory-table"
                        id="studentTable"
                    >

                        <thead>
                            <tr>
                                <th>STUDENT INFORMATION</th>
                                <th>ACCOUNT USERNAME</th>
                                <th>COURSE</th>
                                <th>YEAR LEVEL</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($totalUsers === 0): ?>

                            <tr>
                                <td colspan="5" class="user-empty-cell">

                                    <strong>No student records yet.</strong>

                                    <span>
                                        Registered students will appear here.
                                    </span>

                                </td>
                            </tr>

                        <?php else: ?>

                            <?php while ($student = mysqli_fetch_assoc($getusers)): ?>

                                <?php

                                $firstName = trim($student['fname'] ?? '');
                                $middleInitial = trim($student['minitial'] ?? '');
                                $lastName = trim($student['lname'] ?? '');

                                $studentName = trim(
                                    $firstName . ' ' .
                                    $middleInitial . ' ' .
                                    $lastName
                                );

                                $initial = strtoupper(
                                    substr($firstName ?: 'S', 0, 1)
                                );

                                $studentID = (int)$student['student_id'];

                                ?>

                                <tr>

                                    <!-- STUDENT INFORMATION -->
                                    <td>

                                        <div class="user-student-info">

                                            <div class="user-student-avatar">
                                                <?php echo e($initial); ?>
                                            </div>

                                            <div class="user-student-details">

                                                <strong>
                                                    <?php echo e($studentName); ?>
                                                </strong>

                                                <span>
                                                    Student No.
                                                    <?php echo e($student['studnum']); ?>
                                                </span>

                                                <small>
                                                    <?php echo e(
                                                        $student['emailaddress'] ?: 'No email provided'
                                                    ); ?>
                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- ACCOUNT USERNAME -->
                                    <td>

                                        <?php if (!empty($student['username'])): ?>

                                            <span class="user-username">
                                                <?php echo e($student['username']); ?>
                                            </span>

                                        <?php else: ?>

                                            <span class="user-unlinked">
                                                No linked account
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- COURSE -->
                                    <td>

                                        <span class="user-course-label">
                                            <?php echo e(
                                                $student['course'] ?: 'Not specified'
                                            ); ?>
                                        </span>

                                    </td>


                                    <!-- YEAR LEVEL -->
                                    <td>

                                        <span class="user-year-label">
                                            <?php echo e(
                                                $student['yearlvl'] ?: 'N/A'
                                            ); ?>
                                        </span>

                                    </td>


                                    <!-- ACTION BUTTONS -->
                                    <td>

                                        <div class="student-action-buttons">

                                            <!-- VIEW BUTTON -->
                                            <a
                                                href="viewstudent.php?id=<?php echo $studentID; ?>"
                                                class="student-action-btn view-btn"
                                            >
                                                View
                                            </a>


                                            <!-- EDIT BUTTON -->
                                            <a
                                                href="editstudent.php?id=<?php echo $studentID; ?>"
                                                class="student-action-btn edit-btn"
                                            >
                                                Edit
                                            </a>


                                            <!-- DELETE BUTTON -->
                                            <form
                                                action="deletecurruser.php"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this student account? This action cannot be undone.');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="accid"
                                                    value="<?php echo $studentID; ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="student-action-btn delete-btn"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>


                    <!-- NO SEARCH RESULTS -->
                    <div
                        id="studentNoResults"
                        class="user-no-results"
                        hidden
                    >
                        No matching student records found.
                    </div>

                </div>


                <!-- TABLE FOOTER -->
                <div class="user-directory-footer">

                    <span>
                        Showing
                        <strong>
                            <?php echo number_format($totalUsers); ?>
                        </strong>
                        registered student record(s)
                    </span>

                    <span>NUMBERONE UNIVERSITY</span>

                </div>

            </div>

        </section>


        <!-- FOOTER -->
        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>Student Records Management</span>

        </footer>

    </main>

</div>


<!-- JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    // MOBILE SIDEBAR
    const layout = document.getElementById('adminLayout');
    const menuButton = document.getElementById('mobileMenuButton');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('adminSidebar');

    if (layout && menuButton && overlay && sidebar) {

        function openMenu() {

            layout.classList.add('sidebar-open');

            menuButton.setAttribute('aria-expanded', 'true');
            menuButton.setAttribute('aria-label', 'Close navigation menu');

            document.body.classList.add('menu-open');

        }

        function closeMenu() {

            layout.classList.remove('sidebar-open');

            menuButton.setAttribute('aria-expanded', 'false');
            menuButton.setAttribute('aria-label', 'Open navigation menu');

            document.body.classList.remove('menu-open');

        }

        menuButton.addEventListener('click', function () {

            if (layout.classList.contains('sidebar-open')) {
                closeMenu();
            } else {
                openMenu();
            }

        });

        overlay.addEventListener('click', closeMenu);

        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {
                closeMenu();
            }

        });

        sidebar.querySelectorAll('a').forEach(function (link) {

            link.addEventListener('click', closeMenu);

        });

        window.addEventListener('resize', function () {

            if (window.innerWidth > 760) {
                closeMenu();
            }

        });

    }


    // STUDENT SEARCH
    const searchInput = document.getElementById('studentSearch');
    const table = document.getElementById('studentTable');
    const noResults = document.getElementById('studentNoResults');

    if (!searchInput || !table || !noResults) {
        return;
    }

    searchInput.addEventListener('input', function () {

        const searchValue = this.value.toLowerCase().trim();

        const rows = table.querySelectorAll('tbody tr');

        let visibleCount = 0;
        let actualStudentRows = 0;

        rows.forEach(function (row) {

            if (row.querySelector('.user-empty-cell')) {
                return;
            }

            actualStudentRows++;

            const rowText = row.textContent.toLowerCase();
            const matches = rowText.includes(searchValue);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount++;
            }

        });

        noResults.hidden = actualStudentRows === 0 || visibleCount > 0;

    });

});
</script>

</body>
</html>

<?php
/* ================================================
   FREE DATABASE RESULTS
================================================ */

mysqli_free_result($getusers);
mysqli_free_result($courseQuery);
mysqli_free_result($accountQuery);
?>
