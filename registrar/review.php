
<?php

require_once __DIR__.'/../shared/enrollment.php';

role('registrar');

require_once __DIR__.'/includes/layout.php';

// ==========================================
// INITIALIZE APPLICATION
// ==========================================

$id = (int)($_GET['id'] ?? 0);

$error = '';

$selectedStatus = 'Approved';

$remarks = '';

// ==========================================
// PROCESS ENROLLMENT DECISION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $transactionStarted = false;

    try {

        $status = $_POST['status'] ?? '';

        $remarks = trim($_POST['remarks'] ?? '');

        $selectedStatus = $status;

        if (
            !in_array(
                $status,
                ['Approved', 'Rejected', 'For Revision'],
                true
            )
        ) {
            throw new DomainException(
                'Please select a valid enrollment decision.'
            );
        }

        if (
            $status !== 'Approved' &&
            $remarks === ''
        ) {
            throw new DomainException(
                'Please provide remarks for rejection or revision.'
            );
        }

        if (strlen($remarks) > 2000) {

            throw new DomainException(
                'Remarks must not exceed 2000 characters.'
            );

        }

        $conn->begin_transaction();

        $transactionStarted = true;

        $a = one(
            'SELECT *
             FROM enrollment_applications
             WHERE id=?
             FOR UPDATE',
            'i',
            $id
        );

        if (!$a || $a['status'] !== 'Pending') {

            throw new DomainException(
                'Only pending applications can be reviewed.'
            );

        }

        // UPDATE ENROLLMENT APPLICATION

        q(
            'UPDATE enrollment_applications
             SET status=?,
                 remarks=?,
                 processed_by=?,
                 processed_at=NOW()
             WHERE id=?',
            'ssii',
            $status,
            $remarks,
            $_SESSION['userID'],
            $id
        );

        // UPDATE LEGACY ENROLLMENT RECORD

        q(
            'UPDATE student_subject
             SET approved=?
             WHERE ID=?',
            'si',
            $status === 'Approved' ? '1' : '0',
            $a['legacy_id']
        );

        // RECORD PROCESSING HISTORY

        q(
            'INSERT INTO enrollment_history
             (
                 application_id,
                 actor_id,
                 old_status,
                 new_status,
                 remarks
             )
             VALUES (?, ?, ?, ?, ?)',
            'iisss',
            $id,
            $_SESSION['userID'],
            $a['status'],
            $status,
            $remarks
        );

        $conn->commit();

        $transactionStarted = false;

        header(
            'Location: review.php?id='.$id,
            true,
            303
        );

        exit;

    } catch (Throwable $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        $error = $e instanceof DomainException
            ? $e->getMessage()
            : 'Unable to process application. Please try again.';

    }

}

// ==========================================
// RETRIEVE APPLICATION
// ==========================================

$a = one(
    'SELECT *
     FROM enrollment_applications
     WHERE id=?',
    'i',
    $id
);

if (!$a) {

    http_response_code(404);

    exit('Application not found.');

}

$history = rows(
    'SELECT h.*, u.fullname
     FROM enrollment_history h
     JOIN usertbl u ON u.ID=h.actor_id
     WHERE application_id=?
     ORDER BY h.id',
    'i',
    $id
);

$statusClass = strtolower(
    str_replace(' ', '-', $a['status'])
);

registrar_page('Review Enrollment');

?>

<!-- ======================================
     BACK BUTTON
======================================= -->

<div class="reg-review-toolbar">

    <a
        href="index.php"
        class="reg-btn reg-btn-secondary reg-back"
    >

        <span aria-hidden="true">←</span>

        Back to Applications

    </a>

    <span class="reg-reference">
        Application #<?= (int)$id ?>
    </span>

</div>

<!-- ======================================
     APPLICATION HEADER
======================================= -->

