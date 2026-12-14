
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<ul class="student-nav-list">

    <!-- HOME -->
    <li>
        <a
            href="studentindex.php"
            class="<?php echo $currentPage === 'studentindex.php' ? 'active' : ''; ?>"
        >
            <span class="student-nav-icon">
                <i class="nav-icon nav-icon-home"></i>
            </span>

            <span class="student-nav-text">Home</span>
        </a>
    </li>


    <!-- MY PROFILE -->
    <li>
        <a
            href="studentprofile.php"
            class="<?php echo $currentPage === 'studentprofile.php' ? 'active' : ''; ?>"
        >
            <span class="student-nav-icon">
                <i class="nav-icon nav-icon-profile"></i>
            </span>

            <span class="student-nav-text">My Profile</span>
        </a>
    </li>


    <!-- ENROLLMENT -->
    <li>
        <a
            href="enroll.php"
            class="<?php echo $currentPage === 'enroll.php' ? 'active' : ''; ?>"
        >
            <span class="student-nav-icon">
                <i class="nav-icon nav-icon-enrollment"></i>
            </span>

            <span class="student-nav-text">Enrollment</span>
        </a>
    </li>


    <!-- LOG OUT -->
    <li class="student-nav-logout-item">

        <a href="includes/logout.php" class="student-nav-logout">

            <span class="student-nav-icon">
                <i class="nav-icon nav-icon-logout"></i>
            </span>

            <span class="student-nav-text">Log Out</span>

        </a>

    </li>

</ul>
