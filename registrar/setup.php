<?php

require_once __DIR__ . '/../shared/enrollment.php';
role('registrar');

require_once __DIR__ . '/includes/layout.php';

// ==========================================
// INITIALIZE
// ==========================================

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$input = $isPost ? $_POST : $_GET;

$studentId = (int) ($input['student_id'] ?? 0);

$academicYear = trim(
    $input['academic_year'] ??
    date('Y') . '-' . (date('Y') + 1)
);

$semester = $input['semester'] ?? '1st Sem';

$student = one(
    'SELECT * FROM studenttbl WHERE ID = ?',
    'i',
    $studentId
);

$classification = $input['classification']
    ?? ($student['classification'] ?? 'REGULAR');

$message = '';
$messageType = 'success';

$valid = $student
    && period($academicYear, $semester)
    && yearlevel($student['yearlvl'])
    && in_array(
        $classification,
        ['REGULAR', 'IRREGULAR', 'ALS'],
        true
    );

// ==========================================
// SAVE CURRICULUM ASSIGNMENT
// ==========================================

if ($isPost && isset($_POST['save_curriculum'])) {

    check_csrf();

    try {

        $subjectId = (int) $_POST['subject_id'];

        $subject = one(
            'SELECT * FROM subjecttbl WHERE ID = ?',
            'i',
            $subjectId
        );

        $yearLevel = (int) $_POST['year_level'];
        $curriculumYear = trim($_POST['academic_year']);
        $curriculumSemester = $_POST['semester'];

        $alsAllowed = isset($_POST['als']) ? 1 : 0;

        if (
            !$subject ||
            !period($curriculumYear, $curriculumSemester) ||
            $yearLevel < 1 ||
            $yearLevel > 4
        ) {
            throw new DomainException(
                'Invalid curriculum information.'
            );
        }

        q(
            'INSERT INTO enrollment_curriculum
            (
                subject_id,
                course,
                year_level,
                academic_year,
                semester,
                als_allowed
            )
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                als_allowed = VALUES(als_allowed)',

            'isissi',

            $subjectId,
            course($subject['course_con']),
            $yearLevel,
            $curriculumYear,
            $curriculumSemester,
            $alsAllowed
        );

        header('Location: setup.php?curriculum_saved=1', true, 303);
        exit;

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $message = $e instanceof DomainException
            ? $e->getMessage()
            : 'Unable to save curriculum assignment.';

        $messageType = 'error';
    }
}

// ==========================================
// SAVE CLASSIFICATION AND SUBJECTS
// ==========================================

