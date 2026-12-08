<?php
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/layout.php';
require_guest();

$error = null;
$old = ['name' => '', 'email' => ''];

if (is_post()) {
    csrf_verify();
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($password !== ($_POST['confirm'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        $res = api('POST', 'auth/signup.php', ['name' => $old['name'], 'email' => $old['email'], 'password' => $password], false);
        if ($res['ok']) {
            $login = api('POST', 'auth/login.php', ['email' => $old['email'], 'password' => $password], false);
            if ($login['ok'] && $login['token']) {
                sign_in_locally($login['token'], $login['data']);
                flash_set('success', 'Your account is ready.');
                redirect('dashboard.php');
            }
            flash_set('success', 'Account created. Please sign in.');
            redirect('signin.php');
        }
        $error = api_error_text($res);
    }
}

render_head('Sign Up');
render_topbar();
?>
<main class="auth-wrap">
    <section class="panel auth-panel">
        <h1>Create your account</h1>
        <p class="muted">It takes a few seconds.</p>

        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span>Name</span>
                <input type="text" name="name" value="<?= e($old['name']) ?>" maxlength="64" autocomplete="name" required autofocus>
            </label>
            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="<?= e($old['email']) ?>" maxlength="64" autocomplete="email" required>
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" minlength="6" autocomplete="new-password" required>
                <small class="hint">At least 6 characters</small>
            </label>
            <label class="field">
                <span>Confirm password</span>
                <input type="password" name="confirm" autocomplete="new-password" required>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Sign Up</button>
        </form>
        <p class="muted center">Already have an account? <a href="signin.php">Sign in</a></p>
    </section>
</main>
<?php render_foot();
