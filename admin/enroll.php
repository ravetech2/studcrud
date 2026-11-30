<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$terms = terms();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $sid = (int) ($_POST['student_id'] ?? 0);
  $sy = trim($_POST['school_year'] ?? '');
  $term = null;
  foreach ($terms as $t)
    if ($t['key'] === ($_POST['term'] ?? ''))
      $term = $t;
  if (!$sid || !$term || !preg_match('/^\d{4}-\d{4}$/', $sy)) {
    $_SESSION['flash'] = 'Choose a student, a term, and a school year like 2026-2027.';
  } else {
    try {
      $res = enroll_student_term($pdo, $sid, $term['year_level_id'], $term['semester'], $sy);
      $q = $pdo->prepare("SELECT CONCAT(firstname,' ',lastname) FROM students WHERE student_id=?");
      $q->execute([$sid]);
      $msg = $q->fetchColumn() . ' is now enrolled in ' . $term['label'] . ' (SY ' . $sy . ').';
      if ($res['available'] === 0)
        $msg .= ' No subjects exist for this term/strand yet — add them under Subjects, then enroll again.';
      else
        $msg .= ' ' . $res['added'] . ' subject(s) added, ' . ($res['available'] - $res['added']) . ' already assigned.';
      $_SESSION['flash'] = $msg;
    } catch (Throwable $e) {
      $_SESSION['flash'] = 'Could not enroll the student.';
    }
  }
  header('Location: enroll.php');
  exit;
}

$students = $pdo->query('SELECT s.student_id,s.student_number,s.firstname,s.lastname,s.year_level_id,s.semester,s.enrollment_status,y.year_level_name,t.strand_code,
  (SELECT COUNT(*) FROM student_subjects en JOIN subjects sub ON sub.subject_id=en.subject_id WHERE en.student_id=s.student_id AND sub.year_level_id=s.year_level_id AND en.semester=s.semester) AS subject_count,
  (SELECT MAX(school_year) FROM student_subjects WHERE student_id=s.student_id) AS last_sy
  FROM students s JOIN year_levels y ON y.year_level_id=s.year_level_id JOIN strands t ON t.strand_id=s.strand_id ORDER BY s.lastname,s.firstname')->fetchAll();

$pick = (int) ($_GET['student_id'] ?? 0);
$preTerm = $terms[0]['key'] ?? '';
$nextKeys = [];
foreach ($students as $s) {
  $n = next_term($terms, (int) $s['year_level_id'], $s['semester']);
  $nextKeys[$s['student_id']] = $n ? $n['key'] : $s['year_level_id'] . '|' . $s['semester'];
  if ($s['student_id'] == $pick)
    $preTerm = $nextKeys[$s['student_id']];
}
page_header('Enroll Students');
notice(); ?>
<div class="page-heading">
  <div>
    <p class="eyebrow">ENROLLMENT</p>
    <h1>Enroll students</h1>
    <!-- <p class="muted">Move an existing student to Grade 11 1st/2nd Semester or Grade 12 1st/2nd Semester. The student
      record, login and past grades are kept &mdash; only the grade level and semester change, and that term's subjects
      are assigned automatically.</p> -->
  </div>
</div>
<div class="panel">
  <h2>Enroll in a term</h2>
  <form method="post" class="form-grid">
    <label>Student<select name="student_id" required data-next-term="#term">
        <option value="">Select student</option>
        <?php foreach ($students as $s)
          echo '<option value="' . $s['student_id'] . '" data-next="' . e($nextKeys[$s['student_id']]) . '" ' . ($s['student_id'] == $pick ? 'selected' : '') . '>' . e($s['student_number'] . ' – ' . $s['firstname'] . ' ' . $s['lastname'] . ' (now: ' . $s['year_level_name'] . ', ' . $s['semester'] . ')') . '</option>'; ?>
      </select></label>
    <label>Term<select name="term" id="term" required>
        <?php foreach ($terms as $t)
          echo '<option value="' . e($t['key']) . '" ' . ($t['key'] === $preTerm ? 'selected' : '') . '>' . e($t['label']) . '</option>'; ?>
      </select></label>
    <label>School Year<input name="school_year" placeholder="2026-2027" pattern="\d{4}-\d{4}"
        value="<?= e(default_school_year()) ?>" required></label>
    <button class="btn">Enroll &amp; assign subjects</button>
  </form>
  <p class="hint">Picking a student pre-selects their next term. Subjects are matched by grade level, semester and strand
    (core/applied subjects apply to every strand). Enrolling twice for the same term is safe &mdash; nothing is duplicated.
    After a student finishes Grade 12 2nd Semester, set their status to Graduated in Students.</p>
</div>
<div class="panel">
  <h2>Current enrollment</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student No.</th>
          <th>Name</th>
          <th>Strand</th>
          <th>Current term</th>
          <th>Subjects</th>
          <th>Latest SY</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody><?php foreach ($students as $s): ?>
          <tr>
            <td><?= e($s['student_number']) ?></td>
            <td><?= e($s['firstname'] . ' ' . $s['lastname']) ?></td>
            <td><?= e($s['strand_code']) ?></td>
            <td><?= e($s['year_level_name'] . ' – ' . $s['semester']) ?></td>
            <td><?= (int) $s['subject_count'] ?></td>
            <td><?= e($s['last_sy'] ?? '—') ?></td>
            <td><span class="pill"><?= e($s['enrollment_status']) ?></span></td>
            <td><a href="?student_id=<?= $s['student_id'] ?>">Enroll next →</a></td>
          </tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div><?php page_footer(); ?>
