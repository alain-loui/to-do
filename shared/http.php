<?php
require_once __DIR__ . '/config.php';

class ApiException extends Exception
{
    public string $error;
    public array $details;

    public function __construct(string $error, string $message, int $status, array $details = [])
    {
        parent::__construct($message, $status);
        $this->error = $error;
        $this->details = $details;
    }
}

class Http
{
    /** Sets headers, handles CORS preflight, checks the method and installs the error handler. */
    public static function init(array $allowedMethods): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && in_array($origin, ALLOWED_ORIGINS, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        }
        header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods) . ', OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        set_exception_handler(function (Throwable $e) {
            if ($e instanceof ApiException) {
                self::fail($e->error, $e->getMessage(), $e->getCode(), $e->details);
            }
            error_log($e);
            self::fail('Internal Server Error', 'Something went wrong on the server', 500);
        });

        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
        if (!in_array($method, $allowedMethods, true)) {
            self::fail('Method Not Allowed', 'Allowed: ' . implode(', ', $allowedMethods), 405);
        }
    }

    /** Character count that works with or without the mbstring extension. */
    public static function len(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen(utf8_decode($value));
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            self::fail('Invalid Data', 'Request body must be valid JSON', 400);
        }
        return $data;
    }

    public static function send(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    public static function fail(string $error, string $message, int $status, array $details = []): void
    {
        self::send([
            'error' => $error,
            'message' => $message,
            'status' => $status,
            'details' => $details,
        ], $status);
    }
}

class HttpValidation
{
    public static function name(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') return 'Name is required';
        if (Http::len($value) > 64) return 'Name must be 64 characters or fewer';
        return null;
    }

    public static function email(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') return 'Email is required';
        if (Http::len($value) > 64) return 'Email must be 64 characters or fewer';
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) return 'Please provide a valid email address';
        return null;
    }

    public static function password(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') return 'Password is required';
        if (strlen($value) < 6) return 'Password must be at least 6 characters long';
        return null;
    }

    /** Drops null entries and throws a 400 when any error is left. */
    public static function assert(array $errors): void
    {
        $errors = array_filter($errors);
        if ($errors) {
            throw new ApiException('Invalid Data', 'Please provide valid data', 400, $errors);
        }
    }
}
