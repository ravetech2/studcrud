<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();
require_once __DIR__ . '/../config/db.php';

function base_url(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = rtrim(dirname($script), '/');
    if ($dir !== '' && in_array(basename($dir), ['admin', 'auth', 'student'], true)) {
        $dir = rtrim(dirname($dir), '/');
    }
    return $dir === '' ? '' : $dir;
}

function url_for(string $path): string
{
    $base = base_url();
    return $base . '/' . ltrim($path, '/');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function logged_in(): bool
{
    return !empty($_SESSION['role']);
}

function require_role(string $role): void
{
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . url_for('auth/login.php'));
        exit;
    }
}

function redirect_home(): void
{
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: ' . url_for('admin/dashboard.php'));
        exit;
    }
    if (($_SESSION['role'] ?? '') === 'student') {
        header('Location: ' . url_for('student/dashboard.php'));
        exit;
    }
}
//header
function page_header(string $title): void
{
    $role = $_SESSION['role'] ?? '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' | Senior High Portal</title><link rel="stylesheet" href="' . url_for('assets/css/style.css') . '"></head><body>';
    echo '<header class="topbar"><a class="brand" href="' . url_for('index.php') . '">SHS <span>Portal</span></a><nav>';
    if ($role === 'admin')
        echo '<a href="' . url_for('admin/dashboard.php') . '">Dashboard</a><a href="' . url_for('admin/students.php') . '">Students</a><a href="' . url_for('admin/enroll.php') . '">Enroll</a><a href="' . url_for('admin/subjects.php') . '">Subjects</a><a href="' . url_for('admin/grades.php') . '">Grades</a><a href="' . url_for('admin/year-levels.php') . '">Year Levels</a><a href="' . url_for('admin/strands.php') . '">Strands</a><a href="' . url_for('admin/manage-admin.php') . '">Admins</a><a href="' . url_for('admin/change-password.php') . '">Password</a>';
    elseif ($role === 'student')
        echo '<a href="' . url_for('student/dashboard.php') . '">Dashboard</a><a href="' . url_for('student/profile.php') . '">Profile</a><a href="' . url_for('student/subjects.php') . '">Subjects</a><a href="' . url_for('student/grades.php') . '">Grades</a><a href="' . url_for('student/change-password.php') . '">Password</a>';
    if ($role)
        echo '<a class="nav-logout" href="' . url_for('auth/logout.php') . '">Logout</a>';
    echo '</nav></header><main class="container">';
}
//footer
function page_footer(): void
{
    echo '</main><footer>Senior High School Management System</footer><script src="' . url_for('assets/js/app.js') . '"></script></body></html>';
}

function notice(): void
{
    if (!empty($_SESSION['flash'])) {
        echo '<div class="notice">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function field(string $label, string $name, string $value = '', string $type = 'text', bool $required = false): void
{
    echo '<label>' . e($label) . '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" ' . ($required ? 'required' : '') . '></label>';
}

const SEMESTERS = ['1st Semester', '2nd Semester'];
const PASSING_GRADE = 75;

/** All school terms in order: Grade 11 1st, Grade 11 2nd, Grade 12 1st, Grade 12 2nd. */
function terms(): array
{
    global $pdo;
    $years = $pdo->query('SELECT year_level_id, year_level_name FROM year_levels ORDER BY year_level_id')->fetchAll();
    $list = [];
    foreach ($years as $y)
        foreach (SEMESTERS as $sem)
            $list[] = [
                'key' => $y['year_level_id'] . '|' . $sem,
                'year_level_id' => (int) $y['year_level_id'],
                'year_level_name' => $y['year_level_name'],
                'semester' => $sem,
                'label' => $y['year_level_name'] . ' – ' . $sem,
            ];
    return $list;
}

function next_term(array $terms, int $yearId, string $semester): ?array
{
    foreach ($terms as $i => $t)
        if ($t['year_level_id'] === $yearId && $t['semester'] === $semester)
            return $terms[$i + 1] ?? null;
    return null;
}

function default_school_year(): string
{
    $y = (int) date('Y');
    return ((int) date('n') >= 6) ? $y . '-' . ($y + 1) : ($y - 1) . '-' . $y;
}

/**
 * Enroll an existing student in a term. The student record is kept; only the
 * grade level / semester change, and the term's subjects are assigned.
 */
function enroll_student_term(PDO $pdo, int $studentId, int $yearId, string $semester, string $schoolYear): array
{
    $q = $pdo->prepare('SELECT strand_id FROM students WHERE student_id=?');
    $q->execute([$studentId]);
    $strandId = $q->fetchColumn();
    if ($strandId === false)
        throw new RuntimeException('Student not found.');
    $strandId = (int) $strandId;
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE students SET year_level_id=?, semester=?, enrollment_status='Enrolled' WHERE student_id=?")
            ->execute([$yearId, $semester, $studentId]);
        $ins = $pdo->prepare('INSERT IGNORE INTO student_subjects(student_id,subject_id,school_year,semester) SELECT ?,subject_id,?,? FROM subjects WHERE year_level_id=? AND semester=? AND (strand_id IS NULL OR strand_id=?)');
        $ins->execute([$studentId, $schoolYear, $semester, $yearId, $semester, $strandId]);
        $added = $ins->rowCount();
        $c = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE year_level_id=? AND semester=? AND (strand_id IS NULL OR strand_id=?)');
        $c->execute([$yearId, $semester, $strandId]);
        $available = (int) $c->fetchColumn();
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['added' => $added, 'available' => $available];
}

/** Shared "change my password" page for admins and students. */
function change_password_page(string $role): void
{
    global $pdo;
    [$table, $idCol] = $role === 'admin' ? ['admin', 'admin_id'] : ['students', 'student_id'];
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $q = $pdo->prepare("SELECT password FROM `$table` WHERE `$idCol`=?");
        $q->execute([$_SESSION['user_id']]);
        $hash = $q->fetchColumn();
        if (!$hash || !password_verify($current, $hash))
            $error = 'Your current password is incorrect.';
        elseif (strlen($new) < 8)
            $error = 'The new password must be at least 8 characters.';
        elseif ($new !== $confirm)
            $error = 'The new password and confirmation do not match.';
        elseif ($new === $current)
            $error = 'The new password must be different from the current one.';
        else {
            $pdo->prepare("UPDATE `$table` SET password=? WHERE `$idCol`=?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $_SESSION['flash'] = 'Password changed successfully.';
            header('Location: ' . url_for($role . '/change-password.php'));
            exit;
        }
    }
    page_header('Change Password');
    echo '<div class="auth-card"><h1>Change password</h1><p class="muted">Enter your current password, then choose a new one.</p>';
    if ($error)
        echo '<div class="error">' . e($error) . '</div>';
    notice();
    echo '<form method="post"><label>Current password<input type="password" name="current_password" required autofocus></label>'
        . '<label>New password (8+ characters)<input type="password" name="new_password" minlength="8" required></label>'
        . '<label>Confirm new password<input type="password" name="confirm_password" minlength="8" required></label>'
        . '<button class="btn full">Update password</button></form></div>';
    page_footer();
}
