<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
const PERIODS = ['1st Quarter', '2nd Quarter', '3rd Quarter', '4th Quarter'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $eid = (int) ($_POST['enrollment_id'] ?? 0);
  $period = $_POST['grading_period'] ?? '';
  $raw = trim($_POST['grade'] ?? '');
  $remarks = trim($_POST['remarks'] ?? '');
  $q = $pdo->prepare('SELECT student_id FROM student_subjects WHERE enrollment_id=?');
  $q->execute([$eid]);
  $sid = (int) $q->fetchColumn();
  if (!$sid || !in_array($period, PERIODS, true) || !is_numeric($raw) || $raw < 0 || $raw > 100) {
    $_SESSION['flash'] = 'Could not save grade. Choose an enrolled subject, a period, and a grade from 0 to 100.';
  } else {
    if ($remarks === '')
      $remarks = (float) $raw >= PASSING_GRADE ? 'Passed' : 'Failed';
    try {
      $pdo->prepare('INSERT INTO grades(enrollment_id,grading_period,grade,remarks) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE grade=VALUES(grade),remarks=VALUES(remarks)')
        ->execute([$eid, $period, (float) $raw, $remarks]);
      $_SESSION['flash'] = 'Grade saved.';
    } catch (PDOException $e) {
      $_SESSION['flash'] = 'Could not save grade.';
    }
  }
  header('Location: grades.php' . ($sid ? '?student_id=' . $sid : ''));
  exit;
}

$sid = (int) ($_GET['student_id'] ?? 0);
$students = $pdo->query("SELECT student_id,student_number,CONCAT(firstname,' ',lastname) name FROM students ORDER BY lastname,firstname")->fetchAll();
$student = null;
$enrollments = [];
if ($sid) {
  $q = $pdo->prepare("SELECT s.student_id,s.student_number,CONCAT(s.firstname,' ',s.lastname) name,y.year_level_name,s.semester FROM students s JOIN year_levels y ON y.year_level_id=s.year_level_id WHERE s.student_id=?");
  $q->execute([$sid]);
  $student = $q->fetch();
  if ($student) {
    $q = $pdo->prepare('SELECT en.enrollment_id,en.school_year,en.semester,y.year_level_id,y.year_level_name,sub.subject_code,sub.subject_name FROM student_subjects en JOIN subjects sub ON sub.subject_id=en.subject_id JOIN year_levels y ON y.year_level_id=sub.year_level_id WHERE en.student_id=? ORDER BY y.year_level_id DESC,en.semester DESC,sub.subject_name');
    $q->execute([$sid]);
    $enrollments = $q->fetchAll();
  }
}
$sql = "SELECT st.student_number,CONCAT(st.firstname,' ',st.lastname) student,y.year_level_name,en.semester,en.school_year,sub.subject_code,sub.subject_name,g.grading_period,g.grade,g.remarks FROM grades g JOIN student_subjects en ON en.enrollment_id=g.enrollment_id JOIN students st ON st.student_id=en.student_id JOIN subjects sub ON sub.subject_id=en.subject_id JOIN year_levels y ON y.year_level_id=sub.year_level_id"
  . ($student ? ' WHERE st.student_id=?' : '') . ' ORDER BY g.date_recorded DESC LIMIT 100';
$q = $pdo->prepare($sql);
$q->execute($student ? [$sid] : []);
$rows = $q->fetchAll();
page_header('Grades');
notice(); ?>
<div class="page-heading">
  <div>
    <p class="eyebrow">ACADEMICS</p>
    <h1>Grade management</h1>
  </div>
</div>
<div class="panel">
  <h2>1. Choose student</h2>
  <form method="get" class="inline-form">
    <label>Student<select name="student_id" required>
        <option value="">Select student</option>
        <?php foreach ($students as $v)
          echo '<option value="' . $v['student_id'] . '" ' . ($v['student_id'] == $sid ? 'selected' : '') . '>' . e($v['student_number'] . ' - ' . $v['name']) . '</option>'; ?>
      </select></label>
    <button class="btn">Open</button>
  </form>
</div>
<?php if ($student): ?>
  <div class="panel">
    <h2>2. Encode grade &mdash; <?= e($student['name']) ?></h2>
    <p class="muted">Currently <?= e($student['year_level_name'] . ', ' . $student['semester']) ?>. Grades can be encoded
      for any term the student was enrolled in. Saving the same subject and period again updates the grade.</p>
    <?php if (!$enrollments): ?>
      <p class="muted">This student has no enrolled subjects yet. <a href="enroll.php?student_id=<?= $sid ?>">Enroll the
          student →</a></p>
    <?php else: ?>
      <form method="post" class="form-grid">
        <label class="span-2">Enrolled subject<select name="enrollment_id" required>
            <?php
            $cur = null;
            foreach ($enrollments as $en) {
              $g = $en['year_level_name'] . ' – ' . $en['semester'] . ' (SY ' . $en['school_year'] . ')';
              if ($g !== $cur) {
                if ($cur !== null)
                  echo '</optgroup>';
                echo '<optgroup label="' . e($g) . '">';
                $cur = $g;
              }
              echo '<option value="' . $en['enrollment_id'] . '">' . e($en['subject_code'] . ' - ' . $en['subject_name']) . '</option>';
            }
            echo '</optgroup>'; ?>
          </select></label>
        <label>Grading Period<select name="grading_period"><?php foreach (PERIODS as $v)
          echo '<option>' . $v . '</option>'; ?></select></label>
        <label>Grade (0-100)<input type="number" name="grade" min="0" max="100" step=".01" required></label>
        <label class="span-2">Remarks<input name="remarks" placeholder="Leave blank: Passed if <?= PASSING_GRADE ?> or higher, otherwise Failed"></label>
        <input type="hidden" name="student_id" value="<?= $sid ?>">
        <button class="btn">Save grade</button>
      </form>
    <?php endif; ?>
  </div>
<?php endif; ?>
<div class="panel">
  <h2><?= $student ? 'Recorded grades for ' . e($student['name']) : 'Recently recorded grades' ?></h2>
  <div class="table-wrap">
    <table>
      <tr>
        <th>Student</th>
        <th>Term</th>
        <th>Subject</th>
        <th>Period</th>
        <th>Grade</th>
        <th>Remarks</th>
      </tr><?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['student_number'] . ' - ' . $r['student']) ?></td>
          <td><?= e($r['year_level_name'] . ' ' . $r['semester'] . ' · SY ' . $r['school_year']) ?></td>
          <td><?= e($r['subject_code'] . ' ' . $r['subject_name']) ?></td>
          <td><?= e($r['grading_period']) ?></td>
          <td><?= e($r['grade']) ?></td>
          <td><?= e($r['remarks']) ?></td>
        </tr><?php endforeach; ?>
    </table>
  </div>
  <?php if (!$rows)
    echo '<p class="muted">No grades recorded yet.</p>'; ?>
</div><?php page_footer(); ?>
