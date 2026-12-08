<?php
require_once __DIR__ . '/bootstrap.php';

function icon_check(): string
{
    return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
}

function render_head(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php
}

function render_foot(): void
{
    echo "</body>\n</html>\n";
}

function render_flash(): void
{
    $flash = flash_get();
    if ($flash) {
        echo '<div class="alert alert-' . e($flash['type']) . '" role="status">' . e($flash['message']) . '</div>';
    }
}

function render_brand(string $href = 'index.php'): void
{
    echo '<a class="brand" href="' . e($href) . '"><span class="brand-mark">' . icon_check() . '</span>' . e(APP_NAME) . '</a>';
}

function render_logout_form(string $class): void
{
    echo '<form method="post" action="logout.php" class="inline-form">' . csrf_field()
        . '<button type="submit" class="btn ' . e($class) . '">Log Out</button></form>';
}

/** Top bar used on the landing, sign in and sign up pages. */
function render_topbar(): void
{
    $user = current_user();
    ?>
<header class="topbar">
    <?php render_brand(); ?>
    <nav class="topbar-actions">
        <?php if ($user): ?>
            <a class="btn btn-ghost" href="dashboard.php">Dashboard</a>
            <?php render_logout_form('btn-primary'); ?>
        <?php else: ?>
            <a class="btn btn-ghost" href="signin.php">Sign In</a>
            <a class="btn btn-primary" href="signup.php">Sign Up</a>
        <?php endif; ?>
    </nav>
</header>
<?php
}

/** Opens the dashboard shell: sidebar with nav and the logged-in user at the bottom. */
function render_shell_start(string $title, string $active = 'tasks'): void
{
    $user = require_login();
    render_head($title);
    $initial = strtoupper(substr($user['name'], 0, 1));
    ?>
<div class="shell">
    <aside class="sidebar">
        <?php render_brand('dashboard.php'); ?>
        <nav class="side-nav" aria-label="Main">
            <a class="nav-item<?= $active === 'tasks' ? ' active' : '' ?>" href="dashboard.php">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3.5" width="16" height="17" rx="3"/><path d="M8.5 9.5l1.8 1.8 3.2-3.3M8.5 16h7"/></svg>
                Tasks
            </a>
        </nav>
        <div class="side-user">
            <a class="side-user-info<?= $active === 'account' ? ' active' : '' ?>" href="account.php" title="Your account">
                <span class="avatar"><?= e($initial) ?></span>
                <span class="side-user-text">
                    <strong><?= e($user['name']) ?></strong>
                    <small><?= e($user['email']) ?></small>
                </span>
            </a>
            <?php render_logout_form('btn-peach btn-block'); ?>
        </div>
    </aside>
    <main class="main">
<?php
}

function render_shell_end(): void
{
    echo "    </main>\n</div>\n";
    render_foot();
}
