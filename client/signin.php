<?php
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/layout.php';
require_guest();

$error = null;
$email = '';

if (is_post()) {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $res = api('POST', 'auth/login.php', ['email' => $email, 'password' => $_POST['password'] ?? ''], false);

    if ($res['ok'] && $res['token']) {
        sign_in_locally($res['token'], $res['data']);
        redirect('dashboard.php');
    }
    $error = api_error_text($res);
}

render_head('Sign In');
render_topbar();
?>
<main class="auth-wrap">
    <section class="panel auth-panel">
        <h1>Welcome back</h1>
        <p class="muted">Sign in to see your tasks.</p>

        <?php render_flash(); ?>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Sign In</button>
        </form>
        <p class="muted center">New here? <a href="signup.php">Create an account</a></p>
    </section>
</main>
<?php render_foot();
