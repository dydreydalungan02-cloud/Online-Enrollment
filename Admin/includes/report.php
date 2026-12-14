
<?php
session_start();

include('../logcheck.php');
require_once('conn.php');

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


/* ================================================
   REPORT FILTERS
================================================ */

$reportType = $_GET['type'] ?? 'summary';

$allowedTypes = [
    'summary',
    'students',
    'enrollments',
    'subjects'
];

if (!in_array($reportType, $allowedTypes, true)) {
    $reportType = 'summary';
}

$semester = trim($_GET['semester'] ?? '');
$academicYear = trim($_GET['academic_year'] ?? '');

$validSemesters = [
    '',
    '1st Sem',
    '2nd Sem',
    'Summer'
];

if (!in_array($semester, $validSemesters, true)) {
    $semester = '';
}

if (
    $academicYear !== '' &&
    !preg_match('/^20\d{2}-20\d{2}$/', $academicYear)
) {
    $academicYear = '';
}


/* ================================================
   INITIALIZE REPORT DATA
================================================ */

$studentCount = 0;
$subjectCount = 0;
$enrollmentCount = 0;
$pendingCount = 0;
$approvedCount = 0;

$students = [];
$subjects = [];
$enrollments = [];

$enrollmentResultCount = 0;


/* ================================================
   SUMMARY COUNTS
================================================ */

// Registered students
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM studenttbl"
);

if ($result) {
    $data = mysqli_fetch_assoc($result);
    $studentCount = (int)($data['total'] ?? 0);

    mysqli_free_result($result);
}


// Available subjects
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM subjecttbl"
);

if ($result) {
    $data = mysqli_fetch_assoc($result);
    $subjectCount = (int)($data['total'] ?? 0);

    mysqli_free_result($result);
}


// Total enrollment records
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM student_subject"
);

if ($result) {
    $data = mysqli_fetch_assoc($result);
    $enrollmentCount = (int)($data['total'] ?? 0);

    mysqli_free_result($result);
}


// Pending and approved enrollments
$result = mysqli_query(
    $conn,
    "SELECT
        SUM(CASE WHEN approved = '0' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN approved <> '0' THEN 1 ELSE 0 END) AS approved
     FROM student_subject"
);

if ($result) {
    $counts = mysqli_fetch_assoc($result);

    $pendingCount = (int)($counts['pending'] ?? 0);
    $approvedCount = (int)($counts['approved'] ?? 0);

    mysqli_free_result($result);
}


/* ================================================
   STUDENT DIRECTORY REPORT
================================================ */

if ($reportType === 'students') {

    $result = mysqli_query(
        $conn,
        "SELECT
            studnum,
            fname,
            minitial,
            lname,
            course,
            yearlvl
         FROM studenttbl
         ORDER BY lname ASC, fname ASC"
    );

    if (!$result) {
        die(
            "Unable to retrieve student report: " .
            mysqli_error($conn)
        );
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $students[] = $row;
    }

    mysqli_free_result($result);
}


/* ================================================
   SUBJECT DIRECTORY REPORT
================================================ */

if ($reportType === 'subjects') {

    $result = mysqli_query(
        $conn,
        "SELECT
            subjectcode,
            subjecttitle,
            numofunits,
            instructor,
            day,
            time,
            room
         FROM subjecttbl
         ORDER BY subjectcode ASC"
    );

    if (!$result) {
        die(
            "Unable to retrieve subject report: " .
            mysqli_error($conn)
        );
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }

    mysqli_free_result($result);
}


/* ================================================
   ENROLLMENT REPORT
================================================ */

if ($reportType === 'enrollments') {

    $sql = "
        SELECT
            ss.ID AS enrollment_id,
            ss.studentID,
            ss.subjects,
            ss.totalunits,
            ss.approved, ea.status AS application_status,
            ss.semester,
            ss.academic_year,
            st.fname,
            st.minitial,
            st.lname,
            st.course,
            st.yearlvl
        FROM student_subject ss
        LEFT JOIN enrollment_applications ea ON ea.legacy_id=ss.ID
        LEFT JOIN studenttbl st
            ON st.studnum = ss.studentID
        WHERE 1 = 1
    ";

    $params = [];
    $types = '';

    // Semester filter
    if ($semester !== '') {
        $sql .= " AND ss.semester = ?";
        $params[] = $semester;
        $types .= 's';
    }

    // Academic year filter
    if ($academicYear !== '') {
        $sql .= " AND ss.academic_year = ?";
        $params[] = $academicYear;
        $types .= 's';
    }

    $sql .= " ORDER BY ss.ID DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die(
            "Unable to prepare enrollment report: " .
            mysqli_error($conn)
        );
    }

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (!mysqli_stmt_execute($stmt)) {
        die(
            "Unable to execute enrollment report: " .
            mysqli_stmt_error($stmt)
        );
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        die(
            "Unable to retrieve enrollment report: " .
            mysqli_stmt_error($stmt)
        );
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $enrollments[] = $row;
    }

    $enrollmentResultCount = count($enrollments);

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);
}


