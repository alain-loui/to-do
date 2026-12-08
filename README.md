# to-do

PHP task manager: a JSON API (`api/`) and a PHP frontend (`client/`) that talks to it.

## Setup (XAMPP)

1. Put this folder in `htdocs`, so the project is at `htdocs/to-do`.
2. Start Apache and MySQL, then import `database/schema.sql` in phpMyAdmin (creates the `tasks` database with `users` and `tasks` tables). If your `users` table already exists, run only the `ALTER` line and the `tasks` table block at the bottom of that file.
3. Database login is in `api/config/connection.php` (default: root, empty password).
4. The token secret is in `shared/config.php`. Change it before deploying. `shared/configTemplate.php` is the template.
5. Open http://localhost/to-do/client/

If the project is not at `htdocs/to-do`, change `API_BASE` in `client/config.php`. The client-to-API request uses `file_get_contents()` with an HTTP stream context; the browser token remains in an HttpOnly cookie and is forwarded by PHP to the API.

Needs PHP 8.0 or newer with PDO MySQL and `allow_url_fopen` enabled. The client uses PHP’s built-in HTTP stream wrapper, so the cURL extension is not required.

## API

Base: `/to-do/api/endpoints`. Login sets an HttpOnly cookie named `todo_token` (JavaScript cannot read it, and it is not in the response body); protected routes read that cookie, so Postman and browsers just send it back. Errors look like
`{"error": "...", "message": "...", "status": 400, "details": {...}}`.

| Method | Path | Body | Notes |
|---|---|---|---|
| POST | `auth/signup.php` | name, email, password | |
| POST | `auth/login.php` | email, password | sets the `todo_token` cookie |
| POST | `auth/logout.php` | | clears the cookie |
| GET | `profile/view.php` | | |
| PUT | `profile/update.php` | name, email | |
| DELETE | `profile/delete.php` | | also removes the user's tasks |
| GET | `tasks/list.php` | | `?status=inprogress` or `completed` to filter, `?id=5` for one task |
| POST | `tasks/create.php` | title, status (optional) | status defaults to `inprogress` |
| PATCH | `tasks/update.php?id=5` | title and/or status | nothing else is accepted |
| DELETE | `tasks/delete.php?id=5` | | sets status to `deleted` |

Task status is one of `completed`, `inprogress`, `deleted`. Deleted tasks never appear in lists.
Every task query is limited to the logged-in user, so nobody can read or change someone else's tasks.
