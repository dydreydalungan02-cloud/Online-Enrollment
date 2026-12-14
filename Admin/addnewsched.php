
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

$sectionID = '';
$subjectID = '';
$instructorID = '';
$roomID = '';
$timeFrom = '';
$timeTo = '';
$day = '';

$errors = [];
$successMessage = '';

$days = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday'
];


// Display success message after redirect.
if (isset($_GET['status']) && $_GET['status'] === 'success') {
    $successMessage = 'Successfully created the new schedule.';
}


/* ================================================
   LOAD DROPDOWN DATA
================================================ */

$sections = [];
$subjects = [];
$instructors = [];
$rooms = [];


// Load sections.
$sectionQuery = mysqli_query(
    $conn,
    "SELECT section_ID, section_name, section_course, yr_level
     FROM sections_tbl
     ORDER BY section_name ASC"
);

if ($sectionQuery) {

    while ($row = mysqli_fetch_assoc($sectionQuery)) {
        $sections[] = $row;
    }

} else {

    $errors[] = 'Unable to load sections from the database.';
    error_log('Section dropdown error: ' . mysqli_error($conn));

}


// Load subjects.
$subjectQuery = mysqli_query(
    $conn,
    "SELECT ID, subjectcode, subjecttitle, course_con
     FROM subjecttbl
     ORDER BY subjectcode ASC"
);

if ($subjectQuery) {

    while ($row = mysqli_fetch_assoc($subjectQuery)) {
        $subjects[] = $row;
    }

} else {

    $errors[] = 'Unable to load subjects from the database.';
    error_log('Subject dropdown error: ' . mysqli_error($conn));

}


// Load instructors.
$instructorQuery = mysqli_query(
    $conn,
    "SELECT instructor_ID, instructor_name
     FROM instructors_tbl
     ORDER BY instructor_name ASC"
);

if ($instructorQuery) {

    while ($row = mysqli_fetch_assoc($instructorQuery)) {
        $instructors[] = $row;
    }

} else {

    $errors[] = 'Unable to load instructors from the database.';
    error_log('Instructor dropdown error: ' . mysqli_error($conn));

}


// Load rooms.
$roomQuery = mysqli_query(
    $conn,
    "SELECT room_ID, room_name
     FROM rooms_tbl
     ORDER BY room_name ASC"
);

if ($roomQuery) {

    while ($row = mysqli_fetch_assoc($roomQuery)) {
        $rooms[] = $row;
    }

} else {

    $errors[] = 'Unable to load rooms from the database.';
    error_log('Room dropdown error: ' . mysqli_error($conn));

}