<section class="reg-review-banner">

    <div>

        <small>ENROLLMENT APPLICATION</small>

        <h2><?= h($a['full_name']) ?></h2>

        <p>

            <?= h($a['student_number']) ?>

            &nbsp;·&nbsp;

            <?= h($a['course']) ?>

            &nbsp;·&nbsp;

            <?= h(
                classificationlabel(
                    $a['classification']
                )
            ) ?>

        </p>

    </div>

    <span class="reg-status <?= h($statusClass) ?>">

        <?= h($a['status']) ?>

    </span>

</section>

<!-- ======================================
     ERROR MESSAGE
======================================= -->

<?php if ($error !== ''): ?>

    <div class="reg-alert reg-alert-error" role="alert">

        <strong>Unable to save decision</strong>

        <p><?= h($error) ?></p>

    </div>

<?php endif; ?>

<!-- ======================================
     EXISTING ENROLLMENT DETAILS
======================================= -->

<div class="reg-review-details">

    <?php details($a); ?>

</div>

<!-- ======================================
     ENROLLMENT DECISION FORM
======================================= -->

<?php if ($a['status'] === 'Pending'): ?>

    <form
        class="card reg-panel reg-decision-form"
        method="post"
        id="decisionForm"
    >

        <?php token(); ?>

        <div class="reg-section-heading">

            <h2>Enrollment Decision</h2>

            <p class="reg-muted">

                Review the student's information and assigned
                subjects before submitting your decision.

            </p>

        </div>

        <div class="reg-decision-fields">

            <label for="decisionStatus">

                Enrollment Decision

                <select
                    name="status"
                    id="decisionStatus"
                    required
                >

                    <option
                        value="Approved"
                        <?= $selectedStatus === 'Approved'
                            ? 'selected'
                            : '' ?>
                    >
                        Approve Application
                    </option>

                    <option
                        value="Rejected"
                        <?= $selectedStatus === 'Rejected'
                            ? 'selected'
                            : '' ?>
                    >
                        Reject Application
                    </option>

                    <option
                        value="For Revision"
                        <?= $selectedStatus === 'For Revision'
                            ? 'selected'
                            : '' ?>
                    >
                        Request Revision
                    </option>

                </select>

            </label>

            <div
                class="reg-decision-hint"
                id="decisionHint"
            >
                Approve the application if the student
                satisfies the enrollment requirements.
            </div>

            <label for="decisionRemarks">

                Registrar Remarks

                <span
                    class="reg-required-label"
                    id="remarksRequirement"
                >
                    (Optional)
                </span>

                <textarea
                    name="remarks"
                    id="decisionRemarks"
                    maxlength="2000"
                    rows="5"
                    placeholder="Enter your enrollment assessment or additional remarks..."
                ><?= h($remarks) ?></textarea>

            </label>

            <div class="reg-field-footer">

                <span>
                    Remarks are required for rejection
                    and revision.
                </span>

                <span id="remarksCounter">
                    0 / 2000
                </span>

            </div>

        </div>

        <div class="reg-decision-warning">

            <strong>Before submitting</strong>

            <p>

                Verify the student's academic information
                and assigned subjects. Only pending
                applications can be processed through
                this form.

            </p>

        </div>

        <div class="reg-decision-actions">

            <a
                href="index.php"
                class="reg-btn reg-btn-secondary"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="reg-btn reg-btn-primary"
            >
                Save Decision
            </button>

        </div>

    </form>

<?php else: ?>

    <section class="card reg-panel">

        <div class="reg-section-heading">

            <h2>Enrollment Decision</h2>

            <p class="reg-muted">
                Current processing result of this application.
            </p>

        </div>

        <div class="reg-processed-info">

            <span>Current Status</span>

            <div>

                <span class="reg-status <?= h($statusClass) ?>">
                    <?= h($a['status']) ?>
                </span>

            </div>

            <span>Registrar Remarks</span>

            <p>

                <?= !empty($a['remarks'])
                    ? nl2br(h($a['remarks']))
                    : 'No additional remarks provided.' ?>

            </p>

            <?php if (!empty($a['processed_at'])): ?>

                <span>Processed On</span>

                <p><?= h($a['processed_at']) ?></p>

            <?php endif; ?>

        </div>

    </section>

