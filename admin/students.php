<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
if (isset($_GET['delete'])) {
  $q = $pdo->prepare('DELETE FROM students WHERE student_id=?');
  try {
    $q->execute([(int) $_GET['delete']]);
    $_SESSION['flash'] = 'Student deleted.';
  } catch (PDOException $e) {
    $_SESSION['flash'] = 'Cannot delete a student with enrollment or grade records.';
  }
  header('Location: students.php');
  exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int) ($_POST['student_id'] ?? 0);
  $password = $_POST['password'] ?? '';
  $semester = in_array($_POST['semester'] ?? '', SEMESTERS, true) ? $_POST['semester'] : SEMESTERS[0];
  try {
    if ($password !== '' && strlen($password) < 8)
      throw new RuntimeException('Password must be at least 8 characters.');
    $fields = [$_POST['student_number'], $_POST['firstname'], $_POST['middlename'] ?: null, $_POST['lastname'], $_POST['gender'] ?: null, $_POST['birthdate'] ?: null, $_POST['email'] ?: null, $_POST['contact_number'] ?: null, $_POST['address'] ?: null, (int) $_POST['year_level_id'], $semester, (int) $_POST['strand_id'], $_POST['enrollment_status']];
    if ($id) {
      // Password is only changed when the admin types a new one.
      $sql = 'UPDATE students SET student_number=?,firstname=?,middlename=?,lastname=?,gender=?,birthdate=?,email=?,contact_number=?,address=?,year_level_id=?,semester=?,strand_id=?,enrollment_status=?';
      if ($password !== '') {
        $sql .= ',password=?';
        $fields[] = password_hash($password, PASSWORD_DEFAULT);
      }
      $fields[] = $id;
      $pdo->prepare($sql . ' WHERE student_id=?')->execute($fields);
      $_SESSION['flash'] = 'Student updated.' . ($password !== '' ? ' Password was changed.' : '');
    } else {
      throw new RuntimeException('New students register themselves on the Sign up page.');
    }
  } catch (RuntimeException $e) {
    $_SESSION['flash'] = $e->getMessage();
  } catch (PDOException $e) {
    $_SESSION['flash'] = 'Unable to save. Check unique student number/email and required selections.';
  }
  header('Location: students.php');
  exit;
}
$edit = null;
if (isset($_GET['edit'])) {
  $q = $pdo->prepare('SELECT * FROM students WHERE student_id=?');
  $q->execute([(int) $_GET['edit']]);
  $edit = $q->fetch();
}
$years = $pdo->query('SELECT * FROM year_levels ORDER BY year_level_id')->fetchAll();
$strands = $pdo->query('SELECT * FROM strands ORDER BY strand_code')->fetchAll();
$rows = $pdo->query('SELECT s.*,y.year_level_name,t.strand_code FROM students s JOIN year_levels y ON y.year_level_id=s.year_level_id JOIN strands t ON t.strand_id=s.strand_id ORDER BY s.student_id DESC')->fetchAll();
page_header('Students');
notice(); ?>
<div class="page-heading">
  <div>
    <p class="eyebrow">RECORDS</p>
    <h1>Students</h1>
  </div>
</div>
<?php if ($edit): ?>
<div class="panel">
  <h2>Edit student</h2>
  <p class="muted">The Student Number is the login username. Leave the password blank to keep the current one. To move
    a student to the next semester or grade level, use <a href="enroll.php">Enroll</a>. Subjects are assigned there,
    not here.</p>
  <form method="post" class="form-grid">
    <input type="hidden" name="student_id" value="<?= e($edit['student_id'] ?? '') ?>">
    <label>Student Number<input name="student_number" required value="<?= e($edit['student_number'] ?? '') ?>"></label>
    <label>First Name<input name="firstname" required value="<?= e($edit['firstname'] ?? '') ?>"></label>
    <label>Middle Name<input name="middlename" value="<?= e($edit['middlename'] ?? '') ?>"></label>
    <label>Last Name<input name="lastname" required value="<?= e($edit['lastname'] ?? '') ?>"></label>
    <label>Gender<select name="gender">
        <option value="">Select</option>
        <?php foreach (['Male', 'Female', 'Other'] as $v)
          echo '<option ' . (($edit['gender'] ?? '') === $v ? 'selected' : '') . '>' . $v . '</option>'; ?>
      </select></label>
    <label>Birthdate<input type="date" name="birthdate" value="<?= e($edit['birthdate'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
    <label>Contact Number<input name="contact_number" value="<?= e($edit['contact_number'] ?? '') ?>"></label>
    <label>Year Level<select name="year_level_id" required><?php foreach ($years as $v)
      echo '<option value="' . $v['year_level_id'] . '" ' . (($edit['year_level_id'] ?? '') == $v['year_level_id'] ? 'selected' : '') . '>' . e($v['year_level_name']) . '</option>'; ?></select></label>
    <label>Semester<select name="semester"><?php foreach (SEMESTERS as $v)
      echo '<option ' . (($edit['semester'] ?? SEMESTERS[0]) === $v ? 'selected' : '') . '>' . $v . '</option>'; ?></select></label>
    <label>Strand<select name="strand_id" required><?php foreach ($strands as $v)
      echo '<option value="' . $v['strand_id'] . '" ' . (($edit['strand_id'] ?? '') == $v['strand_id'] ? 'selected' : '') . '>' . e($v['strand_code']) . '</option>'; ?></select></label>
    <label>Status<select name="enrollment_status"><?php foreach (['Pending', 'Enrolled', 'Graduated', 'Dropped'] as $v)
      echo '<option ' . (($edit['enrollment_status'] ?? 'Pending') === $v ? 'selected' : '') . '>' . $v . '</option>'; ?></select></label>
    <label>New Password (leave blank to keep current)<input
        type="password" name="password" minlength="8" autocomplete="new-password"></label>
    <label class="span-2">Address<input name="address" value="<?= e($edit['address'] ?? '') ?>"></label>
    <button class="btn">Update</button>
    <a class="btn btn-outline" href="students.php">Cancel</a>
  </form>
</div>
<?php else: ?>
<!-- <div class="panel">
  <h2>New students</h2>
  <p class="muted">Students create their own account on the
    <a href="<?= e(url_for('auth/signup.php')) ?>" target="_blank">Sign up page</a>
    (<?= e((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . url_for('auth/signup.php')) ?>).
    They appear below as <b>Pending</b>. Click <b>Enroll</b> to confirm their term and assign subjects.</p>
</div> -->
<?php endif; ?>
<div class="panel">
  <h2>Student list</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student No.</th>
          <th>Name</th>
          <th>Grade Level</th>
          <th>Semester</th>
          <th>Strand</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody><?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['student_number']) ?></td>
            <td><?= e($r['firstname'] . ' ' . $r['lastname']) ?></td>
            <td><?= e($r['year_level_name']) ?></td>
            <td><?= e($r['semester']) ?></td>
            <td><?= e($r['strand_code']) ?></td>
            <td><span class="pill"><?= e($r['enrollment_status']) ?></span></td>
            <td><a href="enroll.php?student_id=<?= $r['student_id'] ?>">Enroll</a> · <a
                href="?edit=<?= $r['student_id'] ?>">Edit</a> · <a class="danger" data-confirm="Delete this student?"
                href="?delete=<?= $r['student_id'] ?>">Delete</a></td>
          </tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div><?php page_footer(); ?>
