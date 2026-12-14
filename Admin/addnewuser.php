
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

require_once __DIR__.'/../shared/academic.php';
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$errorMessage = '';
$successMessage = '';

$username = '';
$password = '';

$course = 'bsit';
$yrlvlsec = '';
$snum = '';

$fname = '';
$minitial = '';
$lname = '';

$gender = '';
$bdate = '';

$address = '';
$cnum = '';
$email = '';

$fathername = '';
$mothername = '';
$guardianname = '';

$civilstatus = 'single';
$bplace = '';

$elemschool = '';
$yrelem = date('Y');
$hsschool = '';
$yrgradhs = date('Y');
$lastschool = '';
$yrlast = date('Y');
$gradaddresslast = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    // Account details
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // College details
    $course = strtolower(course($_POST['course'] ?? ''));
    $yrlvlsec = trim($_POST['yrlvlsec'] ?? '');

    // Personal details
    $fname = namefmt($_POST['fname'] ?? '');
    $minitial = namefmt($_POST['minitial'] ?? '');
    $lname = namefmt($_POST['lname'] ?? '');

    $gender = trim($_POST['gender'] ?? '');
    $bdate = trim($_POST['bdate'] ?? '');

    // Contact details
    $address = trim($_POST['address'] ?? '');
    $cnum = mobilefmt($_POST['cnumber'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Family details
    $fathername = trim($_POST['fathername'] ?? '');
    $mothername = trim($_POST['mothername'] ?? '');
    $guardianname = trim($_POST['guardianname'] ?? '');

    $civilstatus = trim($_POST['cstatus'] ?? 'single');
    $bplace = trim($_POST['bplace'] ?? '');

    // Educational background
    $elemschool = trim($_POST['elemschool'] ?? '');
    $yrelem = trim($_POST['yrgradelem'] ?? date('Y'));

    $hsschool = trim($_POST['hschool'] ?? '');
    $yrgradhs = trim($_POST['yrgradhs'] ?? date('Y'));

    $lastschool = trim($_POST['lastschool'] ?? '');
    $yrlast = trim($_POST['yrlast'] ?? date('Y'));

    $gradaddresslast = trim($_POST['address2'] ?? '');

    $currentYear = (int)date('Y');

    $requiredFields = [
        $username,
        $password,
        $course,
        $yrlvlsec,
        $fname,
        $lname
    ];

    if (in_array('', $requiredFields, true)) {

        $errorMessage = 'Please complete all required fields.';

    } elseif (!validname($fname)||!validname($lname)||!validname($minitial,true)) {
        $errorMessage = 'Enter valid student names.';
    } elseif (strlen($username) > 50) {

        $errorMessage = 'Username must not exceed 50 characters.';

    } elseif (strlen($password) > 50) {

        $errorMessage = 'Password must not exceed 50 characters.';

    } elseif (!yearlevel($yrlvlsec)) {
        $errorMessage = 'Enter a valid year level (1–4 or I–IV).';
    } elseif (!knowncourse($course)) {

        $errorMessage = 'Please select a valid course.';

    } elseif (
        strlen($yrlvlsec) > 100 ||
        strlen($fname) > 100 ||
        strlen($minitial) > 100 ||
        strlen($lname) > 100
    ) {

        $errorMessage = 'Some student details exceed the allowed character limit.';

    } elseif (!in_array($gender, ['', 'male', 'female'], true)) {

        $errorMessage = 'Please select a valid gender.';

    } elseif (!in_array($civilstatus, ['single', 'married', 'widow'], true)) {

        $errorMessage = 'Please select a valid civil status.';

    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errorMessage = 'Please enter a valid email address.';

    } elseif (strlen($email) > 254) {

        $errorMessage = 'Email address must not exceed 255 characters.';

    } elseif ($cnum !== '' && !validmobile($cnum)) {

        $errorMessage = 'Please enter a valid contact number in Philippine mobile format (09XXXXXXXXX or +639XXXXXXXXX).';

    } elseif ($bdate !== '' && (
        !DateTime::createFromFormat('!Y-m-d', $bdate) ||
        DateTime::createFromFormat('!Y-m-d', $bdate)->format('Y-m-d') !== $bdate ||
        $bdate > date('Y-m-d')
    )) {

        $errorMessage = 'Please enter a valid birth date.';

    } elseif (
        !ctype_digit($yrelem) ||
        (int)$yrelem < 1990 ||
        (int)$yrelem > $currentYear
    ) {

        $errorMessage = 'Please select a valid elementary graduation year.';

    } elseif (
        !ctype_digit($yrgradhs) ||
        (int)$yrgradhs < 1990 ||
        (int)$yrgradhs > $currentYear
    ) {

        $errorMessage = 'Please select a valid high school graduation year.';

    } elseif (
        !ctype_digit($yrlast) ||
        (int)$yrlast < 1990 ||
        (int)$yrlast > $currentYear
    ) {

        $errorMessage = 'Please select a valid year graduated.';

    } else {

        $lengthChecks = [
            'Address' => [$address, 500],
            'Father name' => [$fathername, 100],
            'Mother name' => [$mothername, 100],
            'Guardian name' => [$guardianname, 100],
            'Birth place' => [$bplace, 100],
            'Elementary school' => [$elemschool, 100],
            'High school' => [$hsschool, 100],
            'Last school attended' => [$lastschool, 100],
            'Last school address' => [$gradaddresslast, 100]
        ];

        foreach ($lengthChecks as $field => $details) {

            if (strlen($details[0]) > $details[1]) {
                $errorMessage = $field . ' must not exceed ' . $details[1] . ' characters.';
                break;
            }
        }

        if ($errorMessage === '') {

            $checkUserSQL = "
                SELECT ID
                FROM usertbl
                WHERE username = ?
                LIMIT 1
            ";

            $checkUserStmt = mysqli_prepare($conn, $checkUserSQL);

            if (!$checkUserStmt) {

                $errorMessage = 'Unable to validate the username. Please try again.';

                error_log(mysqli_error($conn));

            } else {

                mysqli_stmt_bind_param($checkUserStmt, "s", $username);

                mysqli_stmt_execute($checkUserStmt);
                mysqli_stmt_store_result($checkUserStmt);

                if (mysqli_stmt_num_rows($checkUserStmt) > 0) {
                    $errorMessage = 'Username already exists. Please choose another username.';
                }

                mysqli_stmt_close($checkUserStmt);
            }
        }

        if ($errorMessage === '') {

            $fullname = trim($fname . ' ' . $minitial . ' ' . $lname);

            if (strlen($fullname) > 100) {

                $errorMessage = 'The complete student name must not exceed 100 characters.';

            } else {

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                mysqli_begin_transaction($conn);

                try {

                    // CREATE USER ACCOUNT

                    $userSQL = "
                        INSERT INTO usertbl
                        (
                            username,
                            password,
                            fullname,
                            user_type
                        )
                        VALUES (?, ?, ?, 'student')
                    ";

                    $userStmt = mysqli_prepare($conn, $userSQL);

                    if (!$userStmt) {
                        throw new Exception('Unable to prepare user registration.');
                    }

                    mysqli_stmt_bind_param(
                        $userStmt,
                        "sss",
                        $username,
                        $hashedPassword,
                        $fullname
                    );

                    if (!mysqli_stmt_execute($userStmt)) {
                        throw new Exception('Username may already exist.');
                    }

                    $newUserID = mysqli_insert_id($conn);

                    mysqli_stmt_close($userStmt);

                    // CREATE STUDENT RECORD

                    $studentSQL = "
                        INSERT INTO studenttbl
                        (
                            accountID,
                            studnum,
                            fname,
                            minitial,
                            lname,
                            address,
                            contact,
                            emailaddress,
                            birthdate,
                            course,
                            yearlvl,
                            gender,
                            fathername,
                            mothername,
                            guardianname,
                            birthplace,
                            civilstatus,
                            elemschool,
                            dategradelem,
                            hsschool,
                            datehsgrad,
                            lastgrad,
                            datelastgrad,
                            addresslastgrad
                        )
                        VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                        )
                    ";

                    $studentStmt = mysqli_prepare($conn, $studentSQL);

                    if (!$studentStmt) {
                        throw new Exception('Unable to prepare student registration.');
                    }

                    $accountID = (string)$newUserID;

                    // Temporary value because studnum is NOT NULL.
                    $temporaryStudentNumber = 'T' . bin2hex(random_bytes(5));

                    mysqli_stmt_bind_param(
                        $studentStmt,
                        "ssssssssssssssssssssssss",
                        $accountID,
                        $temporaryStudentNumber,
                        $fname,
                        $minitial,
                        $lname,
                        $address,
                        $cnum,
                        $email,
                        $bdate,
                        $course,
                        $yrlvlsec,
                        $gender,
                        $fathername,
                        $mothername,
                        $guardianname,
                        $bplace,
                        $civilstatus,
                        $elemschool,
                        $yrelem,
                        $hsschool,
                        $yrgradhs,
                        $lastschool,
                        $yrlast,
                        $gradaddresslast
                    );

                    if (!mysqli_stmt_execute($studentStmt)) {
                        throw new Exception('Unable to save student information.');
                    }

                    // Get the automatically generated studenttbl ID.
                    $newStudentID = mysqli_insert_id($conn);

                    // Generate the student number using the current year and ID.
                    $generatedStudentNumber = date('Y') . '-' .
                        str_pad((string)$newStudentID, 3, '0', STR_PAD_LEFT);

                    if (strlen($generatedStudentNumber) > 11) {
                        throw new Exception('The generated student number exceeds the database column limit.');
                    }

                    // Check if this number is already assigned.
                    $checkGeneratedSQL = "
                        SELECT ID
                        FROM studenttbl
                        WHERE studnum = ? AND ID <> ?
                        LIMIT 1
                    ";

                    $checkGeneratedStmt = mysqli_prepare($conn, $checkGeneratedSQL);

                    if (!$checkGeneratedStmt) {
                        throw new Exception('Unable to verify the generated student number.');
                    }

                    mysqli_stmt_bind_param(
                        $checkGeneratedStmt,
                        "si",
                        $generatedStudentNumber,
                        $newStudentID
                    );

                    mysqli_stmt_execute($checkGeneratedStmt);
                    mysqli_stmt_store_result($checkGeneratedStmt);

                    if (mysqli_stmt_num_rows($checkGeneratedStmt) > 0) {
                        mysqli_stmt_close($checkGeneratedStmt);
                        throw new Exception('The generated student number is already assigned to an existing student. Please try again.');
                    }

                    mysqli_stmt_close($checkGeneratedStmt);

                    // Update the student record with the generated number.
                    $updateStudentSQL = "
                        UPDATE studenttbl
                        SET studnum = ?
                        WHERE ID = ? AND accountID = ?
                    ";

                    $updateStudentStmt = mysqli_prepare($conn, $updateStudentSQL);

                    if (!$updateStudentStmt) {
                        throw new Exception('Unable to prepare student number generation.');
                    }

                    mysqli_stmt_bind_param(
                        $updateStudentStmt,
                        "sis",
                        $generatedStudentNumber,
                        $newStudentID,
                        $accountID
                    );

                    if (
                        !mysqli_stmt_execute($updateStudentStmt) ||
                        mysqli_stmt_affected_rows($updateStudentStmt) !== 1
                    ) {
                        throw new Exception('Unable to assign the generated student number.');
                    }

                    mysqli_stmt_close($updateStudentStmt);
                    mysqli_stmt_close($studentStmt);

                    // COMMIT BOTH RECORDS

                    mysqli_commit($conn);

                    header(
                        'Location: addnewuser.php?status=success&student_number=' .
                        urlencode($generatedStudentNumber)
                    );

                    exit;

                } catch (Throwable $e) {

                    mysqli_rollback($conn);

                    $errorMessage = 'Unable to register the student. Please check the information and try again.';

                    error_log('Student registration error: ' . $e->getMessage());
                }
            }
        }
    }
}

