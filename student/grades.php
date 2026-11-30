<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');
$q = $pdo->prepare('SELECT year_level_id,semester FROM students WHERE student_id=?');
$q->execute([$_SESSION['user_id']]);
$me = $q->fetch();

$q = $pdo->prepare('SELECT en.enrollment_id,sub.subject_code,sub.subject_name,sub.year_level_id,en.school_year,en.semester,g.grading_period,g.grade FROM student_subjects en JOIN subjects sub ON sub.subject_id=en.subject_id LEFT JOIN grades g ON g.enrollment_id=en.enrollment_id WHERE en.student_id=? ORDER BY sub.subject_name');
$q->execute([$_SESSION['user_id']]);
$byTerm = [];
foreach ($q->fetchAll() as $r) {
    $key = $r['year_level_id'] . '|' . $r['semester'];
    $eid = $r['enrollment_id'];
    $byTerm[$key][$eid] ??= ['code' => $r['subject_code'], 'name' => $r['subject_name'], 'sy' => $r['school_year'], 'q' => []];
    if ($r['grading_period'] !== null)
        $byTerm[$key][$eid]['q'][$r['grading_period']] = $r['grade'];
}
const QUARTERS = ['1st Quarter', '2nd Quarter', '3rd Quarter', '4th Quarter'];
page_header('My Grades'); ?>
<div class="page-heading">
    <div>
        <h1>My Grades</h1>
        <p class="muted">Your quarterly grades for Grade 11 and Grade 12, 1st and 2nd Semester.</p>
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
                        <th>Subject</th>
                        <th>SY</th>
                        <?php foreach (QUARTERS as $qn)
                            echo '<th class="center-cell">' . e(substr($qn, 0, 3)) . ' Qtr</th>'; ?>
                        <th class="center-cell">Average</th>
                        <th>Remarks</th>
                    </tr>
                    <?php foreach ($list as $r):
                        $vals = array_filter($r['q'], fn($v) => $v !== null);
                        $avg = $vals ? round(array_sum($vals) / count($vals), 2) : null; ?>
                        <tr>
                            <td><?= e($r['code'] . ' - ' . $r['name']) ?></td>
                            <td><?= e($r['sy']) ?></td>
                            <?php foreach (QUARTERS as $qn)
                                echo '<td class="center-cell">' . e($r['q'][$qn] ?? '—') . '</td>'; ?>
                            <td class="center-cell"><b><?= $avg === null ? '—' : e($avg) ?></b></td>
                            <td><?= $avg === null ? '—' : ($avg >= PASSING_GRADE ? 'Passed' : 'Failed') ?></td>
                        </tr><?php endforeach; ?>
                </table>
            </div>
            <p class="hint">Average is computed from the quarters recorded so far.</p>
        <?php else: ?>
            <p class="muted">No subjects or grades for this term yet.</p>
        <?php endif; ?>
    </div>
<?php endforeach;
page_footer(); ?>
