<?php
require __DIR__ . '/_init.php';
admin_headers();

if (current_admin()) redirect('/admin/');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = str_clean($_POST['email'] ?? '', 150);
    $error = admin_login($email, (string) ($_POST['password'] ?? ''));
    if ($error === '') redirect('/admin/');
}

admin_header('Log in');
?>
<div class="login card">
  <h1>TJM admin</h1>
  <?php if ($error): ?><div class="flash err" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label for="email">Email<input id="email" name="email" type="email" value="<?= h($email) ?>" autocomplete="username" required autofocus></label>
    <label for="password">Password<input id="password" name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn" type="submit">Log in</button>
  </form>
</div>
<?php admin_footer();
