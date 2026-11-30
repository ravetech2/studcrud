<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
if (isset($_GET['delete']) && (int) $_GET['delete'] !== (int) $_SESSION['user_id']) {
    $q = $pdo->prepare('DELETE FROM admin WHERE admin_id=?');
    $q->execute([(int) $_GET['delete']]);
    $_SESSION['flash'] = 'Administrator deleted.';
    header('Location: manage-admin.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['admin_id'] ?? 0);
    try {
        if ($id) {
            // Edit: update the name, and the password only if a new one is typed.
            $password = $_POST['password'] ?? '';
            if ($password !== '' && strlen($password) < 8)
                throw new RuntimeException('Password must be at least 8 characters.');
            if ($password !== '') {
                $pdo->prepare('UPDATE admin SET fullname=?, password=? WHERE admin_id=?')
                    ->execute([trim($_POST['fullname']), password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $pdo->prepare('UPDATE admin SET fullname=? WHERE admin_id=?')->execute([trim($_POST['fullname']), $id]);
            }
            if ($id === (int) $_SESSION['user_id'])
                $_SESSION['fullname'] = trim($_POST['fullname']);
            $_SESSION['flash'] = 'Administrator updated.' . ($password !== '' ? ' Password was changed.' : '');
        } else {
            $q = $pdo->prepare('INSERT INTO admin(username,password,fullname) VALUES(?,?,?)');
            $q->execute([trim($_POST['username']), password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['fullname'])]);
            $_SESSION['flash'] = 'Administrator added.';
        }
    } catch (RuntimeException $e) {
        $_SESSION['flash'] = $e->getMessage();
    } catch (PDOException $e) {
        $_SESSION['flash'] = 'Could not save administrator. Username may already exist.';
    }
    header('Location: manage-admin.php');
    exit;
}
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT admin_id,username,fullname FROM admin WHERE admin_id=?');
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch();
}
$rows = $pdo->query('SELECT admin_id,username,fullname,created_at FROM admin ORDER BY admin_id')->fetchAll();
page_header('Manage Administrators');
notice(); ?>
<div class="page-heading">
    <h1>Administrators</h1>
</div>
<div class="panel">
    <h2><?= $edit ? 'Edit administrator' : 'Add administrator' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="admin_id" value="<?= e($edit['admin_id'] ?? '') ?>">
        <label>Full Name<input name="fullname" required value="<?= e($edit['fullname'] ?? '') ?>"></label>
        <label>Username<input name="username" required value="<?= e($edit['username'] ?? '') ?>"
                <?= $edit ? 'readonly' : '' ?>></label>
        <label><?= $edit ? 'New Password (leave blank to keep current)' : 'Password (8+ characters)' ?><input
                type="password" name="password" minlength="8" autocomplete="new-password"
                <?= $edit ? '' : 'required' ?>></label>
        <button class="btn"><?= $edit ? 'Update admin' : 'Add admin' ?></button>
        <?php if ($edit)
            echo '<a class="btn btn-outline" href="manage-admin.php">Cancel</a>'; ?>
    </form>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Created</th>
                <th>Action</th>
            </tr><?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['fullname']) ?></td>
                    <td><?= e($r['username']) ?></td>
                    <td><?= e($r['created_at']) ?></td>
                    <td><a href="?edit=<?= $r['admin_id'] ?>">Edit / reset password</a>
                        <?php if ($r['admin_id'] != $_SESSION['user_id'])
                            echo ' · <a class="danger" data-confirm="Delete administrator?" href="?delete=' . $r['admin_id'] . '">Delete</a>';
                        else
                            echo ' · (current account)'; ?>
                    </td>
                </tr><?php endforeach; ?>
        </table>
    </div>
</div><?php page_footer(); ?>
