<?php
require_once __DIR__ . '/includes/api.php';

if (!is_post()) {
    redirect('index.php');
}
csrf_verify();

if (current_user()) {
    api('POST', 'auth/logout.php', [], false);
}
sign_out_locally();
flash_set('success', 'You have been logged out.');
redirect('index.php');
