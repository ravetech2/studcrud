<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');
$q = $pdo->prepare('SELECT year_level_id,semester FROM students WHERE student_id=?');
$q->execute([$_SESSION['user_id']]);
$me = $q->fetch();

$q = $pdo->prepare('SELECT sub.subject_code,sub.subject_name,sub.units,sub.year_level_id,en.school_year,en.semester FROM student_subjects en JOIN subjects sub ON sub.subject_id=en.subject_id WHERE en.student_id=? ORDER BY sub.subject_name');
$q->execute([$_SESSION['user_id']]);
$byTerm = [];
foreach ($q->fetchAll() as $r)
    $byTerm[$r['year_level_id'] . '|' . $r['semester']][] = $r;

page_header('My Subjects'); ?>
<div class="page-heading">
    <div>
        <h1>My Subjects</h1>
        <p class="muted">Your enrolled subjects for Grade 11 and Grade 12, 1st and 2nd Semester.</p>
    </div>
</div>
<?php foreach (terms() as $t):
    $list = $byTerm[$t['key']] ?? [];
    $isCurrent = (int) $me['year_level_id'] === $t['year_level_id'] && $me['semester'] === $t['semester']; ?>
    <div class="panel">
        <div class="term-head">
            <h2><?= e($t['label']) ?></h2>
            <?php if ($isCurrent)
                echo '<span class="pill current">Current term</span>';
            elseif (!$list)
                echo '<span class="pill empty">Not enrolled</span>'; ?>
        </div>
        <?php if ($list): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Code</th>
                        <th>Subject</th>
                        <th>Units</th>
                        <th>School Year</th>
                    </tr>
                    <?php $units = 0;
                    foreach ($list as $r):
                        $units += (float) $r['units']; ?>
                        <tr>
                            <td><?= e($r['subject_code']) ?></td>
                            <td><?= e($r['subject_name']) ?></td>
                            <td><?= e($r['units']) ?></td>
                            <td><?= e($r['school_year']) ?></td>
                        </tr><?php endforeach; ?>
                    <tr>
                        <td></td>
                        <td><b>Total units</b></td>
                        <td><b><?= e($units) ?></b></td>
                        <td></td>
                    </tr>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">No subjects for this term yet.</p>
        <?php endif; ?>
    </div>
<?php endforeach;
page_footer(); ?>