/* ================================================
   REPORT PAGE INFORMATION
================================================ */

$reportTitles = [
    'summary' => 'Academic Summary',
    'students' => 'Student Directory',
    'enrollments' => 'Enrollment Records',
    'subjects' => 'Subject Directory'
];

$reportDescriptions = [
    'summary' => 'An overview of university student, subject, and enrollment records.',
    'students' => 'A complete directory of registered student profiles.',
    'enrollments' => 'Enrollment submissions, selected subjects, and approval status.',
    'subjects' => 'A directory of academic subjects and their assigned details.'
];

$reportTitle = $reportTitles[$reportType];
$reportDescription = $reportDescriptions[$reportType];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | NumberOne University</title>

    <link rel="stylesheet" href="../style.css?v=8">
    <link rel="stylesheet" href="report.css?v=1">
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

        <a href="../adminindex.php" class="sidebar-brand">

            <div class="brand-logo">
                <img
                    src="../../assets/numberone-mark.svg"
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

        <?php include('menu1.php'); ?>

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
                            src="../../assets/numberone-mark.svg"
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

                        <strong>Reports and Records</strong>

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
             REPORT PAGE CONTENT
        ========================================== -->

        <section class="admin-page-content">

            <!-- REPORT INTRODUCTION -->

            <div class="report-intro">

                <div>

                    <span class="management-eyebrow">
                        INSTITUTIONAL RECORDS
                    </span>

                    <h2>University Reports</h2>

                    <p>
                        Generate, review, and print organized academic
                        and administrative records.
                    </p>

                </div>

                <div class="report-date">

                    <span>REPORT GENERATED</span>

                    <strong>
                        <?php echo date('F d, Y'); ?>
                    </strong>

                </div>

            </div>


            <!-- =====================================
                 SUMMARY CARDS
            ====================================== -->

            <div class="report-stat-grid">

                <div class="report-stat-card">

                    <span class="report-stat-label">
                        REGISTERED STUDENTS
                    </span>

                    <strong>
                        <?php echo number_format($studentCount); ?>
                    </strong>

                    <small>Student profiles</small>

                </div>


                <div class="report-stat-card">

                    <span class="report-stat-label">
                        AVAILABLE SUBJECTS
                    </span>

                    <strong>
                        <?php echo number_format($subjectCount); ?>
                    </strong>

                    <small>Academic subjects</small>

                </div>


                <div class="report-stat-card">

                    <span class="report-stat-label">
                        TOTAL ENROLLMENTS
                    </span>

                    <strong>
                        <?php echo number_format($enrollmentCount); ?>
                    </strong>

                    <small>Enrollment records</small>

                </div>


                <div class="report-stat-card">

                    <span class="report-stat-label">
                        PENDING APPROVALS
                    </span>

                    <strong>
                        <?php echo number_format($pendingCount); ?>
                    </strong>

                    <small>Awaiting review</small>

                </div>

            </div>


            <!-- =====================================
                 REPORT WORKSPACE
            ====================================== -->

            <div class="report-workspace">

                <!-- REPORT CATEGORY SIDEBAR -->

                <div class="report-sidebar">

                    <span class="management-eyebrow">
                        REPORT CATEGORIES
                    </span>


                    <a
                        href="report.php?type=summary"
                        class="report-category <?php echo $reportType === 'summary' ? 'selected' : ''; ?>"
                    >

                        <span class="report-category-icon">
                            ▦
                        </span>

                        <span>
                            <strong>Academic Summary</strong>
                            <small>University overview</small>
                        </span>

                    </a>


                    <a
                        href="report.php?type=students"
                        class="report-category <?php echo $reportType === 'students' ? 'selected' : ''; ?>"
                    >

                        <span class="report-category-icon">
                            ♙
                        </span>

                        <span>
                            <strong>Student Directory</strong>
                            <small>Registered students</small>
                        </span>

                    </a>


                    <a
                        href="report.php?type=enrollments"
                        class="report-category <?php echo $reportType === 'enrollments' ? 'selected' : ''; ?>"
                    >

                        <span class="report-category-icon">
                            ▤
                        </span>

                        <span>
                            <strong>Enrollment Records</strong>
                            <small>Enrollment submissions</small>
                        </span>

                    </a>


                    <a
                        href="report.php?type=subjects"
                        class="report-category <?php echo $reportType === 'subjects' ? 'selected' : ''; ?>"
                    >

                        <span class="report-category-icon">
                            ▧
                        </span>

                        <span>
                            <strong>Subject Directory</strong>
                            <small>Academic offerings</small>
                        </span>

                    </a>

                </div>


                <!-- =================================
                     REPORT CONTENT
                ================================== -->

                <div class="report-content">

                    <!-- REPORT HEADING -->

                    <div class="report-content-heading">

                        <div>

                            <span class="management-eyebrow">
                                GENERATED REPORT
                            </span>

                            <h3>
                                <?php echo e($reportTitle); ?>
                            </h3>

                            <p>
                                <?php echo e($reportDescription); ?>
                            </p>

                        </div>

                        <button
                            type="button"
                            class="report-print-button"
                            onclick="window.print()"
                        >
                            Print Report
                        </button>

                    </div>


                    <!-- =================================
                         ACADEMIC SUMMARY
                    ================================== -->

                    <?php if ($reportType === 'summary'): ?>

                        <div class="summary-report">

                            <div class="summary-report-header">

                                <span>NUMBERONE UNIVERSITY</span>

                                <h2>Academic Overview</h2>

                                <p>Institutional Records Summary</p>

                            </div>


                            <div class="summary-report-grid">

                                <div>
                                    <span>STUDENTS</span>

                                    <strong>
                                        <?php echo number_format($studentCount); ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>SUBJECTS</span>

                                    <strong>
                                        <?php echo number_format($subjectCount); ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>ENROLLMENTS</span>

                                    <strong>
                                        <?php echo number_format($enrollmentCount); ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>APPROVED</span>

                                    <strong>
                                        <?php echo number_format($approvedCount); ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>PENDING</span>

                                    <strong>
                                        <?php echo number_format($pendingCount); ?>
                                    </strong>
                                </div>

                            </div>


                            <div class="summary-report-note">

                                <strong>Report Information</strong>

                                <p>
                                    This summary reflects the records currently
                                    stored in the university database. Enrollment
                                    totals represent enrollment records, not
                                    individual students or subject selections.
                                </p>

                            </div>

                        </div>


                    <!-- =================================
                         STUDENT DIRECTORY
                    ================================== -->

                    <?php elseif ($reportType === 'students'): ?>

                        <div class="report-table-wrapper">

                            <table class="report-table">

                                <thead>
                                    <tr>
                                        <th>STUDENT NUMBER</th>
                                        <th>STUDENT NAME</th>
                                        <th>COURSE</th>
                                        <th>YEAR LEVEL</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (empty($students)): ?>

                                        <tr>
                                            <td colspan="4" class="report-empty">
                                                No student records found.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($students as $student): ?>

                                            <tr>

                                                <td>
                                                    <?php echo e($student['studnum']); ?>
                                                </td>

                                                <td>
                                                    <?php
                                                    echo e(trim(
                                                        $student['fname'] . ' ' .
                                                        $student['minitial'] . ' ' .
                                                        $student['lname']
                                                    ));
                                                    ?>
                                                </td>

                                                <td>
                                                    <?php echo e($student['course']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($student['yearlvl']); ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>


                        <div class="report-record-count">

                            Total student records:

                            <strong>
                                <?php echo count($students); ?>
                            </strong>

                        </div>


                    <!-- =================================
                         SUBJECT DIRECTORY
                    ================================== -->

                    <?php elseif ($reportType === 'subjects'): ?>

                        <div class="report-table-wrapper">

                            <table class="report-table">

                                <thead>
                                    <tr>
                                        <th>SUBJECT CODE</th>
                                        <th>SUBJECT TITLE</th>
                                        <th>UNITS</th>
                                        <th>INSTRUCTOR</th>
                                        <th>SCHEDULE</th>
                                        <th>ROOM</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (empty($subjects)): ?>

                                        <tr>
                                            <td colspan="6" class="report-empty">
                                                No subject records found.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($subjects as $subject): ?>

                                            <tr>

                                                <td>
                                                    <?php echo e($subject['subjectcode']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($subject['subjecttitle']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($subject['numofunits']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($subject['instructor']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($subject['day']); ?>
                                                    <?php echo e($subject['time']); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($subject['room']); ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>


                        <div class="report-record-count">

                            Total subject records:

                            <strong>
                                <?php echo count($subjects); ?>
                            </strong>

                        </div>


                    <!-- =================================
                         ENROLLMENT RECORDS
                    ================================== -->

                    <?php elseif ($reportType === 'enrollments'): ?>

                        <!-- ENROLLMENT FILTERS -->

                        <form method="GET" class="report-filter-form">

                            <input
                                type="hidden"
                                name="type"
                                value="enrollments"
                            >

                            <div>

                                <label for="academic_year">
                                    Academic Year
                                </label>

                                <input
                                    type="text"
                                    name="academic_year"
                                    id="academic_year"
                                    placeholder="e.g. 2026-2027"
                                    value="<?php echo e($academicYear); ?>"
                                >

                            </div>


                            <div>

                                <label for="semester">
                                    Semester
                                </label>

                                <select
                                    name="semester"
                                    id="semester"
                                >

                                    <option value="">
                                        All Semesters
                                    </option>

                                    <option
                                        value="1st Sem"
                                        <?php echo $semester === '1st Sem' ? 'selected' : ''; ?>
                                    >
                                        1st Semester
                                    </option>

                                    <option
                                        value="2nd Sem"
                                        <?php echo $semester === '2nd Sem' ? 'selected' : ''; ?>
                                    >
                                        2nd Semester
                                    </option>

                                    <option
                                        value="Summer"
                                        <?php echo $semester === 'Summer' ? 'selected' : ''; ?>
                                    >
                                        Summer
                                    </option>

                                </select>

                            </div>


                            <button
                                type="submit"
                                class="report-filter-button"
                            >
                                Apply Filters
                            </button>


                            <a
                                href="report.php?type=enrollments"
                                class="report-reset-button"
                            >
                                Reset
                            </a>

                        </form>


                        <!-- ENROLLMENT TABLE -->

                        <div class="report-table-wrapper">

                            <table class="report-table enrollment-report-table">

                                <thead>
                                    <tr>
                                        <th>STUDENT</th>
                                        <th>STUDENT NUMBER</th>
                                        <th>SUBJECT CODES</th>
                                        <th>UNITS</th>
                                        <th>SEMESTER</th>
                                        <th>ACADEMIC YEAR</th>
                                        <th>STATUS</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (empty($enrollments)): ?>

                                        <tr>
                                            <td colspan="7" class="report-empty">
                                                No enrollment records found for the selected filters.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($enrollments as $enrollment): ?>

                                            <?php
                                            $studentName = 'Student record unavailable';

                                            if (!empty($enrollment['fname'])) {
                                                $studentName = trim(
                                                    $enrollment['fname'] . ' ' .
                                                    $enrollment['minitial'] . ' ' .
                                                    $enrollment['lname']
                                                );
                                            }

                                            $status = $enrollment['application_status'] ?? (((string)$enrollment['approved'] === '0') ? 'Pending' : 'Approved');

                                            $subjectCodes = trim(
                                                (string)$enrollment['subjects'],
                                                ', '
                                            );
                                            ?>

                                            <tr>

                                                <td>
                                                    <?php echo e($studentName); ?>
                                                </td>

                                                <td>
                                                    <?php echo e($enrollment['studentID']); ?>
                                                </td>

                                                <td class="report-subject-codes">
                                                    <?php
                                                    echo e(
                                                        str_replace(
                                                            ',',
                                                            ', ',
                                                            $subjectCodes
                                                        )
                                                    );
                                                    ?>
                                                </td>

                                                <td>
                                                    <?php echo e($enrollment['totalunits']); ?>
                                                </td>

                                                <td>
                                                    <?php
                                                    echo !empty($enrollment['semester'])
                                                        ? e($enrollment['semester'])
                                                        : 'Not recorded';
                                                    ?>
                                                </td>

                                                <td>
                                                    <?php
                                                    echo !empty($enrollment['academic_year'])
                                                        ? e($enrollment['academic_year'])
                                                        : 'Not recorded';
                                                    ?>
                                                </td>

                                                <td>

                                                    <span class="report-status <?php echo $status === 'Pending' ? 'pending' : 'approved'; ?>">
                                                        <?php echo e($status); ?>
                                                    </span>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>


                        <div class="report-record-count">

                            Matching enrollment records:

                            <strong>
                                <?php echo number_format($enrollmentResultCount); ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- =========================================
             FOOTER
        ========================================== -->

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Official Administrative Reports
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


    // Close when clicking the backdrop
    overlay.addEventListener('click', closeMenu);


    // Close when pressing Escape
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMenu();
        }

    });

    // Close after selecting a navigation link
    sidebar.querySelectorAll('a').forEach(function (link) {

        link.addEventListener('click', closeMenu);

    });

    // Close when returning to desktop layout
    window.addEventListener('resize', function () {

        if (window.innerWidth > 760) {
            closeMenu();
        }

    });

});
</script>

</body>
</html>
