
<?php

require_once __DIR__.'/../shared/enrollment.php';

role('registrar');

require_once __DIR__.'/includes/layout.php';

// ==========================================
// APPLICATION FILTERS
// ==========================================

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$ay = $_GET['academic_year'] ?? '';
$sem = $_GET['semester'] ?? '';
$course = course($_GET['course'] ?? '');

$like = '%'.$search.'%';

$apps = rows(
    "SELECT * FROM enrollment_applications
     WHERE (full_name LIKE ? OR student_number LIKE ?)
     AND (?='' OR status=?)
     AND (?='' OR academic_year=?)
     AND (?='' OR semester=?)
     AND (?='' OR course=?)
     ORDER BY submitted_at DESC",
    'ssssssssss',
    $like,
    $like,
    $status,
    $status,
    $ay,
    $ay,
    $sem,
    $sem,
    $course,
    $course
);

// ==========================================
// DASHBOARD STATISTICS
// ==========================================

$counts = [
    'Total' => 0,
    'Pending' => 0,
    'Approved' => 0,
    'Rejected' => 0,
    'For Revision' => 0
];

foreach (
    rows(
        'SELECT status, COUNT(*) n
         FROM enrollment_applications
         GROUP BY status'
    ) as $r
) {
    $counts['Total'] += (int)$r['n'];

    if (isset($counts[$r['status']])) {
        $counts[$r['status']] = (int)$r['n'];
    }
}

$courses = rows(
    'SELECT course, COUNT(*) n
     FROM enrollment_applications
     GROUP BY course
     ORDER BY course'
);

$years = rows(
    'SELECT DISTINCT academic_year
     FROM enrollment_applications
     ORDER BY academic_year DESC'
);

$icons = [
    'Total' => '▤',
    'Pending' => '◷',
    'Approved' => '✓',
    'Rejected' => '×',
    'For Revision' => '↻'
];

registrar_page('Registrar Dashboard');

?>

<p class="reg-muted">
    Monitor and manage student enrollment applications.
</p>

<!-- ======================================
     DASHBOARD BANNER
======================================= -->

<section class="reg-hero">

    <small>OFFICE OF THE REGISTRAR</small>

    <h2>Enrollment Management</h2>

    <p>
        Review student applications, monitor enrollment
        progress, and maintain academic curriculum records.
    </p>

</section>

<!-- ======================================
     STATISTICS
======================================= -->

<div class="reg-stats">

    <?php foreach ($counts as $label => $n): ?>

        <?php
        $statClass = strtolower(
            str_replace(' ', '-', $label)
        );
        ?>

        <div class="reg-stat reg-stat-<?= h($statClass) ?>">

            <span class="reg-icon" aria-hidden="true">
                <?= $icons[$label] ?>
            </span>

            <strong><?= (int)$n ?></strong>

            <span>
                <?= h(
                    $label === 'Total'
                    ? 'Total Applications'
                    : $label
                ) ?>
            </span>

        </div>

    <?php endforeach; ?>

</div>

<!-- ======================================
     ENROLLMENT BY COURSE
======================================= -->

<section class="card reg-panel">

    <div class="reg-section-heading">

        <h2>Enrollment by Course</h2>

        <p class="reg-muted">
            All submitted applications by academic program.
        </p>

    </div>

    <?php if (!$courses): ?>

        <div class="reg-empty">
            No enrollment applications yet.
            Course statistics will appear here after
            students submit their applications.
        </div>

    <?php endif; ?>

    <?php foreach ($courses as $r): ?>

        <div class="reg-course">

            <div>

                <strong>
                    <?= h($r['course']) ?>
                </strong>

                <span>
                    <?= (int)$r['n'] ?> applications
                </span>

            </div>

            <progress
                max="<?= max(1, $counts['Total']) ?>"
                value="<?= (int)$r['n'] ?>">
            </progress>

        </div>

    <?php endforeach; ?>

</section>

<!-- ======================================
     ENROLLMENT APPLICATIONS
======================================= -->

