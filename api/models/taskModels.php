<?php
class TaskStatus
{
    public const COMPLETED = 'completed';
    public const IN_PROGRESS = 'inprogress';
    public const DELETED = 'deleted';

    public const ALL = [self::COMPLETED, self::IN_PROGRESS, self::DELETED];

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && in_array($value, self::ALL, true);
    }
}
