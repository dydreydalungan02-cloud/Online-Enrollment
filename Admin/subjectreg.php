
<?php
session_start();

include('logcheck.php');
require_once('includes/conn.php');

/* ================================================
   CSRF TOKEN
================================================ */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ================================================
   HELPER FUNCTION
================================================ */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ================================================
   RETRIEVE REGISTERED SUBJECTS
================================================ */

$getusers = mysqli_query(
    $conn,
    "SELECT * FROM subjecttbl ORDER BY subjectcode ASC"
);

if (!$getusers) {
    die("Unable to retrieve subjects: " . mysqli_error($conn));
}

$totalSubjects = mysqli_num_rows($getusers);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Subject Management | NumberOne University</title>

    <link rel="stylesheet" href="style.css?v=6">
</head>

<body>

<div class="admin-layout" id="adminLayout">

    <!-- MOBILE MENU BUTTON -->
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


    <!-- SIDEBAR OVERLAY -->
    <button
        type="button"
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-label="Close navigation menu"
        tabindex="-1"
    ></button>


    <!-- SIDEBAR -->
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

        <div class="sidebar-label">ADMINISTRATION</div>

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


    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- TOPBAR -->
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


        <!-- PAGE CONTENT -->
        <section class="admin-page-content">


            <!-- PAGE INTRODUCTION -->
            <div class="management-intro">

                <div>

                    <span class="management-eyebrow">
                        ACADEMIC MANAGEMENT
                    </span>

                    <h2>Subject Directory</h2>

                    <p>
                        Organize and maintain the subjects available
                        for student enrollment.
                    </p>

                </div>


                <div class="management-actions">

                    <a href="addnewsubj.php" class="admin-primary-button">
                        <span>+</span>
                        Add New Subject
                    </a>

                </div>

            </div>


            <!-- STATUS MESSAGES -->
            <?php if (isset($_GET['status'])): ?>

                <?php if ($_GET['status'] === 'deleted'): ?>

                    <p class="success-message">
                        Subject successfully deleted.
                    </p>

                <?php elseif ($_GET['status'] === 'notfound'): ?>

                    <p class="error-message">
                        Subject not found or already deleted.
                    </p>

                <?php elseif ($_GET['status'] === 'invalid'): ?>

                    <p class="error-message">
                        Invalid deletion request. Please try again.
                    </p>

                <?php elseif ($_GET['status'] === 'error'): ?>

                    <p class="error-message">
                        Unable to delete subject. It may be assigned to an existing schedule.
                    </p>

                <?php endif; ?>

            <?php endif; ?>


            <!-- SUMMARY CARDS -->
            <div class="management-summary-grid">

                <div class="management-summary-card">

                    <div class="summary-card-icon">01</div>

                    <div>
                        <span>TOTAL REGISTERED SUBJECTS</span>

                        <strong>
                            <?php echo number_format($totalSubjects); ?>
                        </strong>

                        <small>
                            Subjects available in the database
                        </small>
                    </div>

                </div>


                <div class="management-summary-card">

                    <div class="summary-card-icon">N1</div>

                    <div>
                        <span>ACADEMIC RECORDS</span>

                        <strong>Subjects</strong>

                        <small>
                            Course offerings and unit information
                        </small>
                    </div>

                </div>

            </div>


            <!-- SUBJECT TABLE PANEL -->
            <div class="management-table-panel">


                <!-- TABLE HEADING -->
                <div class="management-table-heading">

                    <div>

                        <span class="management-eyebrow">
                            UNIVERSITY DATABASE
                        </span>

                        <h3>All Registered Subjects</h3>

                        <p>
                            Search by subject code, subject name, or units.
                        </p>

                    </div>


                    <!-- SEARCH -->
                    <div class="management-search">

                        <span>⌕</span>

                        <input
                            type="search"
                            id="subjectSearch"
                            placeholder="Search subjects..."
                            aria-label="Search subjects"
                        >

                    </div>

                </div>


                <!-- SUBJECT TABLE -->
                <div class="management-table-wrapper">

                    <table
                        class="management-table"
                        id="subjectTable"
                    >

                        <thead>

                            <tr>
                                <th>SUBJECT CODE</th>
                                <th>SUBJECT NAME</th>
                                <th>UNITS</th>
                                <th class="action-column">ACTION</th>
                            </tr>

                        </thead>


                        <tbody>

                        <?php if ($totalSubjects === 0): ?>

                            <tr>
                                <td colspan="4" class="management-empty">
                                    No subjects have been registered yet.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php while ($subject = mysqli_fetch_assoc($getusers)): ?>

                                <?php
                                    $subjectID = (int)$subject['ID'];
                                ?>

                                <tr>

                                    <!-- SUBJECT CODE -->
                                    <td>

                                        <span class="table-id">
                                            <?php echo e($subject['subjectcode']); ?>
                                        </span>

                                    </td>


                                    <!-- SUBJECT NAME -->
                                    <td>

                                        <div class="table-subject">

                                            <div class="table-subject-icon">
                                                S
                                            </div>

                                            <div>

                                                <strong>
                                                    <?php echo e($subject['subjecttitle']); ?>
                                                </strong>

                                                <small>
                                                    Academic Subject
                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- UNITS -->
                                    <td>

                                        <span class="table-units">

                                            <?php echo e($subject['numofunits']); ?>

                                            <small>units</small>

                                        </span>

                                    </td>


                                    <!-- ACTION -->
                                    <td class="action-column">

                                        <form
                                            action="deletecurrsubj.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this subject? This action cannot be undone.');"
                                            style="display: inline;"
                                        >

                                            <input
                                                type="hidden"
                                                name="accid"
                                                value="<?php echo $subjectID; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo e($_SESSION['csrf_token']); ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="delete-button"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>


                    <!-- NO SEARCH RESULTS -->
                    <div
                        id="subjectNoResults"
                        class="management-no-results"
                        hidden
                    >
                        No matching subjects found.
                    </div>

                </div>


                <!-- TABLE FOOTER -->
                <div class="management-table-footer">

                    <span>
                        Showing
                        <strong>
                            <?php echo number_format($totalSubjects); ?>
                        </strong>
                        registered subject(s)
                    </span>

                    <span>NUMBERONE UNIVERSITY</span>

                </div>

            </div>

        </section>


        <!-- FOOTER -->
        <footer class="admin-page-footer">

            <span>
                © <?php echo date('Y'); ?> NumberOne University
            </span>

            <span>Academic Records Management</span>

        </footer>

    </main>

</div>


<!-- JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    // MOBILE SIDEBAR
    const layout = document.getElementById('adminLayout');
    const menuButton = document.getElementById('mobileMenuButton');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebar = document.getElementById('adminSidebar');

    if (layout && menuButton && overlay && sidebar) {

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

    }


    // SUBJECT SEARCH
    const searchInput = document.getElementById('subjectSearch');
    const table = document.getElementById('subjectTable');
    const noResults = document.getElementById('subjectNoResults');

    if (!searchInput || !table || !noResults) {
        return;
    }

    searchInput.addEventListener('input', function () {

        const searchValue = this.value.toLowerCase().trim();

        const rows = table.querySelectorAll('tbody tr');

        let visibleCount = 0;

        rows.forEach(function (row) {

            if (row.querySelector('.management-empty')) {
                return;
            }

            const rowText = row.textContent.toLowerCase();

            const matches = rowText.includes(searchValue);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount++;
            }

        });

        noResults.hidden = visibleCount !== 0;

    });

});
</script>

</body>
</html>

<?php
mysqli_free_result($getusers);
?>
