<?php
require_once __DIR__ . '/../includes/functions.php';
if (logged_in())
  redirect_home();
$error = '';
$v = $_POST;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $number = trim($v['student_number'] ?? '');
  $password = $v['password'] ?? '';
  $semester = in_array($v['semester'] ?? '', SEMESTERS, true) ? $v['semester'] : SEMESTERS[0];
  if ($number === '' || trim($v['firstname'] ?? '') === '' || trim($v['lastname'] ?? '') === '')
    $error = 'Student number, first name and last name are required.';
  elseif (strlen($password) < 8)
    $error = 'Password must be at least 8 characters.';
  elseif ($password !== ($v['confirm_password'] ?? ''))
    $error = 'Password and confirmation do not match.';
  else {
    try {
      // Sign-ups are always Pending until an administrator enrolls the student.
      $pdo->prepare("INSERT INTO students(student_number,firstname,middlename,lastname,gender,birthdate,email,contact_number,address,year_level_id,semester,strand_id,enrollment_status,password) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'Pending',?)")
        ->execute([$number, trim($v['firstname']), trim($v['middlename'] ?? '') ?: null, trim($v['lastname']), ($v['gender'] ?? '') ?: null, ($v['birthdate'] ?? '') ?: null, trim($v['email'] ?? '') ?: null, trim($v['contact_number'] ?? '') ?: null, trim($v['address'] ?? '') ?: null, (int) ($v['year_level_id'] ?? 0), $semester, (int) ($v['strand_id'] ?? 0), password_hash($password, PASSWORD_DEFAULT)]);
      $_SESSION['flash'] = 'Sign-up successful! Your status is Pending until the administrator enrolls you. You can log in with your student number and password.';
      header('Location: ' . url_for('auth/login.php'));
      exit;
    } catch (PDOException $e) {
      $error = 'Could not sign up. The student number or email may already be registered.';
    }
  }
}
$years = $pdo->query('SELECT * FROM year_levels ORDER BY year_level_id')->fetchAll();
$strands = $pdo->query('SELECT * FROM strands ORDER BY strand_code')->fetchAll();
page_header('Sign Up'); ?>
<div class="auth-card wide">
  <h1>Student sign up</h1>
  <p class="muted">Create your account. Your enrollment status will be <b>Pending</b> until the school administrator
    enrolls you and assigns your subjects.</p>
  <?php if ($error)
    echo '<div class="error">' . e($error) . '</div>'; ?>
  <form method="post" class="form-grid">
    <label>Student Number<input name="student_number" required value="<?= e($v['student_number'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" value="<?= e($v['email'] ?? '') ?>"></label>
    <label>First Name<input name="firstname" required value="<?= e($v['firstname'] ?? '') ?>"></label>
    <label>Middle Name<input name="middlename" value="<?= e($v['middlename'] ?? '') ?>"></label>
    <label>Last Name<input name="lastname" required value="<?= e($v['lastname'] ?? '') ?>"></label>
    <label>Gender<select name="gender">
        <option value="">Select</option>
        <?php foreach (['Male', 'Female', 'Other'] as $g)
          echo '<option ' . (($v['gender'] ?? '') === $g ? 'selected' : '') . '>' . $g . '</option>'; ?>
      </select></label>
    <label>Birthdate<input type="date" name="birthdate" value="<?= e($v['birthdate'] ?? '') ?>"></label>
    <label>Contact Number<input name="contact_number" value="<?= e($v['contact_number'] ?? '') ?>"></label>
    <label>Year Level<select name="year_level_id" required><?php foreach ($years as $y)
      echo '<option value="' . $y['year_level_id'] . '" ' . (($v['year_level_id'] ?? '') == $y['year_level_id'] ? 'selected' : '') . '>' . e($y['year_level_name']) . '</option>'; ?></select></label>
    <label>Semester<select name="semester"><?php foreach (SEMESTERS as $s)
      echo '<option ' . (($v['semester'] ?? '') === $s ? 'selected' : '') . '>' . $s . '</option>'; ?></select></label>
    <label class="span-2">Strand<select name="strand_id" required><?php foreach ($strands as $t)
      echo '<option value="' . $t['strand_id'] . '" ' . (($v['strand_id'] ?? '') == $t['strand_id'] ? 'selected' : '') . '>' . e($t['strand_code'] . ' - ' . $t['strand_name']) . '</option>'; ?></select></label>
    <label class="span-2">Address<input name="address" value="<?= e($v['address'] ?? '') ?>"></label>
    <label>Password (8+ characters)<input type="password" name="password" minlength="8" required
        autocomplete="new-password"></label>
    <label>Confirm Password<input type="password" name="confirm_password" minlength="8" required
        autocomplete="new-password"></label>
    <button class="btn span-2">Sign up</button>
  </form>
  <p class="muted center">Already have an account? <a href="login.php">Login</a></p>
</div><?php page_footer(); ?>