// SUCCESS MESSAGE AFTER REDIRECT

if (isset($_GET['status']) && $_GET['status'] === 'success') {

    $successMessage = 'Successfully created a new student account.';

    if (!empty($_GET['student_number'])) {
        $successMessage .= ' Assigned student number: ' . $_GET['student_number'];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Student | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=12">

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

        <section class="admin-page-content">

            <div class="subject-form-intro">

                <div>

                    <span class="management-eyebrow">
                        STUDENT MANAGEMENT
                    </span>

                    <h1>Register New Student</h1>

                    <p>
                        Create a student account and enter the student's
                        academic, personal, family, and educational information.
                    </p>

                </div>

                <a
                    href="userreg.php"
                    class="subject-back-link"
                >
                    Back to Students
                </a>

            </div>

            <?php if ($successMessage !== ''): ?>

                <div class="subject-alert subject-alert-success">

                    <span class="alert-symbol">✓</span>

                    <span>
                        <?php echo e($successMessage); ?>
                    </span>

                </div>

            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>

                <div class="subject-alert subject-alert-error">

                    <span class="alert-symbol">!</span>

                    <span>
                        <?php echo e($errorMessage); ?>
                    </span>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                action="addnewuser.php"
                class="subject-form"
            >

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">01</span>

                        <div>

                            <h2>Account Details</h2>

                            <p>
                                Create the student's login credentials.
                            </p>

                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="username">
                                Username <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                maxlength="50"
                                placeholder="Enter username"
                                value="<?php echo e($username); ?>"
                                required
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="password">
                                Password <span>*</span>
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                maxlength="50"
                                placeholder="Create password"
                                required
                            >

                        </div>

                    </div>

                </div>

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">02</span>

                        <div>

                            <h2>College Details</h2>

                            <p>
                                Enter the student's university enrollment information.
                            </p>

                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="snum">
                                Student Number
                            </label>

                            <input
                                type="text"
                                id="snum"
                                value="Generated automatically after registration"
                                readonly
                                aria-describedby="studentNumberNote"
                            >

                            <small id="studentNumberNote">
                                The system will assign a unique student number when you save this record.
                            </small>

                        </div>

                        <div class="subject-form-group">

                            <label for="course">
                                Course <span>*</span>
                            </label>

                            <input name="course" id="course" list="course-options" required value="<?=e(strtoupper($course))?>"><datalist id="course-options"><option value="BSIT"><option value="BSCS"><option value="BSED"><option value="Bachelor of Science in Information Technology"><option value="Bachelor of Science in Computer Science"><option value="Bachelor of Secondary Education"></datalist>

                        </div>

                        <div class="subject-form-group">

                            <label for="yrlvlsec">
                                Section / Year Level <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="yrlvlsec"
                                name="yrlvlsec"
                                maxlength="50"
                                placeholder="e.g. 1A, 2B, 3A"
                                value="<?php echo e($yrlvlsec); ?>"
                                required
                            >

                        </div>

                    </div>

                </div>

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">03</span>

                        <div>

                            <h2>Personal Details</h2>

                            <p>
                                Provide the student's personal information.
                            </p>

                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="fname">
                                First Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="fname"
                                name="fname"
                                maxlength="50"
                                placeholder="Enter first name"
                                value="<?php echo e($fname); ?>"
                                required
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="minitial">
                                Middle Initial
                            </label>

                            <input
                                type="text"
                                id="minitial"
                                name="minitial"
                                maxlength="5"
                                placeholder="Middle initial"
                                value="<?php echo e($minitial); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="lname">
                                Last Name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="lname"
                                name="lname"
                                maxlength="50"
                                placeholder="Enter last name"
                                value="<?php echo e($lname); ?>"
                                required
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="gender">
                                Sex
                            </label>

                            <select name="gender" id="gender">

                                <option value="">
                                    Select sex
                                </option>

                                <option
                                    value="male"
                                    <?php echo $gender === 'male' ? 'selected' : ''; ?>
                                >
                                    Male
                                </option>

                                <option
                                    value="female"
                                    <?php echo $gender === 'female' ? 'selected' : ''; ?>
                                >
                                    Female
                                </option>

                            </select>

                        </div>

                        <div class="subject-form-group">

                            <label for="bdate">
                                Birth Date
                            </label>

                            <input
                                type="date"
                                id="bdate"
                                name="bdate"
                                value="<?php echo e($bdate); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="bplace">
                                Birth Place
                            </label>

                            <input
                                type="text"
                                id="bplace"
                                name="bplace"
                                maxlength="50"
                                placeholder="Enter birth place"
                                value="<?php echo e($bplace); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="cstatus">
                                Civil Status
                            </label>

                            <select name="cstatus" id="cstatus">

                                <option
                                    value="single"
                                    <?php echo $civilstatus === 'single' ? 'selected' : ''; ?>
                                >
                                    Single
                                </option>

                                <option
                                    value="married"
                                    <?php echo $civilstatus === 'married' ? 'selected' : ''; ?>
                                >
                                    Married
                                </option>

                                <option
                                    value="widow"
                                    <?php echo $civilstatus === 'widow' ? 'selected' : ''; ?>
                                >
                                    Widow
                                </option>

                            </select>

                        </div>

                        <div class="subject-form-group subject-form-full">

                            <label for="address">
                                Complete Address
                            </label>

                            <textarea
                                name="address"
                                id="address"
                                rows="3"
                                placeholder="Enter complete home address"
                            ><?php echo e($address); ?></textarea>

                        </div>

                        <div class="subject-form-group">

                            <label for="cnumber">
                                Contact Number
                            </label>

                            <input
                                type="tel"
                                id="cnumber"
                                name="cnumber"
                                maxlength="18"
                                placeholder="e.g. 09XXXXXXXXX"
                                value="<?php echo e($cnum); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="email">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="example@email.com"
                                value="<?php echo e($email); ?>"
                            >

                        </div>

                    </div>

                </div>

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">04</span>

                        <div>

                            <h2>Family and Guardian Information</h2>

                            <p>
                                Enter the names of the student's family members
                                and designated guardian.
                            </p>

                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="fathername">
                                Father's Name
                            </label>

                            <input
                                type="text"
                                id="fathername"
                                name="fathername"
                                maxlength="50"
                                placeholder="Enter father's name"
                                value="<?php echo e($fathername); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="mothername">
                                Mother's Name
                            </label>

                            <input
                                type="text"
                                id="mothername"
                                name="mothername"
                                maxlength="50"
                                placeholder="Enter mother's name"
                                value="<?php echo e($mothername); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="guardianname">
                                Guardian's Name
                            </label>

                            <input
                                type="text"
                                id="guardianname"
                                name="guardianname"
                                maxlength="50"
                                placeholder="Enter guardian's name"
                                value="<?php echo e($guardianname); ?>"
                            >

                        </div>

                    </div>

                </div>

                <div class="subject-form-section">

                    <div class="subject-form-section-heading">

                        <span class="form-section-number">05</span>

                        <div>

                            <h2>Educational Background</h2>

                            <p>
                                Record the student's previous educational institutions.
                            </p>

                        </div>

                    </div>

                    <div class="subject-form-grid">

                        <div class="subject-form-group">

                            <label for="elemschool">
                                Elementary School
                            </label>

                            <input
                                type="text"
                                id="elemschool"
                                name="elemschool"
                                placeholder="Enter elementary school"
                                value="<?php echo e($elemschool); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="yrgradelem">
                                Elementary Year Graduated
                            </label>

                            <select name="yrgradelem" id="yrgradelem">

                                <?php for ($year = (int)date('Y'); $year >= 1990; $year--): ?>

                                    <option
                                        value="<?php echo $year; ?>"
                                        <?php echo (string)$yrelem === (string)$year ? 'selected' : ''; ?>
                                    >
                                        <?php echo $year; ?>
                                    </option>

                                <?php endfor; ?>

                            </select>

                        </div>

                        <div class="subject-form-group">

                            <label for="hschool">
                                High School
                            </label>

                            <input
                                type="text"
                                id="hschool"
                                name="hschool"
                                placeholder="Enter high school"
                                value="<?php echo e($hsschool); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="yrgradhs">
                                High School Year Graduated
                            </label>

                            <select name="yrgradhs" id="yrgradhs">

                                <?php for ($year = (int)date('Y'); $year >= 1990; $year--): ?>

                                    <option
                                        value="<?php echo $year; ?>"
                                        <?php echo (string)$yrgradhs === (string)$year ? 'selected' : ''; ?>
                                    >
                                        <?php echo $year; ?>
                                    </option>

                                <?php endfor; ?>

                            </select>

                        </div>

                        <div class="subject-form-group">

                            <label for="lastschool">
                                School Last Attended
                            </label>

                            <input
                                type="text"
                                id="lastschool"
                                name="lastschool"
                                placeholder="Enter last school attended"
                                value="<?php echo e($lastschool); ?>"
                            >

                        </div>

                        <div class="subject-form-group">

                            <label for="yrlast">
                                Year Graduated
                            </label>

                            <select name="yrlast" id="yrlast">

                                <?php for ($year = (int)date('Y'); $year >= 1990; $year--): ?>

                                    <option
                                        value="<?php echo $year; ?>"
                                        <?php echo (string)$yrlast === (string)$year ? 'selected' : ''; ?>
                                    >
                                        <?php echo $year; ?>
                                    </option>

                                <?php endfor; ?>

                            </select>

                        </div>

                        <div class="subject-form-group subject-form-full">

                            <label for="address2">
                                Address of Last School Attended
                            </label>

                            <textarea
                                name="address2"
                                id="address2"
                                rows="3"
                                placeholder="Enter the school's complete address"
                            ><?php echo e($gradaddresslast); ?></textarea>

                        </div>

                    </div>

                </div>

                <div class="subject-form-actions">

                    <a
                        href="userreg.php"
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
                        Create Student Account
                    </button>

                </div>

            </form>

        </section>

        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>
                Student Management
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

});
</script>

</body>
</html>
