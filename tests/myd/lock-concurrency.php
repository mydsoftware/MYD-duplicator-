<?php
use MYD\Duplicator\Core\Concurrency\FileLock;

if (function_exists('proc_open')) {
    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myd-lock-process-' . uniqid('', true);
    mkdir($directory, 0700, true);
    $lockPath = $directory . DIRECTORY_SEPARATOR . 'worker.lock';
    $classFile = dirname(__DIR__, 2) . '/myd/src/Core/Concurrency/FileLock.php';
    $parent = new FileLock($lockPath);
    check($parent->acquire(0.2), 'parent process acquires worker lock');

    $blockedCode = 'require $argv[1]; $lock = new \\MYD\\Duplicator\\Core\\Concurrency\\FileLock($argv[2]); exit($lock->acquire(0.1) ? 1 : 0);';
    $process = proc_open(array(PHP_BINARY, '-r', $blockedCode, $classFile, $lockPath), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    if (!is_resource($process)) {
        check(false, 'child process starts for lock contention test');
    } else {
        fclose($pipes[0]);
        stream_get_contents($pipes[1]); fclose($pipes[1]);
        stream_get_contents($pipes[2]); fclose($pipes[2]);
        $exit = proc_close($process);
        check($exit === 0, 'independent process cannot acquire held lock');
    }

    $parent->release();
    $availableCode = 'require $argv[1]; $lock = new \\MYD\\Duplicator\\Core\\Concurrency\\FileLock($argv[2]); exit($lock->acquire(0.5) ? 0 : 1);';
    $process = proc_open(array(PHP_BINARY, '-r', $availableCode, $classFile, $lockPath), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    if (!is_resource($process)) {
        check(false, 'child process starts after lock release');
    } else {
        fclose($pipes[0]);
        stream_get_contents($pipes[1]); fclose($pipes[1]);
        stream_get_contents($pipes[2]); fclose($pipes[2]);
        $exit = proc_close($process);
        check($exit === 0, 'independent process acquires released lock');
    }

    @unlink($lockPath);
    @rmdir($directory);
} else {
    check(false, 'proc_open is available for multi-process lock test');
}
