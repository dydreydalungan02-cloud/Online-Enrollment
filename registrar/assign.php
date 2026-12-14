
<?php
require_once __DIR__.'/../shared/enrollment.php';
role('registrar');
require_once __DIR__.'/includes/layout.php';

// Initialize student and academic period
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$id = (int)($input['student_id'] ?? 0);
$ay = trim($input['academic_year'] ?? date('Y').'-'.(date('Y') + 1));
$sem = $input['semester'] ?? '1st Sem';

$s = one('SELECT * FROM studenttbl WHERE ID=?', 'i', $id);
$cl = $input['classification'] ?? ($s['classification'] ?? 'REGULAR');
$message = '';

$valid = in_array($cl, ['REGULAR', 'IRREGULAR', 'ALS'], true)
    && period($ay, $sem)
    && $s
    && yearlevel($s['yearlvl']);

// Process subject assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $transactionStarted = false;

    try {
        if (!$valid) {
            throw new DomainException('Select a valid student, classification and academic period.');
        }

        $conn->begin_transaction();
        $transactionStarted = true;

        $s = one('SELECT * FROM studenttbl WHERE ID=? FOR UPDATE', 'i', $id);

        if (!$s) {
            throw new DomainException('Student not found.');
        }

        // Check existing enrollment application
        $existing = one(
            'SELECT status FROM enrollment_applications
             WHERE student_id=? AND academic_year=? AND semester=?',
            'iss', $id, $ay, $sem
        );

        if ($existing && $existing['status'] !== 'For Revision') {
            throw new DomainException('An application already exists. Request revision before changing its subjects.');
        }

        // Retrieve eligible subjects
        $s['classification'] = $cl;
        $items = available($s, $ay, $sem);
        $map = array_column($items, null, 'ID');

        $ids = $cl === 'REGULAR'
            ? array_keys($map)
            : ($_POST['subject'] ?? []);

        if (!is_array($ids) || !$ids) {
            throw new DomainException('Select at least one eligible subject.');
        }

        // Validate selected subjects
        $seen = [];

        foreach ($ids as $v) {
            if (
                !is_scalar($v)
                || !ctype_digit((string)$v)
                || !isset($map[$v])
                || isset($seen[$v])
                || (int)$map[$v]['numofunits'] <= 0
            ) {
                throw new DomainException('Invalid or duplicate subject.');
            }

            $seen[$v] = true;
        }

        // Update student classification
        q(
            'UPDATE studenttbl SET classification=? WHERE ID=?',
            'si', $cl, $id
        );

        // Remove previous assignments
        q(
            'DELETE FROM student_subject_assignments
             WHERE student_id=? AND academic_year=? AND semester=?',
            'iss', $id, $ay, $sem
        );

        // Save subject assignments
        foreach ($ids as $v) {
            q(
                'INSERT INTO student_subject_assignments (
                    student_id, academic_year, semester,
                    subject_id, classification, course,
                    year_level, assigned_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                'ississii',
                $id, $ay, $sem, (int)$v, $cl,
                course($s['course']),
                yearlevel($s['yearlvl']),
                $_SESSION['userID']
            );
        }

        $conn->commit();
        $transactionStarted = false;

        header('Location: assign.php?'.http_build_query([
            'student_id' => $id,
            'academic_year' => $ay,
            'semester' => $sem,
            'classification' => $cl,
            'saved' => 1
        ]), true, 303);

        exit;

    } catch (Throwable $e) {
        if ($transactionStarted) {
            $conn->rollback();
        }

        error_log($e->getMessage());

        $message = $e instanceof DomainException
            ? $e->getMessage()
            : 'Unable to save assignments. Check database migration and try again.';
    }
}

// Render registrar page
registrar_page('Student Subject Assignment');
?>

<p class="reg-muted">
    Manage student classifications and assign eligible subjects for the selected academic period.
</p>

<div class="reg-review-toolbar">
    <a href="setup.php" class="reg-btn reg-btn-secondary reg-back">
        <span aria-hidden="true">←</span>
        Back to Academic Setup
    </a>
</div>

<?php if ($message): ?>
    <div class="academic-message error" role="alert">
        <strong>Unable to save assignments</strong>
        <div><?= h($message) ?></div>
    </div>
