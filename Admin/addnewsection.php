
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Initialize form values
$course = 'bsit';
$sectionName = '';
$yearLevel = '1';
$minNum = '';
$maxNum = '';

$errors = [];
$successMessage = '';

$courses = [];

// Retrieve available courses
$courseQuery = mysqli_query(
    $conn,
    "SELECT course_title FROM courses_tbl ORDER BY course_title ASC"
);

if ($courseQuery) {
    while ($row = mysqli_fetch_assoc($courseQuery)) {
        $courses[] = $row['course_title'];
    }
} else {
    error_log('Course retrieval error: ' . mysqli_error($conn));
    $errors[] = 'Unable to retrieve available courses.';
}

// Display success message after redirect
if (isset($_GET['status']) && $_GET['status'] === 'success') {
    $successMessage = 'Successfully created the new section.';
}

// Process section registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $course = trim($_POST['course'] ?? '');
    $sectionName = trim($_POST['section_name'] ?? '');
    $yearLevel = trim($_POST['yr_level'] ?? '');
    $minNum = trim($_POST['min_num'] ?? '');
    $maxNum = trim($_POST['max_num'] ?? '');

    // Validate selected course
    if (!in_array($course, $courses, true)) {
        $errors[] = 'Please select a valid course.';
    }

    // Validate section name
    if ($sectionName === '') {
        $errors[] = 'Section name is required.';
    } elseif (strlen($sectionName) > 100) {
        $errors[] = 'Section name must not exceed 100 characters.';
    }

    // Validate year level
    $validYearLevels = ['1', '2', '3', '4'];

    if (!in_array($yearLevel, $validYearLevels, true)) {
        $errors[] = 'Please select a valid year level.';
    }

    // Validate minimum students
    if ($minNum === '' || filter_var($minNum, FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Please enter a valid minimum number of students.';
    } elseif ((int)$minNum < 0) {
        $errors[] = 'Minimum number of students cannot be negative.';
    }

    // Validate maximum students
    if ($maxNum === '' || filter_var($maxNum, FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Please enter a valid maximum number of students.';
    } elseif ((int)$maxNum < 1) {
        $errors[] = 'Maximum number of students must be at least 1.';
    }

    // Validate capacity
    if (
        $minNum !== '' &&
        $maxNum !== '' &&
        is_numeric($minNum) &&
        is_numeric($maxNum) &&
        (int)$maxNum < (int)$minNum
    ) {
        $errors[] = 'Maximum number of students cannot be lower than the minimum number.';
    }

    // Insert section
    if (empty($errors)) {

        $minValue = (int)$minNum;
        $maxValue = (int)$maxNum;

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO sections_tbl
                (section_name, section_course, yr_level, max_num, min_num)
             VALUES (?, ?, ?, ?, ?)"
        );

        if (!$stmt) {

            $errors[] = 'Unable to prepare the section registration. Please try again.';
            error_log('Section registration prepare error: ' . mysqli_error($conn));

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                'sssii',
                $sectionName,
                $course,
                $yearLevel,
                $maxValue,
                $minValue
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header('Location: addnewsection.php?status=success');
                exit;

            } else {

                $errors[] = 'Unable to register the section. Please try again.';
                error_log('Section registration error: ' . mysqli_stmt_error($stmt));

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
    <title>Add New Section | NumberOne University</title>
    <link rel="stylesheet" href="style.css?v=11">
</head>

<body>

<div class="admin-layout" id="adminLayout">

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

    <button
        type="button"
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-label="Close navigation menu"
        tabindex="-1"
    ></button>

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

    <main class="admin-main">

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

                        <strong>Section Management</strong>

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

        <section class="admin-page-content">

            <div class="subject-form-intro">

                <div>

                    <span class="management-eyebrow">
                        ACADEMIC MANAGEMENT
                    </span>

                    <h1>Add New Section</h1>

                    <p>
                        Register a new academic section and configure
                        its student capacity.
                    </p>

                </div>

                <a
                    href="adminindex.php"
                    class="subject-back-link"
                >
                    Back to Dashboard
                </a>

            </div>

            <?php if ($successMessage !== ''): ?>

                <div class="subject-alert subject-alert-success">

                    <span class="alert-symbol">✓</span>

                    <?php echo e($successMessage); ?>

                </div>

            <?php endif; ?>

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

            <form
                method="POST"
                action=""
                class="subject-form"
            >

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">01</span>

                        <div>
                            <h2>Section Information</h2>

                            <p>
                                Provide the course and section details.
                            </p>
                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="course">
                                Course <span>*</span>
                            </label>

                            <select
                                name="course"
                                id="course"
                                required
                            >

                                <option value="">Select a course</option>

                                <?php foreach ($courses as $courseOption): ?>

                                    <option
                                        value="<?php echo e($courseOption); ?>"
                                        <?php echo $course === $courseOption ? 'selected' : ''; ?>
                                    >
                                        <?php echo e(strtoupper($courseOption)); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="subject-form-group">

                            <label for="section_name">
                                Section Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                name="section_name"
                                id="section_name"
                                maxlength="100"
                                placeholder="e.g. BSIT 1A"
                                value="<?php echo e($sectionName); ?>"
                                required
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="yr_level">
                                Section Year Level <span>*</span>
                            </label>

                            <select
                                name="yr_level"
                                id="yr_level"
                                required
                            >

                                <option value="1" <?php echo $yearLevel === '1' ? 'selected' : ''; ?>>
                                    1st Year
                                </option>

                                <option value="2" <?php echo $yearLevel === '2' ? 'selected' : ''; ?>>
                                    2nd Year
                                </option>

                                <option value="3" <?php echo $yearLevel === '3' ? 'selected' : ''; ?>>
                                    3rd Year
                                </option>

                                <option value="4" <?php echo $yearLevel === '4' ? 'selected' : ''; ?>>
                                    4th Year
                                </option>

                            </select>

                        </div>

                    </div>

                </div>

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">02</span>

                        <div>
                            <h2>Student Capacity</h2>

                            <p>
                                Set the minimum and maximum number
                                of students for this section.
                            </p>
                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="min_num">
                                Minimum Number of Students <span>*</span>
                            </label>

                            <input
                                type="number"
                                name="min_num"
                                id="min_num"
                                min="0"
                                step="1"
                                placeholder="e.g. 15"
                                value="<?php echo e($minNum); ?>"
                                required
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="max_num">
                                Maximum Number of Students <span>*</span>
                            </label>

                            <input
                                type="number"
                                name="max_num"
                                id="max_num"
                                min="1"
                                step="1"
                                placeholder="e.g. 40"
                                value="<?php echo e($maxNum); ?>"
                                required
                            >

                        </div>

                    </div>

                </div>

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
                        Register Section
                    </button>

                </div>

            </form>

        </section>

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Section Management
            </span>

        </footer>

    </main>

</div>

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

    menuButton.addEventListener('click', function () {
        const isOpen = layout.classList.contains('sidebar-open');

        if (isOpen) {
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

});
</script>

</body>
</html>
