<?php
$root = dirname(__DIR__, 2);
$classes = array(
    'Core/JobState.php',
    'Core/JobStateMachine.php',
    'Core/Concurrency/FileLock.php',
    'Integrity/Manifest.php',
    'Integrity/FileHasher.php',
    'Backup/BackupManifestBuilder.php',
    'Archive/ZipArchiveWriter.php',
    'Archive/ZipArchiveInspector.php',
    'Restore/ZipArchiveExtractor.php',
    'Restore/LiveRestoreDeployer.php',
    'Backup/BackupMode.php',
    'Backup/BackupPlan.php',
    'Backup/FileScanner.php',
    'Migration/WpConfigRewriter.php',
);
foreach ($classes as $class) {
    require_once $root . '/myd/src/' . $class;
}

use MYD\Duplicator\Core\JobState;
use MYD\Duplicator\Core\JobStateMachine;
use MYD\Duplicator\Core\Concurrency\FileLock;
use MYD\Duplicator\Integrity\Manifest;

$passed = 0;
$failed = 0;
function check($condition, $message)
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: " . $message . PHP_EOL;
    } else {
        $failed++;
        echo "FAIL: " . $message . PHP_EOL;
    }
}
function throwsException($callback)
{
    try {
        $callback();
    } catch (Exception $e) {
        return true;
    }
    return false;
}

require_once __DIR__ . '/backup-scan.php';
require_once __DIR__ . '/hasher.php';
require_once __DIR__ . '/archive.php';
require_once __DIR__ . '/restore.php';
require_once __DIR__ . '/lock-concurrency.php';

$machine = new JobStateMachine();
check($machine->transition(JobState::PENDING, JobState::SCANNING) === JobState::SCANNING, 'valid job transition');
check(throwsException(function () use ($machine) {
    $machine->transition(JobState::COMPLETED, JobState::SCANNING);
}), 'terminal state cannot transition');
check(throwsException(function () use ($machine) {
    $machine->transition('unknown', JobState::FAILED);
}), 'unknown state is rejected');

$configRewriter = new MYD\Duplicator\Migration\WpConfigRewriter();
$configSource = "<?php\n// define('DB_NAME', 'commented_out');\ndefine( 'DB_NAME', 'old_database' );\ndefine('DB_USER', 'wp_user');\n";
$configResult = $configRewriter->rewriteDatabaseName($configSource, 'new_database_01');
check(strpos($configResult, "define( 'DB_NAME', 'new_database_01' );") !== false && strpos($configResult, 'old_database') === false, 'wp-config rewriter changes only the literal DB_NAME definition');
$doubleQuotedConfig = '<?php define("DB_NAME", "old_db");';
$doubleQuotedResult = $configRewriter->rewriteDatabaseName($doubleQuotedConfig, 'new_db');
check(strpos($doubleQuotedResult, "'new_db'") !== false, 'wp-config rewriter supports double-quoted literal constants');
check(throwsException(function () use ($configRewriter) {
    $configRewriter->rewriteDatabaseName("<?php define('DB_NAME', getenv('DB_NAME'));", 'target_db');
}), 'wp-config rewriter rejects non-literal DB_NAME expressions');
check(throwsException(function () use ($configRewriter) {
    $configRewriter->rewriteDatabaseName("<?php define('DB_NAME', 'one'); define('DB_NAME', 'two');", 'target_db');
}), 'wp-config rewriter rejects duplicate DB_NAME definitions');
check(throwsException(function () use ($configRewriter, $configSource) {
    $configRewriter->rewriteDatabaseName($configSource, "target'; exit; //");
}), 'wp-config rewriter rejects unsafe database identifiers');