if ($isPost && isset($_POST['save_assignment'])) {

    check_csrf();

    try {

        if (!$valid) {
            throw new DomainException(
                'Select a valid student and academic period.'
            );
        }

        $conn->begin_transaction();

        $student = one(
            'SELECT * FROM studenttbl
             WHERE ID = ? FOR UPDATE',
            'i',
            $studentId
        );

        if (!$student) {
            throw new DomainException(
                'Student not found.'
            );
        }

        $existing = one(
            'SELECT status
             FROM enrollment_applications
             WHERE student_id = ?
             AND academic_year = ?
             AND semester = ?',
            'iss',
            $studentId,
            $academicYear,
            $semester
        );

        if (
            $existing &&
            $existing['status'] !== 'For Revision'
        ) {
            throw new DomainException(
                'An enrollment application already exists.
                 Request a revision before changing subjects.'
            );
        }

        $student['classification'] = $classification;

        $availableSubjects = available(
            $student,
            $academicYear,
            $semester
        );

        $subjectMap = array_column(
            $availableSubjects,
            null,
            'ID'
        );

        // Regular students receive all applicable subjects.
        if ($classification === 'REGULAR') {

            $selectedSubjects = array_keys($subjectMap);

        } else {

            // Irregular and ALS students receive
            // only registrar-selected subjects.
            $selectedSubjects = $_POST['subject'] ?? [];
        }

        if (
            !is_array($selectedSubjects) ||
            empty($selectedSubjects)
        ) {
            throw new DomainException(
                'Please select at least one eligible subject.'
            );
        }

        $seen = [];

        foreach ($selectedSubjects as $subjectId) {

            if (
                !is_scalar($subjectId) ||
                !ctype_digit((string) $subjectId) ||
                !isset($subjectMap[$subjectId]) ||
                isset($seen[$subjectId]) ||
                (int) $subjectMap[$subjectId]['numofunits'] <= 0
            ) {
                throw new DomainException(
                    'Invalid or duplicate subject selection.'
                );
            }

            $seen[$subjectId] = true;
        }

        // Update student classification.

        q(
            'UPDATE studenttbl
             SET classification = ?
             WHERE ID = ?',
            'si',
            $classification,
            $studentId
        );

        // Replace previous assignments for this period.

        q(
            'DELETE FROM student_subject_assignments
             WHERE student_id = ?
             AND academic_year = ?
             AND semester = ?',
            'iss',
            $studentId,
            $academicYear,
            $semester
        );

        // Save selected subjects.

        foreach ($selectedSubjects as $subjectId) {

            q(
                'INSERT INTO student_subject_assignments
                (
                    student_id,
                    academic_year,
                    semester,
                    subject_id,
                    classification,
                    course,
                    year_level,
                    assigned_by
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)',

                'ississii',

                $studentId,
                $academicYear,
                $semester,
                (int) $subjectId,
                $classification,
                course($student['course']),
                yearlevel($student['yearlvl']),
                $_SESSION['userID']
            );
        }

        $conn->commit();

        header(
            'Location: setup.php?' .
            http_build_query([
                'student_id' => $studentId,
                'academic_year' => $academicYear,
                'semester' => $semester,
                'classification' => $classification,
                'saved' => 1
            ]),
            true,
            303
        );

        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        error_log($e->getMessage());

        $message = $e instanceof DomainException
            ? $e->getMessage()
            : 'Unable to save assignments.
               Check your database migration.';

        $messageType = 'error';
    }
}

// ==========================================
// LOAD STUDENTS
// ==========================================

$students = rows(
    'SELECT * FROM studenttbl
     ORDER BY lname, fname'
);

registrar_page('Academic Setup');

?>

<!-- =====================================
     PAGE INTRODUCTION
====================================== -->

<div class="academic-intro">

    <h2>Academic Management</h2>

    <p>
        Manage student classifications, subject assignments,
        and academic curriculum.
    </p>

</div>

<?php if ($message): ?>

    <div class="academic-message <?= h($messageType) ?>">
        <?= h($message) ?>
    </div>

<?php elseif (isset($_GET['saved'])): ?>

    <div class="academic-message success">
        Student classification and subjects saved successfully.
    </div>

<?php elseif (isset($_GET['curriculum_saved'])): ?>

    <div class="academic-message success">
        Curriculum assignment saved successfully.
    </div>

<?php endif; ?>


<!-- =====================================
     STUDENT CLASSIFICATION
====================================== -->

