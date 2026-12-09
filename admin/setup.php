<?php
/* One-off setup: creates the tables, adds the treatments and the first admin login.
   Refuses to run once an admin exists. */
require __DIR__ . '/_init.php';
admin_headers();

$error = '';
$done = false;
try {
    db_migrate();
    $has_admin = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
} catch (Throwable $e) {
    error_log('TJM setup: ' . $e->getMessage());
    exit('Could not connect to the database. Check the details in tjm-config.php.');
}

if ($has_admin) {
    http_response_code(403);
    exit('Setup has already been completed. You can delete admin/setup.php.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['token'] ?? '');
    $name = str_clean($_POST['name'] ?? '', 100);
    $email = strtolower(str_clean($_POST['email'] ?? '', 150));
    $pass = (string) ($_POST['password'] ?? '');
    $ip = client_ip_hash();
    if (throttle_count('setup', $ip, 900) >= 5) {
        $error = 'Too many attempts. Wait 15 minutes.';
    } elseif (cfg('setup_token') === 'CHANGE-ME' || strlen((string) cfg('setup_token')) < 16 || !hash_equals((string) cfg('setup_token'), $token)) {
        throttle_hit('setup', $ip);
        $error = 'Setup token is wrong. It must match setup_token in tjm-config.php (at least 16 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif ($msg = valid_password($pass)) {
        $error = $msg;
    } else {
        try { app_key_bytes(); } catch (Throwable $e) { $error = 'app_key in tjm-config.php is not set correctly. ' . $e->getMessage(); }
        if (!$error) {
            seed_treatments();
            db()->prepare('INSERT INTO admins (email, name, password_hash, created_at) VALUES (?,?,?,?)')
                ->execute([$email, $name, password_hash($pass, PASSWORD_DEFAULT), now()]);
            $done = true;
        }
    }
}

$key_ok = true;
$key_problem = '';
try { app_key_bytes(); } catch (Throwable $e) {
    $key_ok = false;
    $raw = cfg('app_key');
    if (!extension_loaded('sodium')) {
        $key_problem = 'The PHP "sodium" extension is switched off on this website. Turn it on in hPanel (Websites > this site > Advanced > PHP Configuration > PHP extensions > sodium), then reload. Your key is probably fine.';
    } elseif (!is_string($raw) || $raw === '' || $raw === 'CHANGE-ME') {
        $key_problem = 'The site still sees app_key as empty or CHANGE-ME, so the saved file hasn\'t been picked up. Check you edited tjm-config.php in domains/tjm.creativetap.co.uk/ (not inside public_html) and saved it. If you did, wait a minute and reload: the server can cache the old file briefly.';
    } elseif ($raw !== trim($raw)) {
        $key_problem = 'The key has a space or line break before or after it. Remove it so the key sits directly between the quotes.';
    } elseif (base64_decode($raw, true) === false) {
        $key_problem = 'The key contains characters that shouldn\'t be there (' . strlen($raw) . ' characters found). It should be 44 characters ending in "=". Copy it again from the box below.';
    } else {
        $key_problem = 'The key is incomplete (' . strlen($raw) . ' characters, it should be 44 ending in "="). Part of it was probably cut off when copying. Click in the box below, select all, copy, and paste again.';
    }
    if (function_exists('opcache_invalidate')) {
        foreach (get_included_files() as $f) if (str_ends_with($f, 'tjm-config.php')) @opcache_invalidate($f, true);
    }
}

admin_header('Setup');
?>
<div class="login card">
  <h1>Set up</h1>
  <?php if (!$key_ok && !$done): ?>
    <div class="flash warn">
      <strong>Step 1: add your encryption key.</strong> Copy this into <code>'app_key' =&gt;</code> in tjm-config.php, save, and keep a copy in your password manager. Then reload this page.
      <?php if ($key_problem && cfg('app_key') !== 'CHANGE-ME'): ?><p style="margin:10px 0 0;color:#8a2c2c"><strong>Why it's not working yet:</strong> <?= h($key_problem) ?></p>
      <?php elseif ($key_problem): ?><p style="margin:10px 0 0;font-weight:400"><?= h($key_problem) ?></p><?php endif; ?>
      <input readonly value="<?= h(base64_encode(random_bytes(32))) ?>" style="margin-top:10px;font-family:monospace;font-size:14px">
      <span class="hint" style="display:block;margin-top:6px;font-weight:400">Generated on your server just now. It's different every time you load this page, so only the one you save counts.</span>
    </div>
  <?php endif; ?>
  <?php if ($done): ?>
    <p>All done. The database is ready and your login has been created.</p>
    <p><strong>Now delete <code>admin/setup.php</code> from the server.</strong></p>
    <p><a class="btn" href="/admin/login.php">Go to login</a></p>
  <?php else: ?>
    <?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
    <p class="sub">Creates the database tables, adds the treatments and makes the first admin login.</p>
    <form method="post" class="form" autocomplete="off">
      <label>Setup token<input name="token" type="password" required></label>
      <label>Your name<input name="name" value="Steve" required></label>
      <label>Login email<input name="email" type="email" value="info@teamjontymassage.com" required></label>
      <label>Password <span class="hint">At least 12 characters</span><input name="password" type="password" minlength="12" required autocomplete="new-password"></label>
      <button class="btn" type="submit">Create</button>
    </form>
  <?php endif; ?>
</div>
<?php admin_footer();
