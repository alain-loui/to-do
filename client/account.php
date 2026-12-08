<?php
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $res = api('PUT', 'profile/update.php', [
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
        ]);
        if ($res['ok']) {
            $_SESSION['user'] = ['id' => $res['data']['id'], 'name' => $res['data']['name'], 'email' => $res['data']['email']];
            flash_set('success', 'Your details were updated.');
        } else {
            flash_set('error', api_error_text($res));
        }
        redirect('account.php');
    }

    if ($action === 'delete') {
        if (empty($_POST['confirm'])) {
            flash_set('error', 'Tick the box to confirm you want to delete your account.');
            redirect('account.php');
        }
        $res = api('DELETE', 'profile/delete.php');
        if ($res['ok']) {
            sign_out_locally();
            flash_set('success', 'Your account and tasks were deleted.');
            redirect('index.php');
        }
        flash_set('error', api_error_text($res));
        redirect('account.php');
    }
}

$res = api('GET', 'profile/view.php');
$profile = $res['ok'] ? $res['data'] : current_user();
$memberSince = !empty($profile['createdAt']) ? date('F j, Y', strtotime($profile['createdAt'])) : null;

render_shell_start('Account', 'account');
?>
<div class="page-head">
    <div>
        <h1>Your account</h1>
        <?php if ($memberSince): ?><p class="muted">Member since <?= e($memberSince) ?></p><?php endif; ?>
    </div>
</div>

<?php render_flash(); ?>

<section class="panel account-panel">
    <h2>Your details</h2>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <label class="field">
            <span>Name</span>
            <input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="64" required>
        </label>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" value="<?= e($profile['email']) ?>" maxlength="64" required>
        </label>
        <div><button class="btn btn-primary" type="submit">Save Changes</button></div>
    </form>
</section>

<section class="panel account-panel danger">
    <h2>Delete account</h2>
    <p class="muted">This removes your account and every task in it. It cannot be undone.</p>
    <form method="post" class="form" onsubmit="return confirm('Delete your account for good?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <label class="check">
            <input type="checkbox" name="confirm" value="1">
            <span>I understand my account and tasks will be deleted.</span>
        </label>
        <div><button class="btn btn-primary" type="submit">Delete My Account</button></div>
    </form>
</section>
<?php render_shell_end();