<?php endif; ?>

<!-- ======================================
     PROCESSING HISTORY
======================================= -->

<section class="card reg-panel">

    <div class="reg-section-heading">

        <h2>Processing History</h2>

        <p class="reg-muted">

            Track the recorded status changes
            for this enrollment application.

        </p>

    </div>

    <?php if (!$history): ?>

        <div class="reg-empty">

            No processing history has been recorded.

        </div>

    <?php else: ?>

        <div class="reg-timeline">

            <?php foreach ($history as $r): ?>

                <?php

                $historyClass = strtolower(
                    str_replace(
                        ' ',
                        '-',
                        $r['new_status']
                    )
                );

                ?>

                <article class="reg-timeline-item">

                    <div class="reg-timeline-dot"></div>

                    <div class="reg-timeline-content">

                        <div class="reg-timeline-heading">

                            <strong>

                                <?= h($r['fullname']) ?>

                            </strong>

                            <span class="reg-status <?= h(
                                $historyClass
                            ) ?>">

                                <?= h($r['new_status']) ?>

                            </span>

                        </div>

                        <small>

                            <?= h($r['changed_at']) ?>

                        </small>

                        <?php if (!empty($r['remarks'])): ?>

                            <p>

                                <?= nl2br(h($r['remarks'])) ?>

                            </p>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<!-- ======================================
     BOTTOM NAVIGATION
======================================= -->

<div class="reg-bottom-navigation">

    <a
        href="index.php"
        class="reg-btn reg-btn-secondary"
    >
        ← Back to Applications
    </a>

</div>

<!-- ======================================
     DECISION FORM INTERACTION
======================================= -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('decisionForm');

    if (!form) {
        return;
    }

    const status = document.getElementById('decisionStatus');

    const remarks = document.getElementById('decisionRemarks');

    const hint = document.getElementById('decisionHint');

    const requirement = document.getElementById(
        'remarksRequirement'
    );

    const counter = document.getElementById('remarksCounter');

    const messages = {

        'Approved': {

            hint: 'Approve the application if the student satisfies the enrollment requirements.',

            placeholder: 'Example: All enrollment requirements and assigned subjects have been verified.'

        },

        'Rejected': {

            hint: 'Reject the application if the student does not satisfy the enrollment requirements.',

            placeholder: 'Explain why the enrollment application is being rejected.'

        },

        'For Revision': {

            hint: 'Request revision if the application requires corrections before approval.',

            placeholder: 'Specify the corrections or requirements that the student must address.'

        }

    };

    function updateDecision() {

        const decision = status.value;

        const config = messages[decision];

        if (!config) {
            return;
        }

        hint.textContent = config.hint;

        remarks.placeholder = config.placeholder;

        remarks.required = decision !== 'Approved';

        requirement.textContent = remarks.required
            ? '(Required)'
            : '(Optional)';

        requirement.classList.toggle(
            'is-required',
            remarks.required
        );

        hint.className = 'reg-decision-hint ' +
            decision.toLowerCase().replace(/\s+/g, '-');

    }

    function updateCounter() {

        counter.textContent =
            remarks.value.length + ' / 2000';

    }

    status.addEventListener('change', updateDecision);

    remarks.addEventListener('input', updateCounter);

    form.addEventListener('submit', function (event) {

        if (
            remarks.required &&
            remarks.value.trim() === ''
        ) {

            event.preventDefault();

            alert('Please provide your registrar remarks.');

            remarks.focus();

            return;

        }

        const confirmed = window.confirm(
            'Save this enrollment decision as "' +
            status.value +
            '"?'
        );

        if (!confirmed) {

            event.preventDefault();

        }

    });

    updateDecision();

    updateCounter();

});

</script>

<?php registrar_endpage(); ?>
