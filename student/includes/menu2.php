
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<ul class="student-footer-nav">

    <li>
        <a
            href="studentindex.php"
            class="<?php echo $currentPage === 'studentindex.php' ? 'active' : ''; ?>"
        >
            Home
        </a>
    </li>

    <li>
        <a
            href="studentprofile.php"
            class="<?php echo $currentPage === 'studentprofile.php' ? 'active' : ''; ?>"
        >
            My Profile
        </a>
    </li>

    <li>
        <a
            href="enroll.php"
            class="<?php echo $currentPage === 'enroll.php' ? 'active' : ''; ?>"
        >
            Enrollment
        </a>
    </li>

    <li>
        <a href="includes/logout.php" class="student-footer-logout">
            Log Out
        </a>
    </li>

</ul>
