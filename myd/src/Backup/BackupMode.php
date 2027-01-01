<?php
namespace MYD\Duplicator\Backup;

final class BackupMode
{
    const FULL = 'full';
    const FILES_ONLY = 'files';
    const DATABASE_ONLY = 'database';

    /** @return bool */
    public static function isValid($mode)
    {
        return in_array($mode, array(self::FULL, self::FILES_ONLY, self::DATABASE_ONLY), true);
    }
}