/* ================================================
   PROCESS SCHEDULE REGISTRATION
================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $sectionID = trim($_POST['section_ID'] ?? '');
    $subjectID = trim($_POST['subject_ID'] ?? '');
    $instructorID = trim($_POST['Instructor_ID'] ?? '');
    $roomID = trim($_POST['room_ID'] ?? '');
    $timeFrom = trim($_POST['time_from'] ?? '');
    $timeTo = trim($_POST['time_to'] ?? '');
    $day = trim($_POST['day'] ?? '');


    /* ========================================
       VALIDATE SECTION
    ======================================== */

    if (
        $sectionID === '' ||
        filter_var($sectionID, FILTER_VALIDATE_INT) === false ||
        !in_array((int)$sectionID, array_map('intval', array_column($sections, 'section_ID')), true)
    ) {

        $errors[] = 'Please select a valid section.';

    }


    /* ========================================
       VALIDATE SUBJECT
    ======================================== */

    if (
        $subjectID === '' ||
        filter_var($subjectID, FILTER_VALIDATE_INT) === false ||
        !in_array((int)$subjectID, array_map('intval', array_column($subjects, 'ID')), true)
    ) {

        $errors[] = 'Please select a valid subject.';

    }


    /* ========================================
       VALIDATE INSTRUCTOR
    ======================================== */

    if (
        $instructorID === '' ||
        filter_var($instructorID, FILTER_VALIDATE_INT) === false ||
        !in_array((int)$instructorID, array_map('intval', array_column($instructors, 'instructor_ID')), true)
    ) {

        $errors[] = 'Please select a valid instructor.';

    }


    /* ========================================
       VALIDATE ROOM
    ======================================== */

    if (
        $roomID === '' ||
        filter_var($roomID, FILTER_VALIDATE_INT) === false ||
        !in_array((int)$roomID, array_map('intval', array_column($rooms, 'room_ID')), true)
    ) {

        $errors[] = 'Please select a valid room.';

    }


    /* ========================================
       VALIDATE DAY
    ======================================== */

    if (!in_array($day, $days, true)) {

        $errors[] = 'Please select a valid day.';

    }


    /* ========================================
       VALIDATE START TIME
    ======================================== */

    if (
        $timeFrom === '' ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeFrom)
    ) {

        $errors[] = 'Please provide a valid start time.';

    }


    /* ========================================
       VALIDATE END TIME
    ======================================== */

    if (
        $timeTo === '' ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeTo)
    ) {

        $errors[] = 'Please provide a valid end time.';

    }


    /* ========================================
       CHECK TIME RANGE
    ======================================== */

    if (
        preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeFrom) &&
        preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeTo) &&
        $timeTo <= $timeFrom
    ) {

        $errors[] = 'End time must be later than start time.';

    }


    /* ========================================
       INSERT SCHEDULE RECORD
    ======================================== */

    if (empty($errors)) {

        $sectionID = (int)$sectionID;
        $subjectID = (int)$subjectID;
        $instructorID = (int)$instructorID;
        $roomID = (int)$roomID;

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO sched_tbl
                (
                    section_ID,
                    subject_ID,
                    Instructor_ID,
                    time_from,
                    time_to,
                    day,
                    room_ID
                )
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );


        if (!$stmt) {

            $errors[] = 'Unable to prepare the schedule registration. Please try again.';

            error_log(
                'Schedule registration prepare error: ' . mysqli_error($conn)
            );

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                'iiisssi',
                $sectionID,
                $subjectID,
                $instructorID,
                $timeFrom,
                $timeTo,
                $day,
                $roomID
            );


            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header('Location: addnewsched.php?status=success');
                exit;

            } else {

                $errors[] = 'Unable to register the schedule. Please try again.';

                error_log(
                    'Schedule registration error: ' . mysqli_stmt_error($stmt)
                );

                mysqli_stmt_close($stmt);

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

    <title>Add New Schedule | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=11">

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

                        <strong>Schedule Management</strong>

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
             SCHEDULE REGISTRATION CONTENT
        ========================================== -->

        <section class="admin-page-content">

            <div class="subject-form-intro">

                <div>

                    <span class="management-eyebrow">
                        ACADEMIC MANAGEMENT
                    </span>

                    <h1>Add New Schedule</h1>

                    <p>
                        Assign a subject, instructor, room, day, and time
                        to an academic section.
                    </p>

                </div>

                <a
                    href="adminindex.php"
                    class="subject-back-link"
                >
                    Back to Dashboard
                </a>

            </div>


            <!-- SUCCESS MESSAGE -->

            <?php if ($successMessage !== ''): ?>

                <div class="subject-alert subject-alert-success">

                    <span class="alert-symbol">✓</span>

                    <?php echo e($successMessage); ?>

                </div>

            <?php endif; ?>


            <!-- ERROR MESSAGES -->

            <?php if (!empty($errors)): ?>

                <div class="subject-alert subject-alert-error">

                    <span class="alert-symbol">!</span>

                    <div>

                        <strong>Please check the following:</strong>

                        <ul>

                            <?php foreach ($errors as $error): ?>

                                <li><?php echo e($error); ?></li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                </div>

            <?php endif; ?>


            <!-- =====================================
                 SCHEDULE REGISTRATION FORM
            ====================================== -->

            <form
                method="POST"
                action=""
                class="subject-form"
            >

                <!-- SECTION AND SUBJECT INFORMATION -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">01</span>

                        <div>

                            <h2>Academic Information</h2>

                            <p>
                                Select the section and subject for this schedule.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">

                        <!-- SECTION -->

                        <div class="subject-form-group">

                            <label for="section_ID">
                                Section <span>*</span>
                            </label>

                            <select
                                name="section_ID"
                                id="section_ID"
                                required
                            >

                                <option value="">
                                    Select Section
                                </option>

                                <?php foreach ($sections as $section): ?>

                                    <option
                                        value="<?php echo e($section['section_ID']); ?>"
                                        <?php echo (string)$sectionID === (string)$section['section_ID'] ? 'selected' : ''; ?>
                                    >
                                        <?php
                                        echo e(
                                            $section['section_name'] .
                                            ' - ' .
                                            strtoupper($section['section_course']) .
                                            ' / Year ' .
                                            $section['yr_level']
                                        );
                                        ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- SUBJECT -->

                        <div class="subject-form-group">

                            <label for="subject_ID">
                                Subject <span>*</span>
                            </label>

                            <select
                                name="subject_ID"
                                id="subject_ID"
                                required
                            >

                                <option value="">
                                    Select Subject
                                </option>

                                <?php foreach ($subjects as $subject): ?>

                                    <option
                                        value="<?php echo e($subject['ID']); ?>"
                                        <?php echo (string)$subjectID === (string)$subject['ID'] ? 'selected' : ''; ?>
                                    >
                                        <?php
                                        echo e(
                                            $subject['subjectcode'] .
                                            ' - ' .
                                            $subject['subjecttitle']
                                        );
                                        ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </div>


                <!-- INSTRUCTOR AND ROOM -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">02</span>

                        <div>

                            <h2>Instructor and Room Assignment</h2>

                            <p>
                                Assign the instructor and classroom
                                for the selected subject.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">

                        <!-- INSTRUCTOR -->

                        <div class="subject-form-group">

                            <label for="Instructor_ID">
                                Instructor <span>*</span>
                            </label>

                            <select
                                name="Instructor_ID"
                                id="Instructor_ID"
                                required
                            >

                                <option value="">
                                    Select Instructor
                                </option>

                                <?php foreach ($instructors as $instructor): ?>

                                    <option
                                        value="<?php echo e($instructor['instructor_ID']); ?>"
                                        <?php echo (string)$instructorID === (string)$instructor['instructor_ID'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($instructor['instructor_name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- ROOM -->

                        <div class="subject-form-group">

                            <label for="room_ID">
                                Room <span>*</span>
                            </label>

                            <select
                                name="room_ID"
                                id="room_ID"
                                required
                            >

                                <option value="">
                                    Select Room
                                </option>

                                <?php foreach ($rooms as $room): ?>

                                    <option
                                        value="<?php echo e($room['room_ID']); ?>"
                                        <?php echo (string)$roomID === (string)$room['room_ID'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($room['room_name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </div>


                <!-- SCHEDULE DAY AND TIME -->

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">03</span>

                        <div>

                            <h2>Schedule Day and Time</h2>

                            <p>
                                Set the day and starting and ending time
                                of the class.
                            </p>

                        </div>

                    </div>


                    <div class="subject-form-grid">

                        <!-- DAY -->

                        <div class="subject-form-group">

                            <label for="day">
                                Day <span>*</span>
                            </label>

                            <select
                                name="day"
                                id="day"
                                required
                            >

                                <option value="">
                                    Select Day
                                </option>

                                <?php foreach ($days as $availableDay): ?>

                                    <option
                                        value="<?php echo e($availableDay); ?>"
                                        <?php echo $day === $availableDay ? 'selected' : ''; ?>
                                    >
                                        <?php echo e($availableDay); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- START TIME -->

                        <div class="subject-form-group">

                            <label for="time_from">
                                Start Time <span>*</span>
                            </label>

                            <input
                                type="time"
                                name="time_from"
                                id="time_from"
                                value="<?php echo e($timeFrom); ?>"
                                required
                            >

                        </div>


                        <!-- END TIME -->

                        <div class="subject-form-group">

                            <label for="time_to">
                                End Time <span>*</span>
                            </label>

                            <input
                                type="time"
                                name="time_to"
                                id="time_to"
                                value="<?php echo e($timeTo); ?>"
                                required
                            >

                        </div>

                    </div>

                </div>


                <!-- FORM ACTIONS -->

                <div class="subject-form-actions">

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
                        Register Schedule
                    </button>

                </div>

            </form>

        </section>


        <!-- =========================================
             FOOTER
        ========================================== -->

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Schedule Management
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


    // Toggle sidebar.
    menuButton.addEventListener('click', function () {

        const isOpen = layout.classList.contains('sidebar-open');

        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }

    });


    // Close when clicking the overlay.
    overlay.addEventListener('click', closeMenu);


    // Close when pressing Escape.
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMenu();
        }

    });


    // Close after clicking a navigation link.
    sidebar.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', closeMenu);

    });


    // Close when returning to desktop screen size.
    window.addEventListener('resize', function () {

        if (window.innerWidth > 760) {
            closeMenu();
        }

    });

});
</script>

</body>
</html>
