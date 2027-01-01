<?php
namespace MYD\Duplicator\Core;

final class JobState
{
    const PENDING = 'pending';
    const SCANNING = 'scanning';
    const ARCHIVING = 'archiving';
    const FINALIZING = 'finalizing';
    const COMPLETED = 'completed';
    const FAILED = 'failed';
    const CANCELLED = 'cancelled';

    /** @return string[] */
    public static function all()
    {
        return array(
            self::PENDING,
            self::SCANNING,
            self::ARCHIVING,
            self::FINALIZING,
            self::COMPLETED,
            self::FAILED,
            self::CANCELLED,
        );
    }

    /** @return bool */
    public static function isTerminal($state)
    {
        return in_array($state, array(self::COMPLETED, self::FAILED, self::CANCELLED), true);
    }
}
