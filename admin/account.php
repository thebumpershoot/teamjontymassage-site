<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['adduser', 'removeuser'], true)) {
    csrf_check();
    $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $st->execute([$admin['id']]);
    if (!password_verify((string) ($_POST['current'] ?? ''), (string) $st->fetchColumn())) {
        flash('Your current password is wrong.', 'err');
        redirect('/admin/account.php#users');
    }
    if ($_POST['action'] === 'adduser') {
        $name = str_clean($_POST['u_name'] ?? '', 100);
        $email = strtolower(str_clean($_POST['u_email'] ?? '', 150));
        $pass = (string) ($_POST['u_pass'] ?? '');
        $chk = db()->prepare('SELECT COUNT(*) FROM admins WHERE email = ?');
        $chk->execute([$email]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Enter a valid email for the new login.', 'err');
        elseif ((int) $chk->fetchColumn() > 0) flash('There\'s already a login with that email.', 'err');
        elseif ($m = valid_password($pass)) flash('New login password: ' . $m, 'err');
        else {
            db()->prepare('INSERT INTO admins (email, name, password_hash, created_at) VALUES (?,?,?,?)')->execute([$email, $name, password_hash($pass, PASSWORD_DEFAULT), now()]);
            flash('Login added for ' . $email . '. Give them the password in person or by phone, and ask them to change it under Account.');
        }
    } else {
        $uid = (int) ($_POST['uid'] ?? 0);
        if ($uid === (int) $admin['id']) flash('You can\'t remove your own login.', 'err');
        else { db()->prepare('DELETE FROM admins WHERE id = ?')->execute([$uid]); flash('Login removed.'); }
    }
    redirect('/admin/account.php#users');
}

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
<?php $users = db()->query('SELECT id, name, email, last_login_at FROM admins ORDER BY id')->fetchAll(); ?>
<h2 id="users" style="margin-top:32px">Logins</h2>
<div class="grid g2" style="align-items:start">
  <section class="card">
    <ul class="list">
      <?php foreach ($users as $u): ?>
        <li style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px;border:1px solid var(--line);border-radius:6px;background:#fff">
          <span><span class="who"><?= h($u['name'] ?: $u['email']) ?></span><small><?= h($u['email']) ?> · <?= $u['last_login_at'] ? 'last in ' . h(fmt_dt($u['last_login_at'])) : 'never logged in' ?></small></span>
          <?php if ((int) $u['id'] === (int) $admin['id']): ?><span class="muted" style="font-size:13px">You</span><?php else: ?>
          <form method="post" class="actions" style="gap:6px"><?= csrf_field() ?><input type="hidden" name="action" value="removeuser"><input type="hidden" name="uid" value="<?= (int) $u['id'] ?>">
            <input name="current" type="password" placeholder="Your password" aria-label="Your password to confirm" required style="width:150px;padding:6px 8px;font-size:14px">
            <button class="btn danger sm" data-confirm="Remove this login?">Remove</button></form><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <form method="post" class="card form">
    <?= csrf_field() ?><input type="hidden" name="action" value="adduser">
    <h2>Add a login</h2>
    <label for="un">Name<input id="un" name="u_name" maxlength="100"></label>
    <label for="ue">Email<input id="ue" name="u_email" type="email" required maxlength="150" autocomplete="off"></label>
    <label for="up">Temporary password <span class="hint">At least 12 characters. They should change it after logging in.</span><input id="up" name="u_pass" type="password" minlength="12" required autocomplete="new-password"></label>
    <label for="uc">Your current password<input id="uc" name="current" type="password" required autocomplete="current-password"></label>
    <button class="btn ghost" type="submit">Add login</button>
  </form>
</div>
<?php admin_footer();