<?php elseif (isset($_GET['saved'])): ?>
    <div class="academic-message success" role="status">
        <strong>Assignment saved successfully.</strong>
        <div>The student classification and assigned subjects have been updated.</div>
    </div>
<?php endif; ?>

<form method="get" class="academic-card" id="assignment-filter">
    <div class="academic-section-heading">
        <h2>Student and Academic Period</h2>
        <p>Select a student, academic period, and enrollment classification.</p>
    </div>

    <div class="academic-form-grid">
        <div class="academic-field academic-full">
            <label for="student_id">Student</label>
            <select name="student_id" id="student_id" required>
                <option value="">Select a student</option>

                <?php foreach (rows('SELECT * FROM studenttbl ORDER BY lname,fname') as $r): ?>
                    <option value="<?= h($r['ID']) ?>"
                        <?= $id == (int)$r['ID'] ? 'selected' : '' ?>>
                        <?= h($r['studnum'].' — '.fullname($r)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="academic-field">
            <label for="academic_year">Academic Year</label>
            <input
                type="text"
                name="academic_year"
                id="academic_year"
                placeholder="2026-2027"
                pattern="[0-9]{4}-[0-9]{4}"
                value="<?= h($ay) ?>"
                required
            >
        </div>

        <div class="academic-field">
            <label for="semester">Semester</label>
            <select name="semester" id="semester">
                <?php foreach (['1st Sem', '2nd Sem', 'Summer'] as $v): ?>
                    <option value="<?= h($v) ?>" <?= $sem === $v ? 'selected' : '' ?>>
                        <?= h($v) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="academic-field academic-full">
            <label for="classification">Student Classification</label>
            <select name="classification" id="classification">
                <?php foreach (['REGULAR', 'IRREGULAR', 'ALS'] as $v): ?>
                    <option value="<?= h($v) ?>" <?= $cl === $v ? 'selected' : '' ?>>
                        <?= h(classificationlabel($v)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="academic-save-actions">
        <button type="submit" class="reg-btn reg-btn-primary">
            Load Applicable Subjects
        </button>
    </div>
</form>

<?php
// Retrieve eligible and assigned subjects
if ($valid):
    $s['classification'] = $cl;
    $items = available($s, $ay, $sem);
    $saved = array_column(assigned_subjects($s, $ay, $sem), 'ID');
    $regular = $cl === 'REGULAR';
?>

    <section class="academic-card">
        <div class="academic-section-heading">
            <h2>Student Information</h2>
            <p>Review the selected student's academic information.</p>
        </div>

        <div class="academic-student-info">
            <div>
                <span>Student Name</span>
                <strong><?= h(fullname($s)) ?></strong>
            </div>

            <div>
                <span>Student Number</span>
                <strong><?= h($s['studnum']) ?></strong>
            </div>

            <div>
                <span>Course</span>
                <strong><?= h(course($s['course'])) ?></strong>
            </div>

            <div>
                <span>Year Level</span>
                <strong>Year <?= h(yearlevel($s['yearlvl'])) ?></strong>
            </div>

            <div>
                <span>Classification</span>
                <strong><?= h(classificationlabel($cl)) ?></strong>
            </div>

            <div>
                <span>Academic Period</span>
                <strong><?= h($ay) ?> · <?= h($sem) ?></strong>
            </div>
        </div>
    </section>

    <form method="post" class="academic-card" id="subject-assignment-form">
        <?php
        token();

        $fields = [
            'student_id' => $id,
            'academic_year' => $ay,
            'semester' => $sem,
            'classification' => $cl
        ];

        foreach ($fields as $k => $v):
        ?>
            <input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>">
        <?php endforeach; ?>

        <div class="academic-section-heading">
            <h2>Subject Assignment</h2>
            <p>Review and assign subjects for the selected academic period.</p>
        </div>

        <div class="academic-information">
            <strong><?= h(classificationlabel($cl)) ?> Student</strong>

            <div>
                <?php if ($regular): ?>
                    All required curriculum subjects are automatically selected for regular students.
                <?php elseif ($cl === 'ALS'): ?>
                    Manually select the appropriate ALS-eligible subjects for this student.
                <?php else: ?>
                    Manually select the appropriate subjects based on the student's academic requirements.
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$items): ?>
            <div class="academic-empty">
                <h3>No Eligible Subjects Found</h3>
                <p>Configure the appropriate curriculum subjects in Academic Setup first.</p>

                <div style="margin-top:16px">
                    <a href="setup.php" class="reg-btn reg-btn-secondary">
                        Go to Academic Setup
                    </a>
                </div>
            </div>
        <?php else: ?>

            <?php if (!$regular): ?>
                <div class="academic-selection-actions">
                    <button type="button" class="reg-btn reg-btn-secondary" id="select-all">
                        Select All
                    </button>

                    <button type="button" class="reg-btn reg-btn-secondary" id="clear-selection">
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
                            <th>Units</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($items as $i): ?>
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        name="subject[]"
                                        aria-label="<?= h($i['subjectcode']) ?>"
                                        value="<?= h($i['ID']) ?>"
                                        data-units="<?= h($i['numofunits']) ?>"
                                        <?= $regular || in_array($i['ID'], $saved) ? 'checked' : '' ?>
                                        <?= $regular ? 'disabled' : '' ?>
                                    >
                                </td>

                                <td>
                                    <strong><?= h($i['subjectcode']) ?></strong>
                                </td>

                                <td><?= h($i['subjecttitle']) ?></td>
                                <td><?= h($i['numofunits']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="academic-summary">
                <div>
                    <span>Selected Subjects</span>
                    <strong>
                        <output id="assignment-count">0</output>
                    </strong>
                </div>

                <div>
                    <span>Total Academic Units</span>
                    <strong>
                        <output id="assignment-units">0</output>
                    </strong>
                </div>
            </div>

            <div class="reg-decision-actions">
                <a href="setup.php" class="reg-btn reg-btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="reg-btn reg-btn-primary" id="save-assignment">
                    Save Classification and Subjects
                </button>
            </div>

        <?php endif; ?>
    </form>

<?php else: ?>

    <section class="academic-card">
        <div class="academic-empty">
            <h3>No Student Selected or Invalid Academic Period</h3>
            <p>Select a valid student, classification, and academic period above to view available subjects.</p>
        </div>
    </section>

<?php endif; ?>

<script>
    // Reload subjects when classification changes
    const filter = document.getElementById('assignment-filter');
    const classification = document.getElementById('classification');

    classification.addEventListener('change', () => {
        filter.requestSubmit();
    });

    // Initialize subject selection
    const subjects = document.querySelectorAll('[data-units]');
    const selectAll = document.getElementById('select-all');
    const clearSelection = document.getElementById('clear-selection');
    const assignmentForm = document.getElementById('subject-assignment-form');
    const saveButton = document.getElementById('save-assignment');

    // Update selected subjects and total units
    function updateSummary() {
        const selected = [...document.querySelectorAll('[data-units]:checked')];
        const count = document.getElementById('assignment-count');
        const units = document.getElementById('assignment-units');

        if (count) {
            count.textContent = selected.length;
        }

        if (units) {
            units.textContent = selected.reduce(
                (sum, el) => sum + Number(el.dataset.units),
                0
            );
        }

        if (saveButton) {
            saveButton.disabled = selected.length === 0;
        }
    }

    // Monitor subject selection
    subjects.forEach(subject => {
        subject.addEventListener('change', updateSummary);
    });

    // Select all eligible subjects
    if (selectAll) {
        selectAll.addEventListener('click', () => {
            subjects.forEach(subject => {
                if (!subject.disabled) {
                    subject.checked = true;
                }
            });

            updateSummary();
        });
    }

    // Clear selected subjects
    if (clearSelection) {
        clearSelection.addEventListener('click', () => {
            subjects.forEach(subject => {
                if (!subject.disabled) {
                    subject.checked = false;
                }
            });

            updateSummary();
        });
    }

    // Confirm subject assignment
    if (assignmentForm) {
        assignmentForm.addEventListener('submit', event => {
            const selected = document.querySelectorAll('[data-units]:checked');

            if (selected.length === 0) {
                event.preventDefault();
                alert('Please select at least one eligible subject.');
                return;
            }

            if (!window.confirm('Save the student classification and selected subjects?')) {
                event.preventDefault();
            }
        });
    }

    updateSummary();
</script>

<?php registrar_endpage(); ?>
