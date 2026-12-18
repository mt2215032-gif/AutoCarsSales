<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect(is_staff() ? 'admin/' : '');
}

$email = '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $u = q('SELECT id, password_hash, role FROM users WHERE email = ?', [$email])->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        $next = (string) ($_SESSION['after_login'] ?? '');
        unset($_SESSION['after_login']);
        // Only follow local paths, never another host.
        if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        redirect(in_array($u['role'], ['staff', 'admin'], true) ? 'admin/' : '');
    }
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<form class="card narrow" method="post">
  <h1>Sign in</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autofocus value="<?= e($email) ?>"></label>
  <label>Password<input type="password" name="password" required></label>
  <button class="btn btn-block" type="submit">Sign in</button>
  <p class="muted">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a>.</p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
