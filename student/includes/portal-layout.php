<?php
function student_portal_page($title, $role = 'student') {
    global $conn;
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($title)?> | NumberOne University</title><link rel="stylesheet" href="student-shell.css?v=3"><link rel="stylesheet" href="student-ui.css?v=3"></head><body class="student-ui modern-student"><?php include __DIR__.'/header.php'; ?><main class="student-content"><div class="student-page-heading"><span>STUDENT PORTAL</span><h1><?=h($title)?></h1></div><?php
}
function student_portal_end() {
    ?></main><?php include __DIR__.'/footer.php'; ?><script src="student-shell.js?v=3"></script></body></html><?php
}