<section class="card academic-card">

    <div class="academic-section-heading">

        <h2>Student Classification and Subjects</h2>

        <p>
            Select a student and assign the appropriate subjects
            based on their classification.
        </p>

    </div>

    <form method="GET"
          action="setup.php"
          id="assignment-filter">

        <div class="academic-form-grid">

            <div class="academic-field academic-full">

                <label for="student_id">
                    Select Student
                </label>

                <select name="student_id"
                        id="student_id"
                        required>

                    <option value="">
                        -- Select a student --
                    </option>

                    <?php foreach ($students as $row): ?>

                        <option
                            value="<?= h($row['ID']) ?>"
                            <?= $studentId == $row['ID']
                                ? 'selected' : '' ?>>

                            <?= h(
                                $row['studnum'] .
                                ' — ' .
                                fullname($row)
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="academic-field">

                <label for="academic_year">
                    Academic Year
                </label>

                <input type="text"
                       name="academic_year"
                       id="academic_year"
                       placeholder="2026-2027"
                       pattern="[0-9]{4}-[0-9]{4}"
                       value="<?= h($academicYear) ?>"
                       required>

            </div>

            <div class="academic-field">

                <label for="semester">
                    Semester
                </label>

                <select name="semester" id="semester">

                    <?php foreach (
                        ['1st Sem', '2nd Sem', 'Summer'] as $value
                    ): ?>

                        <option
                            value="<?= h($value) ?>"
                            <?= $semester === $value
                                ? 'selected' : '' ?>>

                            <?= h($value) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="academic-field academic-full">

                <label for="classification">
                    Student Classification
                </label>

                <select name="classification"
                        id="classification">

                    <option value="REGULAR"
                        <?= $classification === 'REGULAR'
                            ? 'selected' : '' ?>>
                        Regular Student
                    </option>

                    <option value="IRREGULAR"
                        <?= $classification === 'IRREGULAR'
                            ? 'selected' : '' ?>>
                        Irregular Student
                    </option>

                    <option value="ALS"
                        <?= $classification === 'ALS'
                            ? 'selected' : '' ?>>
                        ALS Student
                    </option>

                </select>

            </div>

        </div>

        <button type="submit" class="academic-btn">
            Load Applicable Subjects
        </button>

    </form>

</section>


<!-- =====================================
     SUBJECT ASSIGNMENT
====================================== -->

<?php if ($valid): ?>

    <?php

    $student['classification'] = $classification;

    $subjects = available(
        $student,
        $academicYear,
        $semester
    );

    $savedSubjects = array_column(
        assigned_subjects(
            $student,
            $academicYear,
            $semester
        ),
        'ID'
    );

    $isRegular = $classification === 'REGULAR';

    ?>

    <section class="card academic-card">

        <div class="academic-section-heading">

            <h2>Student Information</h2>

        </div>

        <div class="academic-student-info">

            <div>
                <span>Student Number</span>
                <strong><?= h($student['studnum']) ?></strong>
            </div>

            <div>
                <span>Full Name</span>
                <strong><?= h(fullname($student)) ?></strong>
            </div>

            <div>
                <span>Course</span>
                <strong>
                    <?= h(course($student['course'])) ?>
                </strong>
            </div>

            <div>
                <span>Year Level</span>
                <strong>
                    Year <?= h(yearlevel($student['yearlvl'])) ?>
                </strong>
            </div>

            <div>
                <span>Classification</span>
                <strong>
                    <?= h(classificationlabel($classification)) ?>
                </strong>
            </div>

            <div>
                <span>Academic Period</span>
                <strong>
                    <?= h($academicYear . ' · ' . $semester) ?>
                </strong>
            </div>

        </div>

    </section>

    <section class="card academic-card">

        <div class="academic-section-heading">

            <h2>

                <?= $isRegular
                    ? 'Automatically Assigned Subjects'
                    : 'Available Subjects' ?>

            </h2>

        </div>

        <div class="academic-information">

            <?php if ($isRegular): ?>

                All required subjects are automatically selected
                according to the student's course, year level,
                and academic period.

            <?php elseif ($classification === 'IRREGULAR'): ?>

                Select the individual subjects appropriate
                for this irregular student.

            <?php else: ?>

                Select the subjects available to this ALS student.

            <?php endif; ?>

        </div>

        <?php if (empty($subjects)): ?>

            <div class="academic-empty">

                <h3>No Applicable Subjects Found</h3>

                <p>
                    Configure the curriculum for this student's
                    course and academic period using the
                    curriculum assignment form below.
                </p>

            </div>

        <?php else: ?>

            <form method="POST" action="setup.php">

                <?php token(); ?>

                <input type="hidden"
                       name="save_assignment"
                       value="1">

                <input type="hidden"
                       name="student_id"
                       value="<?= h($studentId) ?>">

                <input type="hidden"
                       name="academic_year"
                       value="<?= h($academicYear) ?>">

                <input type="hidden"
                       name="semester"
                       value="<?= h($semester) ?>">

                <input type="hidden"
                       name="classification"
                       value="<?= h($classification) ?>">

                <?php if (!$isRegular): ?>

                    <div class="academic-selection-actions">

                        <button type="button"
                                class="academic-btn-secondary"
                                id="select-all">
                            Select All
                        </button>

                        <button type="button"
                                class="academic-btn-secondary"
                                id="clear-all">
                            Clear Selection
                        </button>

                    </div>

                <?php endif; ?>

                <div class="academic-table-wrapper">

                    <table class="academic-subject-table">

                        <thead>

                            <tr>
                                <th>Select</th>
                                <th>Subject Code</th>
                                <th>Subject Title</th>
                                <th>Description</th>
                                <th>Units</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($subjects as $subject): ?>

                                <tr>

                                    <td>

                                        <input
                                            type="checkbox"
                                            name="subject[]"
                                            class="assignment-checkbox"
                                            value="<?= h($subject['ID']) ?>"
                                            data-units="<?= h(
                                                $subject['numofunits']
                                            ) ?>"

                                            aria-label="<?= h(
                                                $subject['subjectcode']
                                            ) ?>"

                                            <?= $isRegular ||
                                                in_array(
                                                    $subject['ID'],
                                                    $savedSubjects
                                                )
                                                ? 'checked' : '' ?>

                                            <?= $isRegular
                                                ? 'disabled' : '' ?>>

                                    </td>

                                    <td>

                                        <strong>
                                            <?= h($subject['subjectcode']) ?>
                                        </strong>

                                    </td>

                                    <td>
                                        <?= h($subject['subjecttitle']) ?>
                                    </td>

                                    <td>
                                        <?= h(
                                            $subject['description']
                                            ?? 'Not recorded'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h($subject['numofunits']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div class="academic-summary">

                    <div>

                        <span>Selected Subjects</span>

                        <strong id="subject-count">0</strong>

                    </div>

                    <div>

                        <span>Total Units</span>

                        <strong id="assignment-units">0</strong>

                    </div>

                </div>

                <div class="academic-save-actions">

                    <button type="submit"
                            class="academic-btn"
                            id="save-assignment">

                        Save Classification and Subjects

                    </button>

                </div>

            </form>

        <?php endif; ?>

    </section>

<?php endif; ?>


<!-- =====================================
     CURRICULUM MANAGEMENT
====================================== -->

<section class="card academic-card">

    <div class="academic-section-heading">

        <h2>Assign Curriculum Subject</h2>

        <p>
            Configure the subjects applicable to each course,
            year level, and semester.
        </p>

    </div>

    <form method="POST" action="setup.php">

        <?php token(); ?>

        <input type="hidden"
               name="save_curriculum"
               value="1">

        <div class="academic-form-grid">

            <div class="academic-field academic-full">

                <label>Select Subject</label>

                <select name="subject_id" required>

                    <option value="">
                        -- Select a subject --
                    </option>

                    <?php foreach (
                        rows(
                            'SELECT * FROM subjecttbl
                             ORDER BY subjectcode'
                        ) as $subject
                    ): ?>

                        <option value="<?= h($subject['ID']) ?>">

                            <?= h(
                                $subject['subjectcode'] . ' — ' .
                                $subject['subjecttitle'] . ' (' .
                                $subject['course_con'] . ')'
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="academic-field">

                <label>Year Level</label>

                <select name="year_level" required>

                    <option value="">Select year level</option>
                    <option value="1">First Year</option>
                    <option value="2">Second Year</option>
                    <option value="3">Third Year</option>
                    <option value="4">Fourth Year</option>

                </select>

            </div>

            <div class="academic-field">

                <label>Academic Year</label>

                <input type="text"
                       name="academic_year"
                       placeholder="2026-2027"
                       pattern="[0-9]{4}-[0-9]{4}"
                       value="<?= h($academicYear) ?>"
                       required>

            </div>

            <div class="academic-field">

                <label>Semester</label>

                <select name="semester" required>

                    <?php foreach (
                        ['1st Sem', '2nd Sem', 'Summer'] as $value
                    ): ?>

                        <option
                            value="<?= h($value) ?>"
                            <?= $semester === $value
                                ? 'selected' : '' ?>>

                            <?= h($value) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="academic-field">

                <label class="academic-check-label">

                    <input type="checkbox"
                           name="als"
                           value="1">

                    Available to ALS students

                </label>

            </div>

        </div>

        <button type="submit" class="academic-btn">
            Save Curriculum Assignment
        </button>

    </form>

</section>


<!-- =====================================
     CONFIGURED CURRICULUM
====================================== -->

<section class="card academic-card">

    <div class="academic-section-heading">

        <h2>Configured Curriculum</h2>

        <p>
            Review existing academic subject assignments.
        </p>

    </div>

    <?php

    $curriculum = rows(
        'SELECT c.*, s.subjectcode, s.subjecttitle
         FROM enrollment_curriculum c
         JOIN subjecttbl s ON s.ID = c.subject_id
         ORDER BY c.academic_year,
                  c.course,
                  c.year_level,
                  c.semester,
                  s.subjectcode'
    );

    ?>

    <?php if (empty($curriculum)): ?>

        <div class="academic-empty">
            No curriculum assignments have been configured.
        </div>

    <?php else: ?>

        <div class="academic-table-wrapper">

            <table class="academic-subject-table">

                <thead>

                    <tr>
                        <th>Subject</th>
                        <th>Course</th>
                        <th>Year Level</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>ALS Eligible</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($curriculum as $row): ?>

                        <tr>

                            <td>

                                <strong>
                                    <?= h($row['subjectcode']) ?>
                                </strong>

                                <br>

                                <?= h($row['subjecttitle']) ?>

                            </td>

                            <td><?= h($row['course']) ?></td>

                            <td>
                                Year <?= h($row['year_level']) ?>
                            </td>

                            <td><?= h($row['academic_year']) ?></td>

                            <td><?= h($row['semester']) ?></td>

                            <td>
                                <?= $row['als_allowed']
                                    ? 'Yes' : 'No' ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>


<!-- =====================================
     JAVASCRIPT
====================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const filterForm =
        document.getElementById('assignment-filter');

    // Automatically reload applicable subjects when
    // student, classification or academic period changes.

    [
        'student_id',
        'academic_year',
        'semester',
        'classification'

    ].forEach(function (name) {

        const field = filterForm.elements[name];

        if (field) {

            field.addEventListener('change', function () {

                if (filterForm.checkValidity()) {

                    filterForm.requestSubmit();

                }

            });

        }

    });

    const checkboxes = document.querySelectorAll(
        '.assignment-checkbox'
    );

    const subjectCount =
        document.getElementById('subject-count');

    const totalUnits =
        document.getElementById('assignment-units');

    const saveButton =
        document.getElementById('save-assignment');

    // Calculate selected subjects and units.

    function updateSummary() {

        let count = 0;
        let units = 0;

        checkboxes.forEach(function (checkbox) {

            if (checkbox.checked) {

                count++;

                units += Number(
                    checkbox.dataset.units
                ) || 0;

            }

        });

        if (subjectCount) {
            subjectCount.textContent = count;
        }

        if (totalUnits) {
            totalUnits.textContent = units;
        }

        if (saveButton) {
            saveButton.disabled = count === 0;
        }

    }

    checkboxes.forEach(function (checkbox) {

        checkbox.addEventListener(
            'change',
            updateSummary
        );

    });

    // Select all manually selectable subjects.

    const selectAll =
        document.getElementById('select-all');

    if (selectAll) {

        selectAll.addEventListener('click', function () {

            checkboxes.forEach(function (checkbox) {

                if (!checkbox.disabled) {
                    checkbox.checked = true;
                }

            });

            updateSummary();

        });

    }

    // Clear manually selected subjects.

    const clearAll =
        document.getElementById('clear-all');

    if (clearAll) {

        clearAll.addEventListener('click', function () {

            checkboxes.forEach(function (checkbox) {

                if (!checkbox.disabled) {
                    checkbox.checked = false;
                }

            });

            updateSummary();

        });

    }

    updateSummary();

});

</script>

<?php registrar_endpage(); ?>