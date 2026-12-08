<?php
// Address of the API endpoints folder. Change it if your project lives somewhere else.
// XAMPP default: the project sits in htdocs/to-do
define('API_BASE', rtrim(getenv('TODO_API_BASE') ?: 'http://localhost/to-do/api/endpoints', '/'));
define('APP_NAME', 'Taskwell');
// Must match AUTH_COOKIE in shared/config.php
define('AUTH_COOKIE', 'todo_token');