check(Manifest::normalizeRelativePath('wp-content/uploads/a.jpg') === 'wp-content/uploads/a.jpg', 'canonical relative path accepted');
foreach (array('../wp-config.php', '/etc/passwd', 'C:/boot.ini', 'a//b', 'a/./b', 'a\\b') as $badPath) {
    check(throwsException(function () use ($badPath) {
        Manifest::normalizeRelativePath($badPath);
    }), 'unsafe path rejected: ' . $badPath);
}
check(throwsException(function () {
    new Manifest(array(
        array('path' => 'a.txt', 'size' => 0, 'sha256' => str_repeat('a', 64)),
        array('path' => 'a.txt', 'size' => 0, 'sha256' => str_repeat('a', 64)),
    ));
}), 'duplicate manifest path rejected');

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myd-core-test-' . uniqid('', true);
mkdir($tmp, 0700, true);
file_put_contents($tmp . '/alpha.txt', 'MYD integrity test');
$manifest = new Manifest(array(array(
    'path' => 'alpha.txt',
    'size' => filesize($tmp . '/alpha.txt'),
    'sha256' => hash_file('sha256', $tmp . '/alpha.txt'),
)));
check($manifest->verifyFiles($tmp), 'manifest verifies file size and SHA-256');
$firstJson = $manifest->toJson();
$secondJson = (new Manifest(array_reverse($manifest->entries())))->toJson();
check($firstJson === $secondJson, 'manifest serialization is deterministic');
file_put_contents($tmp . '/alpha.txt', 'tampered');
check(!$manifest->verifyFiles($tmp), 'modified file fails manifest verification');

$lockPath = $tmp . '/job.lock';
$lock = new FileLock($lockPath);
check($lock->acquire(0.1), 'file lock acquired');
$contender = new FileLock($lockPath);
check(!$contender->acquire(0.1), 'concurrent lock contender times out');
$lock->release();
$secondLock = new FileLock($lockPath);
check($secondLock->acquire(0.1), 'released lock can be acquired again');
$secondLock->release();
if (function_exists('symlink')) {
    $target = $tmp . '/lock-target';
    file_put_contents($target, '');
    symlink($target, $tmp . '/linked.lock');
    check(throwsException(function () use ($tmp) {
        new FileLock($tmp . '/linked.lock');
    }), 'symbolic-link lock path rejected');
    unlink($tmp . '/linked.lock');
    unlink($target);
}

function testRemoveTree($path)
{
    if (is_link($path) || !is_dir($path)) { @unlink($path); return; }
    foreach (scandir($path) as $item) {
        if ($item === '.' || $item === '..') { continue; }
        testRemoveTree($path . DIRECTORY_SEPARATOR . $item);
    }
    @rmdir($path);
}

