
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');


/* ================================================
   HELPER FUNCTION
================================================ */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


/* ================================================
   INITIALIZE FORM VALUES
================================================ */

$errorMessage = '';
$successMessage = '';

$course = 'bsit';
$stitle = '';
$scode = '';
$sdescription = '';
$numunits = '3';

$sroom = '';
$stime = '';
$sday = '';
$sinstructor = '';

$islab = 0;
$istutorial = 0;


// Display success message after saving.
if (isset($_GET['status']) && $_GET['status'] === 'success') {
    $successMessage = 'Successfully created a new subject.';
}


/* ================================================
   PROCESS SUBJECT REGISTRATION
================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    // Get submitted values.
    $course = trim($_POST['course'] ?? '');
    $stitle = trim($_POST['stitle'] ?? '');
    $scode = trim($_POST['scode'] ?? '');
    $sdescription = trim($_POST['cdescription'] ?? '');
    $numunits = trim($_POST['numunits'] ?? '');

    $sroom = trim($_POST['sroom'] ?? '');
    $stime = trim($_POST['stime'] ?? '');
    $sday = trim($_POST['sday'] ?? '');
    $sinstructor = trim($_POST['sinstructor'] ?? '');

    $islabInput = $_POST['islab'] ?? '0';
    $istutorialInput = $_POST['istutorial'] ?? '0';

    $islab = $islabInput === '1' ? 1 : 0;
    $istutorial = $istutorialInput === '1' ? 1 : 0;


    /* ========================================
       VALIDATE REQUIRED FIELDS
    ======================================== */

    if (
        $course === '' ||
        $stitle === '' ||
        $scode === '' ||
        $sroom === '' ||
        $stime === '' ||
        $sday === '' ||
        $sinstructor === '' ||
        $numunits === ''
    ) {

        $errorMessage = 'Please complete all required fields.';

    }


    /* ========================================
       VALIDATE COURSE
    ======================================== */

    elseif ($course !== 'bsit') {

        $errorMessage = 'Please select a valid course.';

    }


    /* ========================================
       VALIDATE NUMBER OF UNITS
    ======================================== */

    elseif (!in_array($numunits, ['1', '2', '3', '4', '5', '6'], true)) {

        $errorMessage = 'Please select a valid number of units.';

    }


    /* ========================================
       VALIDATE CHECKBOX VALUES
    ======================================== */

    elseif (
        !in_array($islabInput, ['0', '1'], true) ||
        !in_array($istutorialInput, ['0', '1'], true)
    ) {

        $errorMessage = 'Invalid laboratory or tutorial selection.';

    }


    /* ========================================
       VALIDATE FIELD LENGTHS
    ======================================== */

    elseif (
        mb_strlen($scode) > 100 ||
        mb_strlen($stitle) > 100 ||
        mb_strlen($sdescription) > 100 ||
        mb_strlen($sroom) > 100 ||
        mb_strlen($stime) > 100 ||
        mb_strlen($sday) > 100 ||
        mb_strlen($sinstructor) > 100
    ) {

        $errorMessage = 'One or more fields exceed the maximum allowed length of 100 characters.';

    }


    /* ========================================
       CHECK DUPLICATE SUBJECT CODE
    ======================================== */

    else {

        $checkSql = "
            SELECT ID
            FROM subjecttbl
            WHERE LOWER(TRIM(subjectcode)) = LOWER(TRIM(?))
            LIMIT 1
        ";

        $checkStmt = mysqli_prepare($conn, $checkSql);

        if (!$checkStmt) {

            $errorMessage = 'Unable to validate the subject code. Please try again.';

            error_log(
                'Subject validation preparation failed: ' . mysqli_error($conn)
            );

        } else {

            mysqli_stmt_bind_param($checkStmt, 's', $scode);

            mysqli_stmt_execute($checkStmt);

            mysqli_stmt_store_result($checkStmt);

            $duplicateSubject = mysqli_stmt_num_rows($checkStmt) > 0;

            mysqli_stmt_close($checkStmt);


            if ($duplicateSubject) {

                $errorMessage = 'This subject code already exists. Please enter a different subject code.';

            } else {

                /* ========================================
                   INSERT SUBJECT RECORD
                ======================================== */

                $numunits = (int)$numunits;

                $sql = "
                    INSERT INTO subjecttbl
                    (
                        subjectcode,
                        subjecttitle,
                        numofunits,
                        room,
                        time,
                        day,
                        instructor,
                        islab,
                        istutorial,
                        description,
                        course_con
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssissssiiss',
                        $scode,
                        $stitle,
                        $numunits,
                        $sroom,
                        $stime,
                        $sday,
                        $sinstructor,
                        $islab,
                        $istutorial,
                        $sdescription,
                        $course
                    );


                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);

                        header('Location: addnewsubj.php?status=success');
                        exit;

                    } else {

                        $errorMessage = 'Unable to save the subject. Please check the information and try again.';

                        error_log(
                            'Subject insertion failed: ' . mysqli_stmt_error($stmt)
                        );

                        mysqli_stmt_close($stmt);

                    }

                } else {

                    $errorMessage = 'Unable to prepare the subject registration. Please try again.';

                    error_log(
                        'Subject preparation failed: ' . mysqli_error($conn)
                    );

                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Subject | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=9">

</head>

<body>

<div class="admin-layout" id="adminLayout">


    <!-- =========================================
         MOBILE MENU BUTTON
    ========================================== -->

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


    <!-- =========================================
         SIDEBAR OVERLAY
    ========================================== -->

    <button
        type="button"
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-label="Close navigation menu"
        tabindex="-1"
    ></button>


    <!-- =========================================
         SHARED ADMIN SIDEBAR
    ========================================== -->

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


    <!-- =========================================
         MAIN CONTENT
    ========================================== -->

    <main class="admin-main">


        <!-- =====================================
             SHARED ADMIN TOPBAR
        ====================================== -->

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

                        <strong>Academic Management</strong>

                    </div>

                </div>

            </div>


            <!-- ADMINISTRATOR ACCOUNT -->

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


        <!-- =========================================
             SUBJECT REGISTRATION CONTENT
        ========================================== -->

        <section class="admin-page-content">


            <!-- PAGE INTRODUCTION -->

            <div class="subject-form-intro">

                <div>

                    <span class="management-eyebrow">
                        SUBJECT REGISTRATION
                    </span>

                    <h1>Add New Subject</h1>

                    <p>
                        Enter the subject details below to add it to the
                        university's academic offerings.
                    </p>

                </div>

                <a
                    href="subjectreg.php"
                    class="subject-back-link"
                >
                    Back to Subjects
                </a>

            </div>


            <!-- SUCCESS MESSAGE -->

            <?php if ($successMessage !== ''): ?>

                <div class="subject-alert subject-alert-success">

                    <span class="alert-symbol">✓</span>

                    <span>
                        <?php echo e($successMessage); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->

            <?php if ($errorMessage !== ''): ?>

                <div class="subject-alert subject-alert-error">

                    <span class="alert-symbol">!</span>

                    <span>
                        <?php echo e($errorMessage); ?>
                    </span>

                </div>

            <?php endif; ?>


            <!-- =====================================
                 SUBJECT REGISTRATION FORM
            ====================================== -->

            <form
                method="POST"
                action="addnewsubj.php"
                class="subject-form"
            >


                <!-- SECTION 01: COURSE DETAILS -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">01</span>

                        <div>

                            <h2>Course Details</h2>

                            <p>
                                Select the academic program for this subject.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="course">
                                Select Course
                                <span>*</span>
                            </label>

                            <select
                                name="course"
                                id="course"
                                required
                            >

                                <option
                                    value="bsit"
                                    <?php echo $course === 'bsit' ? 'selected' : ''; ?>
                                >
                                    BS Information Technology (BSIT)
                                </option>

                            </select>

                        </div>

                    </div>

                </div>


                <!-- SECTION 02: SUBJECT DETAILS -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">02</span>

                        <div>

                            <h2>Subject Details</h2>

                            <p>
                                Provide the subject's academic information.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">


                        <!-- SUBJECT CODE -->

                        <div class="subject-form-group">

                            <label for="scode">
                                Subject Code
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="scode"
                                name="scode"
                                maxlength="50"
                                placeholder="e.g. IT101"
                                value="<?php echo e($scode); ?>"
                                required
                            >

                        </div>


                        <!-- SUBJECT TITLE -->

                        <div class="subject-form-group">

                            <label for="stitle">
                                Subject Title
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="stitle"
                                name="stitle"
                                placeholder="Enter subject title"
                                value="<?php echo e($stitle); ?>"
                                required
                            >

                        </div>


                        <!-- NUMBER OF UNITS -->

                        <div class="subject-form-group">

                            <label for="numunits">
                                Number of Units
                                <span>*</span>
                            </label>

                            <select
                                name="numunits"
                                id="numunits"
                                required
                            >

                                <?php for ($unit = 1; $unit <= 6; $unit++): ?>

                                    <option
                                        value="<?php echo $unit; ?>"
                                        <?php echo (string)$numunits === (string)$unit ? 'selected' : ''; ?>
                                    >
                                        <?php echo $unit; ?>
                                        <?php echo $unit === 1 ? 'Unit' : 'Units'; ?>
                                    </option>

                                <?php endfor; ?>

                            </select>

                        </div>


                        <!-- SUBJECT DESCRIPTION -->

                        <div class="subject-form-group subject-form-full">

                            <label for="cdescription">
                                Subject Description
                            </label>

                            <textarea
                                name="cdescription"
                                id="cdescription"
                                rows="4"
                                placeholder="Enter a brief description of the subject..."
                            ><?php echo e($sdescription); ?></textarea>

                        </div>

                    </div>

                </div>


                <!-- SECTION 03: SCHEDULE AND INSTRUCTOR -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">03</span>

                        <div>

                            <h2>Schedule and Instructor</h2>

                            <p>
                                Set the class schedule and assigned instructor.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">


                        <!-- ROOM -->

                        <div class="subject-form-group">

                            <label for="sroom">
                                Room
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="sroom"
                                name="sroom"
                                placeholder="e.g. Room 201"
                                value="<?php echo e($sroom); ?>"
                                required
                            >

                        </div>


                        <!-- DAY -->

                        <div class="subject-form-group">

                            <label for="sday">
                                Day
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="sday"
                                name="sday"
                                placeholder="e.g. Monday / Wednesday"
                                value="<?php echo e($sday); ?>"
                                required
                            >

                        </div>


                        <!-- TIME -->

                        <div class="subject-form-group">

                            <label for="stime">
                                Time
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="stime"
                                name="stime"
                                placeholder="e.g. 8:00 AM - 10:00 AM"
                                value="<?php echo e($stime); ?>"
                                required
                            >

                        </div>


                        <!-- INSTRUCTOR -->

                        <div class="subject-form-group">

                            <label for="sinstructor">
                                Instructor
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="sinstructor"
                                name="sinstructor"
                                placeholder="Enter instructor's name"
                                value="<?php echo e($sinstructor); ?>"
                                required
                            >

                        </div>

                    </div>

                </div>


                <!-- SECTION 04: ADDITIONAL REQUIREMENTS -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">04</span>

                        <div>

                            <h2>Additional Requirements</h2>

                            <p>
                                Specify whether the subject includes special sessions.
                            </p>

                        </div>

                    </div>


                    <div class="subject-options">


                        <!-- LABORATORY OPTION -->

                        <label class="subject-option">

                            <input
                                type="checkbox"
                                name="islab"
                                value="1"
                                <?php echo $islab ? 'checked' : ''; ?>
                            >

                            <span class="subject-option-box"></span>

                            <span class="subject-option-text">

                                <strong>With Laboratory</strong>

                                <small>
                                    This subject requires laboratory sessions.
                                </small>

                            </span>

                        </label>


                        <!-- TUTORIAL OPTION -->

                        <label class="subject-option">

                            <input
                                type="checkbox"
                                name="istutorial"
                                value="1"
                                <?php echo $istutorial ? 'checked' : ''; ?>
                            >

                            <span class="subject-option-box"></span>

                            <span class="subject-option-text">

                                <strong>With Tutorial</strong>

                                <small>
                                    This subject includes tutorial sessions.
                                </small>

                            </span>

                        </label>

                    </div>

                </div>


                <!-- FORM ACTIONS -->

                <div class="subject-form-actions">

                    <a
                        href="subjectreg.php"
                        class="subject-cancel-button"
                    >
                        Cancel
                    </a>

                    <button
                        type="reset"
                        class="subject-reset-button"
                    >
                        Clear Form
                    </button>

                    <button
                        type="submit"
                        name="register"
                        value="1"
                        class="subject-submit-button"
                    >
                        Add New Subject
                    </button>

                </div>

            </form>

        </section>


        <!-- =========================================
             SHARED ADMIN FOOTER
        ========================================== -->

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Academic Management
            </span>

        </footer>

    </main>

</div>


<!-- ================================================
     MOBILE NAVIGATION SCRIPT
================================================ -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const layout = document.getElementById('adminLayout');
    const menuButton = document.getElementById('mobileMenuButton');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('adminSidebar');

    if (!layout || !menuButton || !overlay || !sidebar) {
        return;
    }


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


    // Toggle sidebar
    menuButton.addEventListener('click', function () {

        const isOpen = layout.classList.contains('sidebar-open');

        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }

    });


    // Close when clicking the overlay
    overlay.addEventListener('click', closeMenu);


    // Close when pressing Escape
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMenu();
        }

    });


    // Close after clicking a navigation link
    sidebar.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', closeMenu);

    });


    // Close when returning to desktop screen size
    window.addEventListener('resize', function () {

        if (window.innerWidth > 760) {
            closeMenu();
        }

    });

});
</script>

</body>
</html>
