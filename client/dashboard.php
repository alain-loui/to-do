<?php
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/layout.php';
require_login();

$filter = $_GET['status'] ?? '';
if (!in_array($filter, ['', 'inprogress', 'completed'], true)) {
    $filter = '';
}
$back = 'dashboard.php' . ($filter !== '' ? '?status=' . $filter : '');

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'create') {
        $res = api('POST', 'tasks/create.php', ['title' => trim($_POST['title'] ?? '')]);
        $res['ok'] ? flash_set('success', 'Task added.') : flash_set('error', api_error_text($res));
    } elseif ($action === 'update' && $id > 0) {
        // Only title and status are ever sent
        $res = api('PATCH', 'tasks/update.php?id=' . $id, [
            'title' => trim($_POST['title'] ?? ''),
            'status' => $_POST['status'] ?? '',
        ]);
        if ($res['ok']) {
            flash_set('success', 'Task updated.');
        } else {
            flash_set('error', api_error_text($res));
            $back .= (str_contains($back, '?') ? '&' : '?') . 'edit=' . $id;
        }
    } elseif ($action === 'delete' && $id > 0) {
        $res = api('DELETE', 'tasks/delete.php?id=' . $id);
        $res['ok'] ? flash_set('success', 'Task deleted.') : flash_set('error', api_error_text($res));
    }
    redirect($back);
}

$res = api('GET', 'tasks/list.php' . ($filter !== '' ? '?status=' . $filter : ''));
$tasks = $res['ok'] && is_array($res['data']) ? $res['data'] : [];
$loadError = $res['ok'] ? null : api_error_text($res);
$editId = (int)($_GET['edit'] ?? 0);

function filter_url(string $status): string
{
    return 'dashboard.php' . ($status !== '' ? '?status=' . $status : '');
}

render_shell_start('Tasks', 'tasks');
?>
<div class="page-head">
    <div>
        <h1>Tasks</h1>
        <p class="muted"><?= count($tasks) === 1 ? '1 task' : count($tasks) . ' tasks' ?><?= $filter === 'completed' ? ' completed' : ($filter === 'inprogress' ? ' in progress' : '') ?></p>
    </div>
    <nav class="chips" aria-label="Filter tasks">
        <a class="chip<?= $filter === '' ? ' active' : '' ?>" href="<?= e(filter_url('')) ?>">All</a>
        <a class="chip<?= $filter === 'inprogress' ? ' active' : '' ?>" href="<?= e(filter_url('inprogress')) ?>">In progress</a>
        <a class="chip<?= $filter === 'completed' ? ' active' : '' ?>" href="<?= e(filter_url('completed')) ?>">Completed</a>
    </nav>
</div>

<?php render_flash(); ?>
<?php if ($loadError): ?><div class="alert alert-error" role="alert"><?= e($loadError) ?></div><?php endif; ?>

<form method="post" action="<?= e($back) ?>" class="add-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <input type="text" name="title" maxlength="255" placeholder="What needs doing?" aria-label="New task title" required>
    <button class="btn btn-primary" type="submit">Add Task</button>
</form>

<section class="tasks" aria-label="Task list">
<?php if (!$tasks && !$loadError): ?>
    <div class="empty panel">
        <h3>Nothing here yet</h3>
        <p class="muted">Add your first task above and it will appear in this list.</p>
    </div>
<?php endif; ?>

<?php foreach ($tasks as $task):
    $done = $task['status'] === 'completed';
    $editing = $editId === (int)$task['id'];
    $created = date('M j, Y', strtotime($task['createdAt']));
?>
    <article class="task-card<?= $done ? ' done' : '' ?>">
        <span class="task-mark"><?= $done ? icon_check() : '' ?></span>

        <?php if ($editing): ?>
            <form method="post" action="<?= e($back) ?>" class="edit-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
                <input type="text" name="title" value="<?= e($task['title']) ?>" maxlength="255" aria-label="Task title" required autofocus>
                <select name="status" aria-label="Task status">
                    <option value="inprogress"<?= $task['status'] === 'inprogress' ? ' selected' : '' ?>>In progress</option>
                    <option value="completed"<?= $done ? ' selected' : '' ?>>Completed</option>
                </select>
                <div class="task-actions">
                    <button class="btn btn-peach btn-sm" type="submit">Save</button>
                    <a class="btn btn-ghost btn-sm" href="<?= e($back) ?>">Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <div class="task-body">
                <div class="task-title"><?= e($task['title']) ?></div>
                <div class="task-meta"><span class="badge <?= $done ? 'badge-done' : 'badge-progress' ?>"><?= $done ? 'Completed' : 'In progress' ?></span> Added <?= e($created) ?></div>
            </div>
            <div class="task-actions">
                <a class="btn btn-peach btn-sm" href="<?= e($back . (str_contains($back, '?') ? '&' : '?') . 'edit=' . (int)$task['id']) ?>">Update</a>
                <form method="post" action="<?= e($back) ?>" class="inline-form" onsubmit="return confirm('Delete this task?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
                    <button class="btn btn-primary btn-sm" type="submit">Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</section>
<?php render_shell_end();
