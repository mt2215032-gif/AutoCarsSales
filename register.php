<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('');
}

$v = ['name' => '', 'email' => '', 'phone' => '', 'country' => '', 'license_number' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) { $v[$k] = trim((string) ($_POST[$k] ?? '')); }
    $v['email'] = strtolower($v['email']);
    $password = (string) ($_POST['password'] ?? '');

    if ($v['name'] === '') { $errors[] = 'Please enter your name.'; }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if (strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters.'; }
    if ($password !== (string) ($_POST['password_confirm'] ?? '')) { $errors[] = 'Passwords do not match.'; }
    if (!$errors && q('SELECT 1 FROM users WHERE email = ?', [$v['email']])->fetch()) {
        $errors[] = 'An account with that email already exists.';
    }

    if (!$errors) {
        q("INSERT INTO users (name, email, password_hash, phone, country, license_number, role) VALUES (?, ?, ?, ?, ?, ?, 'customer')",
          [$v['name'], $v['email'], password_hash($password, PASSWORD_DEFAULT), $v['phone'] ?: null, $v['country'] ?: null, $v['license_number'] ?: null]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('Welcome to ' . APP_NAME . ', ' . $v['name'] . '!');
        $next = (string) ($_SESSION['after_login'] ?? '');
        unset($_SESSION['after_login']);
        if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        redirect('');
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<form class="card narrow" method="post">
  <h1>Create your account</h1>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <?= csrf_field() ?>
  <label>Full name<input type="text" name="name" required value="<?= e($v['name']) ?>"></label>
  <label>Email<input type="email" name="email" required value="<?= e($v['email']) ?>"></label>
  <div class="row2">
    <label>Phone<input type="tel" name="phone" value="<?= e($v['phone']) ?>"></label>
    <label>Country<input type="text" name="country" value="<?= e($v['country']) ?>"></label>
  </div>
  <label>Driving licence number<input type="text" name="license_number" value="<?= e($v['license_number']) ?>"></label>
  <div class="row2">
    <label>Password<input type="password" name="password" required minlength="8"></label>
    <label>Confirm password<input type="password" name="password_confirm" required minlength="8"></label>
  </div>
  <button class="btn btn-block" type="submit">Create account</button>
  <p class="muted">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a>.</p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