<section class="card reg-panel">

    <div class="reg-section-heading">

        <h2>Enrollment Applications</h2>

        <p class="reg-muted">
            Search, filter, and review student applications.
        </p>

    </div>

    <!-- SEARCH AND FILTERS -->

    <form method="get" class="reg-filters">

        <label>

            Student Name or Number

            <input
                type="search"
                name="search"
                placeholder="Search student name or number..."
                value="<?= h($search) ?>"
            >

        </label>

        <?php

        $options = [

            'academic_year' => [
                'Academic Year',
                $ay,
                array_column($years, 'academic_year')
            ],

            'semester' => [
                'Semester',
                $sem,
                ['1st Sem', '2nd Sem', 'Summer']
            ],

            'course' => [
                'Course',
                $course,
                array_column($courses, 'course')
            ],

            'status' => [
                'Enrollment Status',
                $status,
                [
                    'Pending',
                    'Approved',
                    'Rejected',
                    'For Revision'
                ]
            ]

        ];

        foreach (
            $options as $key => [$label, $value, $values]
        ):

            if (
                $value !== '' &&
                !in_array($value, $values, true)
            ) {
                $values[] = $value;
            }

        ?>

            <label>

                <?= h($label) ?>

                <select name="<?= h($key) ?>">

                    <option value="">All</option>

                    <?php foreach ($values as $v): ?>

                        <option
                            value="<?= h($v) ?>"
                            <?= $value === $v
                                ? 'selected'
                                : '' ?>
                        >
                            <?= h($v) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </label>

        <?php endforeach; ?>

        <div class="reg-actions reg-filter-actions">

            <a
                class="reg-btn reg-btn-secondary"
                href="index.php"
            >
                Reset Filters
            </a>

            <button
                type="submit"
                class="reg-btn reg-btn-primary"
            >
                Apply Filters
            </button>

        </div>

    </form>

    <!-- RESULT COUNTER -->

    <div class="reg-table-toolbar">

        <div>

            <strong>Application Records</strong>

            <span>
                Showing <?= count($apps) ?>
                of <?= (int)$counts['Total'] ?>
                applications
            </span>

        </div>

    </div>

    <!-- APPLICATION TABLE -->

    <div class="reg-table">

        <table>

            <thead>

                <tr>
                    <th>Student</th>
                    <th>Course / Classification</th>
                    <th>Academic Period</th>
                    <th>Status</th>
                    <th class="reg-action-column">
                        Action
                    </th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($apps as $a): ?>

                    <tr>

                        <td>

                            <strong>
                                <?= h($a['full_name']) ?>
                            </strong>

                            <small>
                                <?= h($a['student_number']) ?>
                            </small>

                        </td>

                        <td>

                            <?= h($a['course']) ?>

                            <small>
                                <?= h(
                                    classificationlabel(
                                        $a['classification']
                                    )
                                ) ?>
                            </small>

                        </td>

                        <td>

                            <?= h($a['academic_year']) ?>

                            <small>
                                <?= h($a['semester']) ?>
                            </small>

                        </td>

                        <td>

                            <span class="reg-status <?= h(
                                strtolower(
                                    str_replace(
                                        ' ',
                                        '-',
                                        $a['status']
                                    )
                                )
                            ) ?>">

                                <?= h($a['status']) ?>

                            </span>

                        </td>

                        <td class="reg-action-column">

                            <a
                                class="reg-btn <?= 
                                    $a['status'] === 'Pending'
                                    ? 'reg-btn-primary'
                                    : 'reg-btn-secondary'
                                ?> reg-review"
                                href="review.php?id=<?= (int)$a['id'] ?>"
                            >

                                <?= $a['status'] === 'Pending'
                                    ? 'Review'
                                    : 'View Details' ?>

                                <span aria-hidden="true">
                                    →
                                </span>

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$apps): ?>

                    <tr>

                        <td colspan="5" class="reg-empty">

                            No matching enrollment
                            applications found.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php registrar_endpage(); ?>
