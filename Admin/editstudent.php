<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');
require_once __DIR__.'/../shared/academic.php';

/* ================================================
   HELPER FUNCTIONS
================================================ */

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function fieldValue($student, $field) {
    return htmlspecialchars(
        (string)($student[$field] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/* ================================================
   CSRF TOKEN
================================================ */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';

/* ================================================
   GET STUDENT ID
================================================ */

$studentID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentID || $studentID <= 0) {
    die('Invalid student ID.');
}

/* ================================================
   PROCESS FORM SUBMISSION
================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedStudentID = filter_input(
        INPUT_POST,
        'student_id',
        FILTER_VALIDATE_INT
    );

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!$postedStudentID || $postedStudentID !== $studentID) {
        $errorMessage = 'Invalid student record.';
    } elseif (
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $errorMessage = 'Invalid request. Please refresh the page and try again.';
    } else {

        /* Required fields */
        $fname = trim($_POST['fname'] ?? '');
        $lname = trim($_POST['lname'] ?? '');

        if (!validname($fname)||!validname($lname)||!validname($_POST['minitial']??'',true)) {
            $errorMessage = 'Enter valid first and last names and optional middle name.';
        } elseif (!knowncourse($_POST['course']??'') || !yearlevel($_POST['yearlvl']??'')) {
            $errorMessage = 'Enter a recognized course and valid year level.';
        } elseif (trim($_POST['emailaddress']??'')!=='' && !filter_var(trim($_POST['emailaddress']),FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Enter a valid email address.';
        } elseif (trim($_POST['contact']??'')!=='' && !validmobile($_POST['contact'])) {
            $errorMessage = 'Enter a valid Philippine mobile number.';
        } else {

            /* ================================================
               COLLECT FORM DATA
            ================================================ */

            $fields = [
                'fname',
                'minitial',
                'lname',
                'gender',
                'birthdate',
                'birthplace',
                'civilstatus',
                'address',
                'contact',
                'emailaddress',
                'course',
                'yearlvl',
                'elemschool',
                'dategradelem',
                'hsschool',
                'datehsgrad',
                'lastgrad',
                'datelastgrad',
                'addresslastgrad',
                'fathername',
                'mothername',
                'guardianname'
            ];

            $data = [];

            foreach ($fields as $field) {
                $data[$field] = trim($_POST[$field] ?? '');
            }

            foreach(['fname','minitial','lname'] as $field) $data[$field]=namefmt($data[$field]);
            $data['course']=strtolower(course($data['course']));
            $data['contact']=mobilefmt($data['contact']);
            /* Convert empty date values to NULL */
            $dateFields = [
                'birthdate',
                'dategradelem',
                'datehsgrad',
                'datelastgrad'
            ];

            foreach ($dateFields as $dateField) {
                if ($data[$dateField] === '') {
                    $data[$dateField] = null;
                }
            }

            /* ================================================
               UPDATE STUDENT RECORD

               NOTE:
               studnum is intentionally excluded.
               The student number remains system-generated.
            ================================================ */

            $sql = "UPDATE studenttbl SET
                        fname = ?,
                        minitial = ?,
                        lname = ?,
                        gender = ?,
                        birthdate = ?,
                        birthplace = ?,
                        civilstatus = ?,
                        address = ?,
                        contact = ?,
                        emailaddress = ?,
                        course = ?,
                        yearlvl = ?,
                        elemschool = ?,
                        dategradelem = ?,
                        hsschool = ?,
                        datehsgrad = ?,
                        lastgrad = ?,
                        datelastgrad = ?,
                        addresslastgrad = ?,
                        fathername = ?,
                        mothername = ?,
                        guardianname = ?
                    WHERE ID = ?";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                $errorMessage = 'Unable to prepare the update query.';
            } else {

                $values = array_values($data);
                $values[] = $studentID;

                /* 22 string values + 1 integer student ID */
                $types = str_repeat('s', count($fields)) . 'i';

                /* Bind parameters dynamically */
                $bindParams = [];
                $bindParams[] = $types;

                foreach ($values as $key => $value) {
                    $bindParams[] = &$values[$key];
                }

                call_user_func_array(
                    [$stmt, 'bind_param'],
                    $bindParams
                );

                if ($stmt->execute()) {

                    $stmt->close();

                    header(
                        "Location: viewstudent.php?id=" .
                        $studentID .
                        "&updated=1"
                    );

                    exit();

                } else {
                    $errorMessage = 'Unable to update student information. Please try again.';
                    $stmt->close();
                }
            }
        }
    }
}

/* ================================================
   GET STUDENT INFORMATION
================================================ */

$sql = "SELECT
            s.*,
            u.username
        FROM studenttbl s
        LEFT JOIN usertbl u
            ON s.accountID = u.ID
        WHERE s.ID = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die('Unable to retrieve student information.');
}

$stmt->bind_param("i", $studentID);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    die('Student record not found.');
}

