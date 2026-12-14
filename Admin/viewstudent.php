
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

/* ================================================
   HELPER FUNCTION
================================================ */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ================================================
   GET STUDENT ID
================================================ */

$studentID = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($studentID <= 0) {
    header('Location: userreg.php?error=invalid_id');
    exit;
}

/* ================================================
   RETRIEVE STUDENT INFORMATION
================================================ */

$sql = "
    SELECT
        s.*,
        u.username
    FROM studenttbl s
    LEFT JOIN usertbl u ON s.accountID = u.ID
    WHERE s.ID = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Database query preparation failed: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $studentID);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$student) {
    header('Location: userreg.php?error=notfound');
    exit;
}

/* ================================================
   STUDENT FULL NAME
================================================ */

$studentName = trim(
    ($student['fname'] ?? '') . ' ' .
    ($student['minitial'] ?? '') . ' ' .
    ($student['lname'] ?? '')
);

/* ================================================
   DISPLAY HELPER
================================================ */

function displayValue($value) {
    return ($value !== null && trim((string)$value) !== '')
        ? e($value)
        : 'Not provided';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Student | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=12">

    <style>

        /* ================================================
           STUDENT RECORD PAGE
        ================================================ */

        .student-record-content {
            padding: 30px 34px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .record-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            margin-bottom: 24px;
        }

        .record-heading h2 {
            margin: 5px 0;
            color: #10284B;
            font-size: 28px;
        }

        .record-heading p {
            color: #788395;
            font-size: 13px;
            margin-top: 8px;
        }

        .record-eyebrow {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #A17A2D;
        }

        /* ================================================
           ACTION BUTTONS
        ================================================ */

        .record-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .record-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            border: 1px solid #D7AD55;
            background: #fff;
            color: #10284B;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .record-btn:hover {
            transform: translateY(-1px);
        }

        .record-btn.primary {
            background: #10284B;
            color: #fff;
            border-color: #10284B;
        }

        .record-btn.gold {
            background: #D7AD55;
            color: #10284B;
            border-color: #D7AD55;
        }

        /* ================================================
           RECORD PANELS
        ================================================ */

        .record-panel {
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 5px 18px rgba(16,40,75,.04);
        }

        .record-panel h3 {
            color: #10284B;
            font-size: 16px;
            margin: 0 0 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #edf0f4;
        }

        /* ================================================
           INFORMATION GRID
        ================================================ */

        .record-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .record-field {
            min-width: 0;
        }

        .record-field .field-label {
            display: block;
            font-size: 10px;
            letter-spacing: 1px;
            font-weight: 800;
            color: #788395;
            margin-bottom: 7px;
        }

        .record-field strong {
            display: block;
            color: #26364b;
            font-size: 14px;
            overflow-wrap: anywhere;
            font-weight: 600;
        }

        /* ================================================
           NOTICES
        ================================================ */

        .record-notice {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .record-success {
            background: #eaf6ee;
            color: #24633a;
        }

        .record-error {
            background: #fff0ef;
            color: #9a3029;
        }

        /* ================================================
           RESPONSIVE
        ================================================ */

        @media (max-width: 900px) {

            .record-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .student-record-content {
                padding: 24px 20px;
            }

        }

        @media (max-width: 600px) {

            .record-heading {
                display: block;
            }

            .record-actions {
                margin-top: 16px;
            }

            .record-grid {
                grid-template-columns: 1fr;
            }

            .record-panel {
                padding: 18px;
            }

            .record-heading h2 {
                font-size: 23px;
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


        <div class="sidebar-label">
            ADMINISTRATION
        </div>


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

                    <span class="admin-account-label">
                        SIGNED IN AS
                    </span>

                    <strong>Administrator</strong>

                    <span class="admin-account-role">
                        University Portal
                    </span>

                </div>


                <div class="admin-account-avatar">

                    <span>A</span>

                    <div class="admin-account-online"></div>

                </div>

            </div>

        </header>


        <!-- STUDENT RECORD CONTENT -->

        <section class="student-record-content">


            <!-- SUCCESS MESSAGE -->

            <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>

                <div class="record-notice record-success">
                    Student information was successfully updated.
                </div>

            <?php endif; ?>


            <!-- PAGE HEADING -->

            <div class="record-heading">

                <div>

                    <span class="record-eyebrow">
                        UNIVERSITY RECORDS
                    </span>

                    <h2>Student Information</h2>

                    <p>
                        Complete student profile and academic details.
                    </p>

                </div>


                <div class="record-actions">

                    <a
                        class="record-btn"
                        href="userreg.php"
                    >
                        Back to Directory
                    </a>


                    <a
                        class="record-btn gold"
                        href="editstudent.php?id=<?php echo (int)$student['ID']; ?>"
                    >
                        Edit Student
                    </a>

                </div>

            </div>


            <!-- STUDENT ACCOUNT -->

            <div class="record-panel">

                <h3>Student Account</h3>

                <div class="record-grid">

                    <div class="record-field">

                        <span class="field-label">
                            FULL NAME
                        </span>

                        <strong>
                            <?php echo e($studentName); ?>
                        </strong>

                    </div>


                    <div class="record-field">

                        <span class="field-label">
                            STUDENT NUMBER
                        </span>

                        <strong>
                            <?php echo displayValue($student['studnum'] ?? ''); ?>
                        </strong>

                    </div>


                    <div class="record-field">

                        <span class="field-label">
                            ACCOUNT USERNAME
                        </span>

                        <strong>
                            <?php echo displayValue($student['username'] ?? ''); ?>
                        </strong>

                    </div>

                </div>

            </div>


            <!-- PERSONAL INFORMATION -->

            <div class="record-panel">

                <h3>Personal Information</h3>

                <div class="record-grid">

                    <div class="record-field">
                        <span class="field-label">STUDENT NUMBER</span>
                        <strong><?php echo displayValue($student['studnum'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">FIRST NAME</span>
                        <strong><?php echo displayValue($student['fname'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">MIDDLE INITIAL</span>
                        <strong><?php echo displayValue($student['minitial'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">LAST NAME</span>
                        <strong><?php echo displayValue($student['lname'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">SEX</span>
                        <strong><?php echo displayValue($student['gender'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">BIRTH DATE</span>
                        <strong><?php echo displayValue($student['birthdate'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">BIRTH PLACE</span>
                        <strong><?php echo displayValue($student['birthplace'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">CIVIL STATUS</span>
                        <strong><?php echo displayValue($student['civilstatus'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">ADDRESS</span>
                        <strong><?php echo displayValue($student['address'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">CONTACT NUMBER</span>
                        <strong><?php echo displayValue($student['contact'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">EMAIL ADDRESS</span>
                        <strong><?php echo displayValue($student['emailaddress'] ?? ''); ?></strong>
                    </div>

                </div>

            </div>


            <!-- ACADEMIC INFORMATION -->

            <div class="record-panel">

                <h3>Academic Information</h3>

                <div class="record-grid">

                    <div class="record-field">
                        <span class="field-label">COURSE / PROGRAM</span>
                        <strong><?php echo displayValue($student['course'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">YEAR LEVEL / SECTION</span>
                        <strong><?php echo displayValue($student['yearlvl'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">ELEMENTARY SCHOOL</span>
                        <strong><?php echo displayValue($student['elemschool'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">ELEMENTARY GRADUATION DATE</span>
                        <strong><?php echo displayValue($student['dategradelem'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">HIGH SCHOOL</span>
                        <strong><?php echo displayValue($student['hsschool'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">HIGH SCHOOL GRADUATION DATE</span>
                        <strong><?php echo displayValue($student['datehsgrad'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">LAST SCHOOL ATTENDED</span>
                        <strong><?php echo displayValue($student['lastgrad'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">LAST SCHOOL GRADUATION DATE</span>
                        <strong><?php echo displayValue($student['datelastgrad'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">LAST SCHOOL ADDRESS</span>
                        <strong><?php echo displayValue($student['addresslastgrad'] ?? ''); ?></strong>
                    </div>

                </div>

            </div>


            <!-- FAMILY INFORMATION -->

            <div class="record-panel">

                <h3>Family Information</h3>

                <div class="record-grid">

                    <div class="record-field">
                        <span class="field-label">FATHER NAME</span>
                        <strong><?php echo displayValue($student['fathername'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">MOTHER NAME</span>
                        <strong><?php echo displayValue($student['mothername'] ?? ''); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">GUARDIAN NAME</span>
                        <strong><?php echo displayValue($student['guardianname'] ?? ''); ?></strong>
                    </div>

                </div>

            </div>

        </section>


        <!-- FOOTER -->

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Student Records Management
            </span>

        </footer>

    </main>

</div>


<!-- JAVASCRIPT -->

<script>

document.addEventListener('DOMContentLoaded', function () {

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

});

</script>

</body>
</html>
