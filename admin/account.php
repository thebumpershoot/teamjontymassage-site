<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $st->execute([$admin['id']]);
    $hash = (string) $st->fetchColumn();
    $current = (string) ($_POST['current'] ?? '');
    if (!password_verify($current, $hash)) {
        $errors[] = 'Your current password is wrong.';
    } else {
        $name = str_clean($_POST['name'] ?? '', 100);
        $email = strtolower(str_clean($_POST['email'] ?? '', 150));
        $new = (string) ($_POST['new'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid login email.';
        if ($new !== '' && ($m = valid_password($new))) $errors[] = $m;
        if ($new !== '' && $new !== (string) ($_POST['new2'] ?? '')) $errors[] = 'The new passwords don\'t match.';
        if (!$errors) {
            db()->prepare('UPDATE admins SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $admin['id']]);
            if ($new !== '') {
                db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
                session_regenerate_id(true);
            }
            flash($new !== '' ? 'Details and password updated.' : 'Details updated.');
            redirect('/admin/account.php');
        }
    }
}

admin_header('Account', 'account', $admin);
?>
<h1>Account</h1>
<p class="sub">Change your login details or password.</p>
<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>
<form method="post" class="card form" style="max-width:520px">
  <?= csrf_field() ?>
  <label for="a-name">Name<input id="a-name" name="name" value="<?= h($admin['name']) ?>" maxlength="100"></label>
  <label for="a-email">Login email<input id="a-email" name="email" type="email" value="<?= h($admin['email']) ?>" autocomplete="username" required></label>
  <label for="a-new">New password <span class="hint">Leave blank to keep your current one. At least 12 characters.</span><input id="a-new" name="new" type="password" minlength="12" autocomplete="new-password"></label>
  <label for="a-new2">Repeat new password<input id="a-new2" name="new2" type="password" minlength="12" autocomplete="new-password"></label>
  <label for="a-cur">Current password <span class="hint">Needed to save any change</span><input id="a-cur" name="current" type="password" autocomplete="current-password" required></label>
  <div class="actions"><button class="btn" type="submit">Save</button></div>
</form>
<?php admin_footer();