$student = $result->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=12">

    <style>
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

        .record-eyebrow {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #A17A2D;
        }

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

        .record-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .record-field {
            min-width: 0;
        }

        .record-field label,
        .record-field .field-label {
            display: block;
            font-size: 10px;
            letter-spacing: 1px;
            font-weight: 800;
            color: #788395;
            margin-bottom: 7px;
        }

        .record-field strong,
        .record-field .field-value {
            display: block;
            color: #26364b;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .record-field input,
        .record-field select,
        .record-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #dce2ea;
            border-radius: 7px;
            background: #fff;
            color: #26364b;
            font: inherit;
            font-size: 14px;
        }

        .record-field input[readonly] {
            background: #f3f5f8;
            color: #788395;
            cursor: not-allowed;
        }

        .record-field textarea {
            min-height: 76px;
            resize: vertical;
        }

        .record-field input:focus,
        .record-field select:focus,
        .record-field textarea:focus {
            outline: 2px solid rgba(215,173,85,.25);
            border-color: #D7AD55;
        }

        .record-notice {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .record-error {
            background: #fff0ef;
            color: #9a3029;
        }

        .record-footer-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        @media(max-width:900px) {
            .record-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .student-record-content {
                padding: 24px 20px;
            }
        }

        @media(max-width:600px) {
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

    <main class="admin-main">

        <header class="admin-topbar">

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

        <section class="student-record-content">

            <div class="record-heading">

                <div>
                    <span class="record-eyebrow">UNIVERSITY RECORDS</span>

                    <h2>Edit Student Information</h2>

                    <p>
                        Update the selected student's personal,
                        academic, and family information.
                    </p>
                </div>

                <div class="record-actions">
                    <a
                        class="record-btn"
                        href="viewstudent.php?id=<?php echo (int)$student['ID']; ?>"
                    >
                        Cancel
                    </a>
                </div>

            </div>

            <?php if ($errorMessage !== ''): ?>

                <div class="record-notice record-error">
                    <?php echo e($errorMessage); ?>
                </div>

            <?php endif; ?>

            <!-- STUDENT ACCOUNT -->

            <div class="record-panel">

                <h3>Student Account</h3>

                <div class="record-grid">

                    <div class="record-field">
                        <span class="field-label">STUDENT NUMBER</span>
                        <strong><?php echo e($student['studnum']); ?></strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">ACCOUNT USERNAME</span>
                        <strong>
                            <?php echo e($student['username'] ?: 'No linked account'); ?>
                        </strong>
                    </div>

                    <div class="record-field">
                        <span class="field-label">NOTE</span>
                        <strong>
                            Student number is system-generated and cannot be changed here.
                        </strong>
                    </div>

                </div>

            </div>

            <form
                method="POST"
                action="editstudent.php?id=<?php echo (int)$student['ID']; ?>"
            >

                <input
                    type="hidden"
                    name="student_id"
                    value="<?php echo (int)$student['ID']; ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                >

                <!-- PERSONAL INFORMATION -->

                <div class="record-panel">

                    <h3>Personal Information</h3>

                    <div class="record-grid">

                        <div class="record-field">
                            <label for="studnum">STUDENT NUMBER</label>
                            <input
                                type="text"
                                id="studnum"
                                value="<?php echo fieldValue($student, 'studnum'); ?>"
                                readonly
                            >
                        </div>

                        <div class="record-field">
                            <label for="fname">FIRST NAME</label>
                            <input
                                type="text"
                                id="fname"
                                name="fname"
                                value="<?php echo fieldValue($student, 'fname'); ?>"
                                required
                            >
                        </div>

                        <div class="record-field">
                            <label for="minitial">MIDDLE INITIAL</label>
                            <input
                                type="text"
                                id="minitial"
                                name="minitial"
                                value="<?php echo fieldValue($student, 'minitial'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="lname">LAST NAME</label>
                            <input
                                type="text"
                                id="lname"
                                name="lname"
                                value="<?php echo fieldValue($student, 'lname'); ?>"
                                required
                            >
                        </div>

                        <div class="record-field">
                            <label for="gender">SEX</label>

                            <select id="gender" name="gender">

                                <option value="">Select sex</option>

                                <option
                                    value="male"
                                    <?php echo strtolower($student['gender'] ?? '') === 'male' ? 'selected' : ''; ?>
                                >
                                    Male
                                </option>

                                <option
                                    value="female"
                                    <?php echo strtolower($student['gender'] ?? '') === 'female' ? 'selected' : ''; ?>
                                >
                                    Female
                                </option>

                            </select>
                        </div>

                        <div class="record-field">
                            <label for="birthdate">BIRTH DATE</label>
                            <input
                                type="date"
                                id="birthdate"
                                name="birthdate"
                                value="<?php echo fieldValue($student, 'birthdate'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="birthplace">BIRTH PLACE</label>
                            <input
                                type="text"
                                id="birthplace"
                                name="birthplace"
                                value="<?php echo fieldValue($student, 'birthplace'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="civilstatus">CIVIL STATUS</label>
                            <input
                                type="text"
                                id="civilstatus"
                                name="civilstatus"
                                value="<?php echo fieldValue($student, 'civilstatus'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="address">ADDRESS</label>
                            <textarea
                                id="address"
                                name="address"
                            ><?php echo fieldValue($student, 'address'); ?></textarea>
                        </div>

                        <div class="record-field">
                            <label for="contact">CONTACT NUMBER</label>
                            <input
                                type="text"
                                id="contact"
                                name="contact"
                                value="<?php echo fieldValue($student, 'contact'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="emailaddress">EMAIL ADDRESS</label>
                            <input
                                type="email"
                                id="emailaddress"
                                name="emailaddress"
                                value="<?php echo fieldValue($student, 'emailaddress'); ?>"
                            >
                        </div>

                    </div>

                </div>

                <!-- ACADEMIC INFORMATION -->

                <div class="record-panel">

                    <h3>Academic Information</h3>

                    <div class="record-grid">

                        <div class="record-field">
                            <label for="course">COURSE / PROGRAM</label>
                            <input
                                type="text"
                                id="course"
                                name="course"
                                value="<?php echo fieldValue($student, 'course'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="yearlvl">YEAR LEVEL / SECTION</label>
                            <input
                                type="text"
                                id="yearlvl"
                                name="yearlvl"
                                value="<?php echo fieldValue($student, 'yearlvl'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="elemschool">ELEMENTARY SCHOOL</label>
                            <input
                                type="text"
                                id="elemschool"
                                name="elemschool"
                                value="<?php echo fieldValue($student, 'elemschool'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="dategradelem">ELEMENTARY GRADUATION DATE</label>
                            <input
                                type="date"
                                id="dategradelem"
                                name="dategradelem"
                                value="<?php echo fieldValue($student, 'dategradelem'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="hsschool">HIGH SCHOOL</label>
                            <input
                                type="text"
                                id="hsschool"
                                name="hsschool"
                                value="<?php echo fieldValue($student, 'hsschool'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="datehsgrad">HIGH SCHOOL GRADUATION DATE</label>
                            <input
                                type="date"
                                id="datehsgrad"
                                name="datehsgrad"
                                value="<?php echo fieldValue($student, 'datehsgrad'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="lastgrad">LAST SCHOOL ATTENDED</label>
                            <input
                                type="text"
                                id="lastgrad"
                                name="lastgrad"
                                value="<?php echo fieldValue($student, 'lastgrad'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="datelastgrad">LAST SCHOOL GRADUATION DATE</label>
                            <input
                                type="date"
                                id="datelastgrad"
                                name="datelastgrad"
                                value="<?php echo fieldValue($student, 'datelastgrad'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="addresslastgrad">LAST SCHOOL ADDRESS</label>
                            <textarea
                                id="addresslastgrad"
                                name="addresslastgrad"
                            ><?php echo fieldValue($student, 'addresslastgrad'); ?></textarea>
                        </div>

                    </div>

                </div>

                <!-- FAMILY INFORMATION -->

                <div class="record-panel">

                    <h3>Family Information</h3>

                    <div class="record-grid">

                        <div class="record-field">
                            <label for="fathername">FATHER NAME</label>
                            <input
                                type="text"
                                id="fathername"
                                name="fathername"
                                value="<?php echo fieldValue($student, 'fathername'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="mothername">MOTHER NAME</label>
                            <input
                                type="text"
                                id="mothername"
                                name="mothername"
                                value="<?php echo fieldValue($student, 'mothername'); ?>"
                            >
                        </div>

                        <div class="record-field">
                            <label for="guardianname">GUARDIAN NAME</label>
                            <input
                                type="text"
                                id="guardianname"
                                name="guardianname"
                                value="<?php echo fieldValue($student, 'guardianname'); ?>"
                            >
                        </div>

                    </div>

                </div>

                <!-- FORM ACTIONS -->

                <div class="record-footer-actions">

                    <a
                        class="record-btn"
                        href="viewstudent.php?id=<?php echo (int)$student['ID']; ?>"
                    >
                        Cancel
                    </a>

                    <button type="submit" class="record-btn primary">
                        Save Changes
                    </button>

                </div>

            </form>

        </section>

        <footer class="admin-page-footer">
            <span>© <?php echo date('Y'); ?> NumberOne University</span>
            <span>Student Records Management</span>
        </footer>

    </main>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const layout = document.getElementById('adminLayout');
    const menuButton = document.getElementById('mobileMenuButton');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('adminSidebar');

    if (layout && menuButton && overlay && sidebar) {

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

                layout.classList.add('sidebar-open');

                menuButton.setAttribute('aria-expanded', 'true');
                menuButton.setAttribute('aria-label', 'Close navigation menu');

                document.body.classList.add('menu-open');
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
