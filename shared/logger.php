<?php
class Logger
{
    public static function log(string $message): void
    {
        error_log('[todo-api] ' . $message);
    }
}
