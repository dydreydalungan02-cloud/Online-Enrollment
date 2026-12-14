
<?php
$currentPage = basename($_SERVER['PHP_SELF']);

// Check whether the current page is inside Admin/includes/
$isInsideIncludes = (
    strpos(
        str_replace('\\', '/', $_SERVER['PHP_SELF']),
        '/includes/'
    ) !== false
);

// Set the correct relative path
$basePath = $isInsideIncludes ? '../' : '';

// Navigation links
$navigation = [
    [
        'file' => 'adminindex.php',
        'number' => '01',
        'label' => 'Dashboard',
        'url' => 'adminindex.php'
    ],
    [
        'file' => 'userreg.php',
        'number' => '02',
        'label' => 'Manage Users',
        'url' => 'userreg.php'
    ],
    [
        'file' => 'subjectreg.php',
        'number' => '03',
        'label' => 'Manage Subjects',
        'url' => 'subjectreg.php'
    ],
    [
        'file' => 'addnewsection.php',
        'number' => '04',
        'label' => 'Manage Sections',
        'url' => 'addnewsection.php'
    ],
    [
        'file' => 'addnewsched.php',
        'number' => '05',
        'label' => 'Manage Schedules',
        'url' => 'addnewsched.php'
    ],
    [
        'file' => 'report.php',
        'number' => '06',
        'label' => 'Generate Reports',
        'url' => 'includes/report.php'
    ]
];
?>

<nav aria-label="Admin navigation">

    <ul class="admin-navigation">

        <?php foreach ($navigation as $item): ?>

            <?php
                $isActive = ($currentPage === $item['file']);
                $link = $basePath . $item['url'];
            ?>

            <li>
                <a
                    href="<?php echo htmlspecialchars($link, ENT_QUOTES, 'UTF-8'); ?>"
                    class="<?php echo $isActive ? 'active' : ''; ?>"
                    <?php if ($isActive): ?>
                        aria-current="page"
                    <?php endif; ?>
                >

                    <span class="nav-number">
                        <?php echo htmlspecialchars($item['number'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>

                    <span class="nav-label">
                        <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>

                    <span class="nav-indicator"></span>

                </a>
            </li>

        <?php endforeach; ?>

        <!-- LOG OUT -->
        <li class="nav-logout">

            <a href="<?php echo htmlspecialchars($basePath . 'includes/logout.php', ENT_QUOTES, 'UTF-8'); ?>">

                <span class="nav-number">↗</span>

                <span class="nav-label">Log Out</span>

            </a>

        </li>

    </ul>

</nav>