$deployPrivate = $tmp . '/deploy-private';
$deployStage = $deployPrivate . '/stage';
$deployLive = $tmp . '/http-document-root';
mkdir($deployPrivate, 0700, true);
mkdir($deployStage . '/wp-admin', 0700, true);
mkdir($deployStage . '/wp-includes', 0700, true);
mkdir($deployStage . '/wp-content/uploads', 0700, true);
mkdir($deployStage . '/__myd', 0700, true);
mkdir($deployLive . '/wp-admin', 0755, true);
mkdir($deployLive . '/wp-includes', 0755, true);
file_put_contents($deployStage . '/index.php', '<?php echo "new";');
file_put_contents($deployStage . '/wp-config.php', "<?php define('DB_NAME', 'staging_db');");
file_put_contents($deployStage . '/wp-admin/admin.php', 'new admin');
file_put_contents($deployStage . '/wp-includes/version.php', 'new version');
file_put_contents($deployStage . '/wp-content/uploads/sample.txt', 'new upload');
file_put_contents($deployStage . '/__myd/database.jsonl', 'private database dump');
file_put_contents($deployLive . '/index.php', '<?php echo "old";');
file_put_contents($deployLive . '/wp-config.php', "<?php define('DB_NAME', 'old_db');");
file_put_contents($deployLive . '/wp-admin/admin.php', 'old admin');
file_put_contents($deployLive . '/wp-includes/version.php', 'old version');
$deployer = new MYD\\Duplicator\\Restore\\LiveRestoreDeployer($deployPrivate, $deployLive);
$preflight = $deployer->preflight($deployStage, $deployLive);
check($preflight['files'] === 5 && !in_array('__myd', $preflight['excluded'], true) === false, 'live deploy preflight measures staging files and excludes internal metadata');
check(throwsException(function () use ($deployer, $deployStage, $deployLive) {
    $deployer->deploy($deployStage, $deployLive, 'yes');
}), 'live deploy requires the explicit confirmation phrase');
check(file_get_contents($deployLive . '/index.php') === '<?php echo "old";', 'failed confirmation leaves the live root unchanged');
$deployment = $deployer->deploy($deployStage, $deployLive, 'DEPLOY TO LIVE');
$rollbackRoot = $deployment['rollback_root'];
check($deployment['deployed'] === true && file_get_contents($deployLive . '/index.php') === '<?php echo "new";', 'live deploy promotes the staged WordPress tree');
check(!file_exists($deployLive . '/__myd') && !file_exists($deployLive . '/.maintenance'), 'live deploy excludes private database artifacts and clears maintenance mode');
check((fileperms($deployLive) & 0777) === 0755 && (fileperms($deployLive . '/wp-config.php') & 0777) === 0600, 'live deploy applies safe root and wp-config permissions');
check(throwsException(function () use ($deployer, $deployLive, $rollbackRoot) {
    $deployer->rollback($deployLive, $rollbackRoot, 'no');
}), 'live rollback requires the explicit confirmation phrase');
$rollback = $deployer->rollback($deployLive, $rollbackRoot, 'ROLLBACK LIVE');
check($rollback['rolled_back'] === true && file_get_contents($deployLive . '/index.php') === '<?php echo "old";', 'live rollback restores the previous WordPress tree');
check(is_dir($rollback['failed_root']) && file_get_contents($rollback['failed_root'] . '/index.php') === '<?php echo "new";', 'rollback preserves the replaced deployment for forensic inspection');
testRemoveTree($deployPrivate);
testRemoveTree($deployLive);
testRemoveTree($rollback['failed_root']);
if (function_exists('symlink')) {
    $symlinkStage = $deployPrivate . '/symlink-stage';
    mkdir($symlinkStage . '/wp-admin', 0700, true);
    mkdir($symlinkStage . '/wp-includes', 0700, true);
    file_put_contents($symlinkStage . '/index.php', 'index');
    file_put_contents($symlinkStage . '/wp-config.php', 'config');
    file_put_contents($symlinkStage . '/wp-admin/a.php', 'a');
    file_put_contents($symlinkStage . '/wp-includes/a.php', 'a');
    $outsideFile = $tmp . '/outside-deploy-file';
    file_put_contents($outsideFile, 'outside');
    symlink($outsideFile, $symlinkStage . '/wp-admin/linked.php');
    mkdir($deployLive, 0755, true);
    mkdir($deployLive . '/wp-admin', 0755, true);
    mkdir($deployLive . '/wp-includes', 0755, true);
    file_put_contents($deployLive . '/index.php', 'old');
    file_put_contents($deployLive . '/wp-config.php', 'config');
    file_put_contents($deployLive . '/wp-admin/a.php', 'a');
    file_put_contents($deployLive . '/wp-includes/a.php', 'a');
    check(throwsException(function () use ($deployer, $symlinkStage, $deployLive) {
        $deployer->preflight($symlinkStage, $deployLive);
    }), 'live deploy preflight rejects symbolic links in staging');
    testRemoveTree($symlinkStage);
    testRemoveTree($deployLive);
    @unlink($outsideFile);
}

unlink($tmp . '/alpha.txt');
unlink($lockPath);
rmdir($tmp);

echo sprintf("RESULT: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
