
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/logcheck.php');
require_once __DIR__.'/../shared/academic.php';
require_once(__DIR__ . '/includes/conn.php');

if (empty($_SESSION['userID'])) {
    header("Location: ../index.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$getID = $_SESSION['userID'];

/* GET STUDENT PROFILE */
$stmtProfile = mysqli_prepare(
    $conn,
    "SELECT * FROM studenttbl WHERE accountID = ? LIMIT 1"
);

if (!$stmtProfile) {
    die("Unable to retrieve student profile: " . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmtProfile, "s", $getID);
mysqli_stmt_execute($stmtProfile);

$profileResult = mysqli_stmt_get_result($stmtProfile);
$rows = mysqli_fetch_assoc($profileResult);

mysqli_stmt_close($stmtProfile);


/* GET ACCOUNT DETAILS */
$stmtAccount = mysqli_prepare(
    $conn,
    "SELECT * FROM usertbl WHERE ID = ? LIMIT 1"
);

if (!$stmtAccount) {
    die("Unable to retrieve account details: " . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmtAccount, "s", $getID);
mysqli_stmt_execute($stmtAccount);

$accountResult = mysqli_stmt_get_result($stmtAccount);
$rowacc = mysqli_fetch_assoc($accountResult);

mysqli_stmt_close($stmtAccount);


/* CHECK RECORDS */
if (!$rows || !$rowacc) {
    die("Student profile or account not found. Please contact the administrator.");
}


/* ACCOUNT DETAILS */
$username = $rowacc['username'];


/* COLLEGE DETAILS */
$course = course($rows['course']);
$yrlvlsec = $rows['yearlvl'];
$snum = $rows['studnum'];


/* PERSONAL DETAILS */
$fname = namefmt($rows['fname']);
$minitial = namefmt($rows['minitial']);
$lname = namefmt($rows['lname']);

$fullname = trim(
    $fname . ' ' .
    ($minitial ? $minitial . ' ' : '') .
    $lname
);

$gender = $rows['gender'];
$bdate = $rows['birthdate'];
$civilstatus = $rows['civilstatus'];
$bplace = $rows['birthplace'];

$address = $rows['address'];
$cnum = mobilefmt($rows['contact']);
$email = $rows['emailaddress'];


/* FAMILY DETAILS */
$fathername = $rows['fathername'];
$mothername = $rows['mothername'];
$guardianname = $rows['guardianname'];


/* EDUCATIONAL BACKGROUND */
$elemschool = $rows['elemschool'];
$yrelem = $rows['dategradelem'];

$hsschool = $rows['hsschool'];
$yrgradhs = $rows['datehsgrad'];

$lastschool = $rows['lastgrad'];
$yrlast = $rows['datelastgrad'];
$gradaddresslast = $rows['addresslastgrad'];

$initial = strtoupper(substr(trim($fname), 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | NumberOne University</title>

<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="studentprofile.css?v=2">
<link rel="stylesheet" href="student-shell.css?v=1">

<link rel="stylesheet" href="student-ui.css?v=3">
</head>

<body class="student-ui legacy-student">

<div class="profile-page">

<?php include __DIR__ . '/includes/header.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="profile-main">

        <!-- PAGE INTRO -->
        <section class="profile-intro">

            <div>
                <span class="profile-eyebrow">STUDENT PORTAL</span>

                <h1>My Profile</h1>

                <p>
                    Your personal and academic information in one place.
                    Review your registered student details below.
                </p>
            </div>

            <a href="changepass.php" class="change-password-button">
                <span class="lock-icon">⌑</span>
                Change Password
                <span class="button-arrow">→</span>
            </a>

        </section>


        <!-- STUDENT PROFILE BANNER -->
        <section class="student-profile-banner">

            <div class="banner-left">

                <div class="large-profile-avatar">
                    <?php echo e($initial); ?>
                </div>

                <div class="banner-student-details">

                    <span class="banner-label">REGISTERED STUDENT</span>

                    <h2><?php echo e($fullname); ?></h2>

                    <p>
                        <?php echo e($course); ?>
                        <span>•</span>
                        <?php echo e($yrlvlsec); ?>
                    </p>

                </div>

            </div>

            <div class="banner-student-number">

                <span>STUDENT NUMBER</span>

                <strong><?php echo e($snum); ?></strong>

            </div>

            <div class="banner-decoration">01</div>

        </section>


        <!-- ACCOUNT DETAILS -->
        <section class="profile-section">

            <div class="section-heading">

                <div class="section-number">01</div>

                <div>
                    <h2>Account Details</h2>
                    <p>Your university portal account information.</p>
                </div>

            </div>

            <div class="profile-card account-card">

                <div class="information-item">
                    <span>USERNAME</span>
                    <strong><?php echo e($username); ?></strong>
                </div>

                <div class="account-security">

                    <div class="security-icon">⌑</div>

                    <div>
                        <strong>Account Security</strong>
                        <p>Keep your password private and secure.</p>
                    </div>

                    <a href="changepass.php">Manage Password →</a>

                </div>

            </div>

        </section>


        <!-- COLLEGE DETAILS -->
        <section class="profile-section">

            <div class="section-heading">

                <div class="section-number">02</div>

                <div>
                    <h2>College Details</h2>
                    <p>Your current academic registration information.</p>
                </div>

            </div>

            <div class="profile-card information-grid">

                <div class="information-item">
                    <span>STUDENT NUMBER</span>
                    <strong><?php echo e($snum); ?></strong>
                </div>

                <div class="information-item">
                    <span>COURSE</span>
                    <strong><?php echo e($course); ?></strong>
                </div>

                <div class="information-item">
                    <span>YEAR LEVEL / SECTION</span>
                    <strong><?php echo e($yrlvlsec); ?></strong>
                </div>

            </div>

        </section>


        <!-- PERSONAL DETAILS -->
        <section class="profile-section">

            <div class="section-heading">

                <div class="section-number">03</div>

                <div>
                    <h2>Personal Details</h2>
                    <p>Your registered personal information.</p>
                </div>

            </div>

            <div class="profile-card">

                <div class="information-grid">

                    <div class="information-item">
                        <span>FIRST NAME</span>
                        <strong><?php echo e($fname); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>MIDDLE INITIAL</span>
                        <strong><?php echo e($minitial); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>LAST NAME</span>
                        <strong><?php echo e($lname); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>SEX</span>
                        <strong><?php echo e($gender); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>BIRTHDATE</span>
                        <strong><?php echo e($bdate); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>CIVIL STATUS</span>
                        <strong><?php echo e($civilstatus); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>BIRTHPLACE</span>
                        <strong><?php echo e($bplace); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>CONTACT NUMBER</span>
                        <strong><?php echo e($cnum); ?></strong>
                    </div>

                    <div class="information-item">
                        <span>EMAIL ADDRESS</span>
                        <strong><?php echo e($email); ?></strong>
                    </div>

                </div>

                <div class="information-divider"></div>

                <div class="information-item full-width">
                    <span>RESIDENTIAL ADDRESS</span>
                    <strong><?php echo e($address); ?></strong>
                </div>

            </div>

        </section>


        <!-- FAMILY DETAILS -->
        <section class="profile-section">

            <div class="section-heading">

                <div class="section-number">04</div>

                <div>
                    <h2>Family Information</h2>
                    <p>Registered parent and guardian information.</p>
                </div>

            </div>

            <div class="profile-card information-grid">

                <div class="information-item">
                    <span>FATHER'S NAME</span>
                    <strong><?php echo e($fathername); ?></strong>
                </div>

                <div class="information-item">
                    <span>MOTHER'S NAME</span>
                    <strong><?php echo e($mothername); ?></strong>
                </div>

                <div class="information-item">
                    <span>GUARDIAN'S NAME</span>
                    <strong><?php echo e($guardianname); ?></strong>
                </div>

            </div>

        </section>


        <!-- EDUCATIONAL BACKGROUND -->
        <section class="profile-section">

            <div class="section-heading">

                <div class="section-number">05</div>

                <div>
                    <h2>Educational Background</h2>
                    <p>Your previously attended schools and graduation details.</p>
                </div>

            </div>

            <div class="profile-card education-card">

                <div class="education-item">

                    <div class="education-marker">01</div>

                    <div class="education-details">

                        <span>ELEMENTARY EDUCATION</span>

                        <h3><?php echo e($elemschool); ?></h3>

                        <p>
                            Year Graduated:
                            <strong><?php echo e($yrelem); ?></strong>
                        </p>

                    </div>

                </div>


                <div class="education-item">

                    <div class="education-marker">02</div>

                    <div class="education-details">

                        <span>SECONDARY EDUCATION</span>

                        <h3><?php echo e($hsschool); ?></h3>

                        <p>
                            Year Graduated:
                            <strong><?php echo e($yrgradhs); ?></strong>
                        </p>

                    </div>

                </div>


                <div class="education-item">

                    <div class="education-marker">03</div>

                    <div class="education-details">

                        <span>LAST SCHOOL ATTENDED</span>

                        <h3><?php echo e($lastschool); ?></h3>

                        <p>
                            Year Graduated:
                            <strong><?php echo e($yrlast); ?></strong>
                        </p>

                        <div class="last-school-address">
                            <span>SCHOOL ADDRESS</span>
                            <strong><?php echo e($gradaddresslast); ?></strong>
                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- PROFILE REMINDER -->
        <div class="profile-reminder">

            <div class="reminder-icon">i</div>

            <div>
                <strong>Need to update your information?</strong>

                <p>
                    If any of your registered information needs correction,
                    please contact the university administration.
                </p>
            </div>

        </div>

    </main>


    <!-- FOOTER -->
	<?php include __DIR__ . '/includes/footer.php'; ?>

</div>
<script src="student-shell.js?v=1"></script>
</body>
</html>
