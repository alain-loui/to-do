<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$user = current_user();

render_head('Your tasks in one place');
render_topbar();
?>
<main>
    <?php if ($flash = flash_get()): ?>
        <div class="landing-flash"><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div></div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-copy">
            <h1>Your tasks, calm and in one place.</h1>
            <p class="lead">Write down what needs doing, mark it done when it is, and let the rest of the day get quieter.</p>
            <div class="hero-actions">
                <?php if ($user): ?>
                    <a class="btn btn-primary btn-lg" href="dashboard.php">Open Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-lg" href="signup.php">Sign Up</a>
                    <a class="btn btn-ghost btn-lg" href="signin.php">Sign In</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-stack" aria-hidden="true">
            <div class="task-card sample sample-1">
                <span class="task-mark"></span>
                <div class="task-body"><div class="task-title">Plan the week</div><div class="task-meta">In progress</div></div>
            </div>
            <div class="task-card sample sample-2 done">
                <span class="task-mark"><?= icon_check() ?></span>
                <div class="task-body"><div class="task-title">Send the invoice</div><div class="task-meta">Completed</div></div>
            </div>
            <div class="task-card sample sample-3">
                <span class="task-mark"></span>
                <div class="task-body"><div class="task-title">Book the dentist</div><div class="task-meta">In progress</div></div>
            </div>
        </div>
    </section>

    <section class="steps">
        <article class="panel step"><span class="step-no">1</span><h3>Make an account</h3><p>Only you can see and change your tasks.</p></article>
        <article class="panel step"><span class="step-no">2</span><h3>Add a task</h3><p>Type a title and press enter. It shows up straight away.</p></article>
        <article class="panel step"><span class="step-no">3</span><h3>Keep it tidy</h3><p>Rename it, mark it completed, or delete it when it no longer matters.</p></article>
    </section>
</main>
<footer class="site-footer"><?= e(APP_NAME) ?></footer>
<?php render_foot();
