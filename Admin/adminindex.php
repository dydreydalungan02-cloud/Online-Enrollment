
<?php
session_start();
include('logcheck.php');

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | NumberOne University</title>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>

<div class="admin-layout" id="adminLayout">

    <!-- MOBILE HAMBURGER BUTTON -->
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

    <!-- SIDEBAR BACKDROP -->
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
                    <strong>Dashboard</strong>
                </div>

            </div>

            <h1>Administrator Dashboard</h1>

            <p class="topbar-subtitle">
                Your university management workspace
            </p>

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


        <!-- WELCOME BANNER -->
        <section class="welcome-banner">

            <div class="welcome-content">

                <span class="welcome-tag">
                    <span class="welcome-tag-line"></span>
                    ADMINISTRATOR PORTAL
                </span>

                <h2>Welcome to<br>NumberOne University.</h2>

                <p>
                    Manage university accounts, academic subjects, and enrollment
                    information through your administrator workspace.
                </p>

                <div class="welcome-bottom">
                    <span class="welcome-bottom-line"></span>
                    <span>YOUR CENTRAL MANAGEMENT SPACE</span>
                </div>

            </div>

            <div class="welcome-decoration" aria-hidden="true">
                <div class="decoration-ring ring-one"></div>
                <div class="decoration-ring ring-two"></div>
                <div class="decoration-ring ring-three"></div>
                <div class="decoration-monogram">N1</div>
                <span class="decoration-caption">EST. NUMBERONE</span>
            </div>

        </section>

                
        <!-- MANAGEMENT CENTER -->
        <section class="dashboard-section">

            <div class="section-heading">

                <div>
                    <span class="section-eyebrow">01 / SYSTEM OVERVIEW</span>
                    <h2>Management Center</h2>
                    <p>Select a department to manage university records and information.</p>
                </div>

                <div class="section-side-label">
                    <span class="side-label-dot"></span>
                    ADMIN WORKSPACE
                </div>

            </div>

            <div class="management-grid">

                <!-- USER MANAGEMENT -->
                <a href="userreg.php" class="management-card">

                    <div class="card-top">
                        <span class="card-number">01</span>
                        <span class="card-arrow">↗</span>
                    </div>

                    <div class="card-icon icon-users">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="9" cy="8" r="3.2"></circle>
                            <path d="M3.5 19c.3-3.3 2.3-5 5.5-5s5.2 1.7 5.5 5"></path>
                            <path d="M16 5.2a3.2 3.2 0 0 1 0 6.2M17 14c2.2.5 3.4 2.1 3.6 5"></path>
                        </svg>
                    </div>

                    <span class="card-category">USER MANAGEMENT</span>
                    <h3>Manage Users</h3>
                    <p>View and manage student and system user accounts.</p>

                    <span class="card-action">
                        OPEN USER MANAGEMENT <span>→</span>
                    </span>

                </a>


                <!-- SUBJECT MANAGEMENT -->
                <a href="subjectreg.php" class="management-card">

                    <div class="card-top">
                        <span class="card-number">02</span>
                        <span class="card-arrow">↗</span>
                    </div>

                    <div class="card-icon icon-subjects">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v17H6.5A2.5 2.5 0 0 0 4 21.5z"></path>
                            <path d="M4 4.5v17M8 6h8M8 10h8"></path>
                        </svg>
                    </div>

                    <span class="card-category">ACADEMIC MANAGEMENT</span>
                    <h3>Manage Subjects</h3>
                    <p>Maintain academic subjects and their related information.</p>

                    <span class="card-action">
                        OPEN SUBJECT MANAGEMENT <span>→</span>
                    </span>

                </a>


                <!-- SECTION MANAGEMENT -->
                <a href="addnewsection.php" class="management-card">

                    <div class="card-top">
                        <span class="card-number">03</span>
                        <span class="card-arrow">↗</span>
                    </div>

                    <div class="card-icon icon-sections">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                            <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                        </svg>
                    </div>

                    <span class="card-category">ACADEMIC MANAGEMENT</span>
                    <h3>Manage Sections</h3>
                    <p>Create and manage academic sections and their year levels.</p>

                    <span class="card-action">
                        OPEN SECTION MANAGEMENT <span>→</span>
                    </span>

                </a>


                <!-- SCHEDULE MANAGEMENT -->
                <a href="addnewsched.php" class="management-card">

                    <div class="card-top">
                        <span class="card-number">04</span>
                        <span class="card-arrow">↗</span>
                    </div>

                    <div class="card-icon icon-schedules">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                            <path d="M16 2v4M8 2v4M3 9h18"></path>
                            <path d="m9 15 2 2 4-4"></path>
                        </svg>
                    </div>

                    <span class="card-category">ACADEMIC MANAGEMENT</span>
                    <h3>Manage Schedules</h3>
                    <p>Assign subjects, instructors, rooms, days, and class times.</p>

                    <span class="card-action">
                        OPEN SCHEDULE MANAGEMENT <span>→</span>
                    </span>

                </a>


                <!-- REPORTS -->
                <a href="includes/report.php" class="management-card">

                    <div class="card-top">
                        <span class="card-number">05</span>
                        <span class="card-arrow">↗</span>
                    </div>

                    <div class="card-icon icon-reports">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 3h10l4 4v14H5z"></path>
                            <path d="M15 3v5h4M8 13h8M8 17h8M8 9h3"></path>
                        </svg>
                    </div>

                    <span class="card-category">RECORDS AND REPORTS</span>
                    <h3>Generate Reports</h3>
                    <p>Access university records and the system report page.</p>

                    <span class="card-action">
                        OPEN REPORTS <span>→</span>
                    </span>

                </a>

            </div>

        </section>


        <!-- UNIVERSITY INFORMATION -->
        <section class="information-section">

            <div class="information-card">

                <div class="information-heading">

                    <div>
                        <span class="section-eyebrow">02 / INSTITUTIONAL PROFILE</span>
                        <h2>About NumberOne University</h2>
                    </div>

                    <div class="information-mark">N1</div>

                </div>

                <p class="institution-description">
                    NumberOne University is committed to providing quality
                    education and developing students equipped with the
                    knowledge, skills, and values needed for their future careers.
                </p>

                <div class="university-values">

                    <div class="value-item">
                        <span class="value-number">01</span>

                        <div>
                            <strong>Academic Excellence</strong>
                            <p>Promoting quality learning and continuous improvement.</p>
                        </div>
                    </div>

                    <div class="value-item">
                        <span class="value-number">02</span>

                        <div>
                            <strong>Student Development</strong>
                            <p>Supporting students in reaching their full potential.</p>
                        </div>
                    </div>

                    <div class="value-item">
                        <span class="value-number">03</span>

                        <div>
                            <strong>Integrity and Service</strong>
                            <p>Building responsible individuals and future leaders.</p>
                        </div>
                    </div>

                </div>

            </div>

        </section>

        <!-- FOOTER -->
        <footer class="admin-footer">
            <p>© <?php echo date('Y'); ?> NumberOne University. All rights reserved.</p>

            <span>
                ADMINISTRATOR PORTAL
                <span class="footer-divider">/</span>
                N1
            </span>
        </footer>

    </main>

</div>

<!-- MOBILE NAVIGATION SCRIPT -->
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

        link.addEventListener('click', function () {
            closeMenu();
        });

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
