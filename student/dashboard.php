<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');
$q = $pdo->prepare('SELECT s.*,y.year_level_name,t.strand_code,t.strand_name FROM students s JOIN year_levels y ON y.year_level_id=s.year_level_id JOIN strands t ON t.strand_id=s.strand_id WHERE student_id=?');
$q->execute([$_SESSION['user_id']]);
$s = $q->fetch();
// Subjects in the student's current term (grade level + semester).
$q = $pdo->prepare('SELECT COUNT(*) FROM student_subjects en JOIN subjects sub ON sub.subject_id=en.subject_id WHERE en.student_id=? AND sub.year_level_id=? AND en.semester=?');
$q->execute([$_SESSION['user_id'], $s['year_level_id'], $s['semester']]);
$subjects = (int) $q->fetchColumn();
page_header('Student Dashboard'); ?>
<div class="page-heading">
    <div>
        <p class="eyebrow">STUDENT PORTAL</p>
        <h1>Hello, <?= e($_SESSION['fullname']) ?>!</h1>
        <p class="muted">Here is your academic overview.</p>
    </div>
</div>
<?php if ($s['enrollment_status'] === 'Pending')
    echo '<div class="notice">Your enrollment is <b>Pending</b>. The administrator will enroll you and assign your subjects soon.</div>'; ?>
<div class="stats">
    <div class="stat-card"><span>Student Number</span><strong class="small-stat"><?= e($s['student_number']) ?></strong>
    </div>
    <div class="stat-card"><span>Current Term</span><strong class="small-stat"><?= e($s['year_level_name']) ?>
            &middot; <?= e(str_replace(' Semester', ' Sem', $s['semester'])) ?></strong></div>
    <div class="stat-card"><span>Strand</span><strong class="small-stat"><?= e($s['strand_code']) ?></strong></div>
    <div class="stat-card"><span>Subjects this term</span><strong><?= $subjects ?></strong></div>
</div>
<div class="panel">
    <h2>Student information</h2>
    <p><b>Full name:</b> <?= e($s['firstname'] . ' ' . $s['middlename'] . ' ' . $s['lastname']) ?></p>
    <p><b>Strand:</b> <?= e($s['strand_name']) ?></p>
    <p><b>Current term:</b> <?= e($s['year_level_name'] . ' – ' . $s['semester']) ?></p>
    <p><b>Enrollment status:</b> <span class="pill"><?= e($s['enrollment_status']) ?></span></p>
    <p class="muted">Your records for Grade 11 and Grade 12 (1st and 2nd Semester) stay on your account. See them under
        <a href="subjects.php">Subjects</a> and <a href="grades.php">Grades</a>.</p>
</div><?php page_footer(); ?>
