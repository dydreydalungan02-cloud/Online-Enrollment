
<?php
session_start();

require_once(__DIR__ . '/conn.php');

// Safely display output.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Retrieve student enrollment and subject information.
$sql = "
    SELECT
        st.studnum,
        st.fname,
        st.minitial,
        st.lname,
        st.course,
        st.yearlvl,
        ss.totalunits,
        ss.approved,
        sb.subjectcode,
        sb.subjecttitle,
        sb.numofunits,
        sb.room,
        sb.time,
        sb.day,
        sb.instructor
    FROM studenttbl st
    LEFT JOIN student_subject ss
        ON ss.studentID = st.studnum
    LEFT JOIN subjecttbl sb
        ON FIND_IN_SET(
            sb.subjectcode,
            REPLACE(ss.subjects, ' ', '')
        ) > 0
    ORDER BY
        st.lname ASC,
        st.fname ASC,
        sb.subjectcode ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to retrieve enrollment records: " . mysqli_error($conn));
}

// Organize records by student.
$students = [];

while ($row = mysqli_fetch_assoc($result)) {

    $studentID = $row['studnum'];

    if (!isset($students[$studentID])) {

        $students[$studentID] = [
            'studnum' => $row['studnum'],
            'name' => trim(
                $row['fname'] . ' ' .
                ($row['minitial'] ? $row['minitial'] . '. ' : '') .
                $row['lname']
            ),
            'course' => $row['course'],
            'yearlvl' => $row['yearlvl'],
            'totalunits' => $row['totalunits'],
            'approved' => $row['approved'],
            'subjects' => []
        ];

    }

    // Add subject only when an enrolled subject exists.
    if (!empty($row['subjectcode'])) {

        $students[$studentID]['subjects'][] = [
            'code' => $row['subjectcode'],
            'title' => $row['subjecttitle'],
            'units' => $row['numofunits'],
            'room' => $row['room'],
            'time' => $row['time'],
            'day' => $row['day'],
            'instructor' => $row['instructor']
        ];

    }

}

$totalStudents = count($students);
$totalEnrolledSubjects = 0;

foreach ($students as $student) {
    $totalEnrolledSubjects += count($student['subjects']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Subject Enrollment Report | NumberOne University</title>

    <link rel="stylesheet" href="student-shell.css?v=1">
    <link rel="stylesheet" href="student-enrollment-report.css?v=1">
</head>

<body>

    <div class="print-page">

        <!-- UNIVERSITY HEADER -->
        <header class="university-print-header">

            <img
                src="../../assets/numberone-mark.svg"
                alt="NumberOne University Logo"
                class="university-print-logo"
            >

            <div class="university-print-identity">

                <h1 class="university-print-name">
                    NUMBERONE
                </h1>

                <span class="university-print-subtitle">
                    UNIVERSITY
                </span>

                <span class="university-print-tagline">
                    EXCELLENCE • INTEGRITY • SERVICE
                </span>

            </div>

        </header>


        <!-- REPORT TITLE -->
        <div class="report-heading">

            <h2>Student Subject Enrollment Report</h2>

            <p>
                Official Record of Student Enrolled Subjects
            </p>

        </div>


        <!-- REPORT SUMMARY -->
        <div class="report-summary">

            <div class="summary-item">

                <span class="summary-label">
                    REGISTERED STUDENTS
                </span>

                <span class="summary-value">
                    <?php echo number_format($totalStudents); ?>
                </span>

            </div>

            <div class="summary-item">

                <span class="summary-label">
                    ENROLLED SUBJECTS
                </span>

                <span class="summary-value">
                    <?php echo number_format($totalEnrolledSubjects); ?>
                </span>

            </div>

            <div class="summary-item">

                <span class="summary-label">
                    REPORT DATE
                </span>

                <span class="summary-value">
                    <?php echo date('M d, Y'); ?>
                </span>

            </div>

        </div>


        <!-- STUDENT ENROLLMENT RECORDS -->

        <?php if (empty($students)): ?>

            <p style="text-align:center; padding:30px;">
                No student records found.
            </p>

        <?php else: ?>

            <?php foreach ($students as $student): ?>

                <section class="student-report-section">

                    <!-- STUDENT HEADING -->
                    <div class="student-report-heading">

                        <h3>
                            <?php echo e($student['name']); ?>
                        </h3>

                        <span>
                            STUDENT NO. <?php echo e($student['studnum']); ?>
                        </span>

                    </div>


                    <!-- STUDENT DETAILS -->
                    <div class="student-details">

                        <div class="student-detail">
                            <label>Student Name</label>
                            <strong><?php echo e($student['name']); ?></strong>
                        </div>

                        <div class="student-detail">
                            <label>Student Number</label>
                            <strong><?php echo e($student['studnum']); ?></strong>
                        </div>

                        <div class="student-detail">
                            <label>Course</label>
                            <strong><?php echo e($student['course']); ?></strong>
                        </div>

                        <div class="student-detail">
                            <label>Year Level</label>
                            <strong><?php echo e($student['yearlvl']); ?></strong>
                        </div>

                        <div class="student-detail">
                            <label>Total Units</label>
                            <strong>
                                <?php echo e($student['totalunits'] ?? 'N/A'); ?>
                            </strong>
                        </div>

                        <div class="student-detail">
                            <label>Enrollment Status</label>
                            <strong>
                                <?php
                                if ($student['approved'] === null) {
                                    echo 'No Enrollment Record';
                                } elseif ((string)$student['approved'] === '1') {
                                    echo 'Approved';
                                } else {
                                    echo 'Pending / Not Approved';
                                }
                                ?>
                            </strong>
                        </div>

                    </div>


                    <!-- ENROLLED SUBJECTS -->
                    <table class="subject-table">

                        <thead>
                            <tr>
                                <th>SUBJECT CODE</th>
                                <th>SUBJECT TITLE</th>
                                <th>UNITS</th>
                                <th>DAY</th>
                                <th>TIME</th>
                                <th>ROOM</th>
                                <th>INSTRUCTOR</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($student['subjects'])): ?>

                                <tr>
                                    <td colspan="7" class="no-subjects">
                                        No enrolled subjects found.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($student['subjects'] as $subject): ?>

                                    <tr>

                                        <td>
                                            <?php echo e($subject['code']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['title']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['units']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['day']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['time']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['room']); ?>
                                        </td>

                                        <td>
                                            <?php echo e($subject['instructor']); ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>


                    <div class="student-total">

                        Total Enrolled Subjects:
                        <strong>
                            <?php echo count($student['subjects']); ?>
                        </strong>

                        &nbsp; | &nbsp;

                        Total Units:
                        <strong>
                            <?php echo e($student['totalunits'] ?? 'N/A'); ?>
                        </strong>

                    </div>

                </section>

            <?php endforeach; ?>

        <?php endif; ?>


        <!-- REPORT FOOTER -->
        <footer class="report-footer">

            <strong>NUMBERONE UNIVERSITY</strong>

            <br>

            Excellence • Integrity • Service

            <br>

            © <?php echo date('Y'); ?> NumberOne University.
            All Rights Reserved.

        </footer>

    </div>


    <!-- PRINT BUTTON -->
    <div class="print-actions">

        <button
            type="button"
            class="print-button"
            onclick="window.print()"
        >
            Print Enrollment Report
        </button>

    </div>

</body>
</html>

<?php
mysqli_free_result($result);
?>
