<?php
$GLOBALS['myd_e2e_passed'] = 0;
function e2eCheck($condition, $message)
{
    if (!$condition) { throw new RuntimeException('FAIL: ' . $message); }
    $GLOBALS['myd_e2e_passed']++;
    echo 'PASS: ' . $message . PHP_EOL;
}
function e2eRemoveTree($path)
{
    if (is_link($path) || !is_dir($path)) { @unlink($path); return; }
    $items = scandir($path);
    if (!is_array($items)) { return; }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') { continue; }
        e2eRemoveTree($path . DIRECTORY_SEPARATOR . $item);
    }
    @rmdir($path);
}

$host = DB_HOST;
$port = 3306;
if (preg_match('/^(.+):([0-9]+)$/', $host, $hostParts)) {
    $host = $hostParts[1];
    $port = (int) $hostParts[2];
}
$adminPassword = getenv('MYD_TEST_DB_ADMIN_PASSWORD');
if (!is_string($adminPassword) || $adminPassword === '') { throw new RuntimeException('Test DB admin password is missing.'); }

$admin = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', 'root', $adminPassword, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
$source = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
$stageDatabase = 'myd_stage_' . bin2hex(random_bytes(4));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myd-wp-e2e-' . bin2hex(random_bytes(6));
$archive = $temp . DIRECTORY_SEPARATOR . 'wordpress-full.zip';
$stageFiles = $temp . DIRECTORY_SEPARATOR . 'restored-site';
$lockDir = $temp . DIRECTORY_SEPARATOR . 'locks';
$privateStoragePath = $temp . DIRECTORY_SEPARATOR . 'private-storage';
mkdir($temp, 0700, true);
define('MYD_DUPLICATOR_PRIVATE_DIR', $privateStoragePath);

try {
    $admin->exec('CREATE DATABASE `' . $stageDatabase . '` CHARACTER SET utf8mb4');
    $stage = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $stageDatabase . ';charset=utf8mb4', 'root', $adminPassword, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));

    e2eCheck(is_file(ABSPATH . 'wp-config.php') && is_file(ABSPATH . 'wp-includes/version.php'), 'source WordPress files are present before backup');

    wp_set_current_user(1);
    $dieHandler = static function () {
        return static function ($message, $title = '', $args = array()) {
            throw new RuntimeException('WP_DIE: ' . wp_strip_all_tags((string) $message));
        };
    };
    add_filter('wp_die_handler', $dieHandler, 999);
    $savedRequest = $_REQUEST;
    $savedPost = $_POST;
    $savedGet = $_GET;
    try {
        wp_set_current_user(0);
        foreach (array(
            'backup' => 'handleBackup',
            'restore' => 'handleRestore',
            'download' => 'handleDownload',
        ) as $operation => $method) {
            $denied = false;
            try {
                MYD\Duplicator\WordPress\AdminOperations::$method();
            } catch (RuntimeException $e) {
                $denied = strpos($e->getMessage(), 'not allowed') !== false;
            }
            e2eCheck($denied, 'unauthenticated admin-post ' . $operation . ' is rejected');
        }

        wp_set_current_user(1);
        $_REQUEST = array();
        $_POST = array();
        $_GET = array();
        foreach (array(
            'backup' => 'handleBackup',
            'restore' => 'handleRestore',
            'download' => 'handleDownload',
        ) as $operation => $method) {
            $nonceRejected = false;
            try {
                MYD\Duplicator\WordPress\AdminOperations::$method();
            } catch (RuntimeException $e) {
                $nonceRejected = strpos($e->getMessage(), 'WP_DIE:') === 0;
            }
            e2eCheck($nonceRejected, 'admin-post ' . $operation . ' rejects a missing nonce');
        }
    } finally {
        $_REQUEST = $savedRequest;
        $_POST = $savedPost;
        $_GET = $savedGet;
        wp_set_current_user(1);
        remove_filter('wp_die_handler', $dieHandler, 999);
    }
    e2eCheck(has_action('admin_post_nopriv_myd_duplicator_backup') === false, 'backup operation has no public unauthenticated endpoint');
    e2eCheck(has_action('admin_post_nopriv_myd_duplicator_restore') === false, 'restore operation has no public unauthenticated endpoint');
    e2eCheck(has_action('admin_post_nopriv_myd_duplicator_download') === false, 'download operation has no public unauthenticated endpoint');
    e2eCheck(has_action('admin_post_myd_duplicator_backup') !== false, 'protected backup admin-post handler is registered');
    e2eCheck(has_action('admin_post_myd_duplicator_restore') !== false, 'protected staged-restore admin-post handler is registered');
    e2eCheck(has_action('admin_post_myd_duplicator_download') !== false, 'protected archive-download admin-post handler is registered');
    e2eCheck(has_action('myd_duplicator_process_job') !== false, 'WP-Cron job worker callback is registered');
    $privateStorage = new MYD\Duplicator\WordPress\PrivateStorage();
    $privateDirectory = $privateStorage->directory();
    e2eCheck(realpath($privateDirectory) !== false && strpos(realpath($privateDirectory) . DIRECTORY_SEPARATOR, realpath(ABSPATH) . DIRECTORY_SEPARATOR) !== 0, 'backup storage is enforced outside the WordPress document root');
    e2eCheck((fileperms($privateDirectory) & 0777) === 0700, 'private backup storage permissions are restricted to owner only');
    $uiFixture = $privateDirectory . DIRECTORY_SEPARATOR . 'myd-backup-20270101-000000-abcdef123456.zip';
    file_put_contents($uiFixture, 'ui-fixture');
    ob_start();
    MYD\Duplicator\WordPress\AdminOperations::renderAdminPage();
    $adminHtml = ob_get_clean();
    e2eCheck(strpos($adminHtml, 'myd_duplicator_backup') !== false && strpos($adminHtml, 'myd_duplicator_restore') !== false, 'admin UI exposes nonce-protected backup and staged-restore forms');
    e2eCheck(strpos($adminHtml, 'myd_duplicator_download') !== false, 'admin UI lists protected archive download action');
    e2eCheck(strpos($adminHtml, 'PHP version') !== false, 'admin UI retains runtime diagnostics');
    e2eCheck(strpos($adminHtml, 'Recent jobs') !== false, 'admin UI exposes persistent job status listing');
    unlink($uiFixture);

    $fixtureValue = serialize(array('url' => home_url(), 'nested' => array('url' => home_url() . '/nested')));
    $GLOBALS['wpdb']->replace($GLOBALS['wpdb']->options, array('option_name' => 'myd_e2e_serialized_fixture', 'option_value' => $fixtureValue, 'autoload' => 'no'), array('%s', '%s', '%s'));

    $jobs = new MYD\Duplicator\Core\Persistence\PdoJobRepository($source, $GLOBALS['wpdb']->prefix . 'myd_jobs');
    $jobs->install();
    $scheduledProbeId = $jobs->create('backup', array('archive' => 'scheduler-probe'));
    $scheduleMethod = new ReflectionMethod('MYD\Duplicator\WordPress\AdminOperations', 'scheduleJob');
    $scheduleMethod->setAccessible(true);
    $scheduleMethod->invoke(null, $scheduledProbeId);
    $scheduleExists = wp_next_scheduled('myd_duplicator_process_job', array($scheduledProbeId)) !== false;
    wp_clear_scheduled_hook('myd_duplicator_process_job', array($scheduledProbeId));
    $jobs->transition($scheduledProbeId, MYD\Duplicator\Core\JobState::PENDING, MYD\Duplicator\Core\JobState::FAILED, null, 'scheduler test cleanup');
    e2eCheck($scheduleExists, 'WP-Cron scheduler queues a job event with its persistent job ID');
    $hasher = new MYD\Duplicator\Integrity\FileHasher();
    $manifestBuilder = new MYD\Duplicator\Backup\BackupManifestBuilder(new MYD\Duplicator\Backup\FileScanner(), $hasher);
    $archiveWriter = new MYD\Duplicator\Archive\ZipArchiveWriter($hasher);
    $packageBuilder = new MYD\Duplicator\Backup\BackupPackageBuilder($manifestBuilder, $archiveWriter, $hasher, array($GLOBALS['wpdb']->prefix . 'myd_jobs'));
    $backupRunner = new MYD\Duplicator\Backup\BackupJobRunner($jobs, $packageBuilder, $lockDir, home_url());
    $backupJobId = $jobs->create('backup', array('mode' => 'full', 'site_url' => home_url()));
    $backupRunner->run($backupJobId, new MYD\Duplicator\Backup\BackupPlan(ABSPATH, MYD\Duplicator\Backup\BackupMode::FULL), $archive, $source, 1.0);
    $backupJob = $jobs->find($backupJobId);
    e2eCheck($backupJob['status'] === MYD\Duplicator\Core\JobState::COMPLETED && is_file($archive), 'WordPress full backup completes through MYD job runner');

    $inspector = new MYD\Duplicator\Archive\ZipArchiveInspector();
    $extractor = new MYD\Duplicator\Restore\ZipArchiveExtractor($inspector);
    $restoreRunner = new MYD\Duplicator\Restore\RestoreJobRunner($jobs, $inspector, $extractor, $lockDir, home_url());
    $restoreJobId = $jobs->create('restore', array('mode' => 'full', 'site_url' => home_url()));
    $restoreResult = $restoreRunner->run($restoreJobId, $archive, $stageFiles, new MYD\Duplicator\Database\PdoJsonlDatabaseImporter($stage), 1.0, $stageDatabase);
    $restoreJob = $jobs->find($restoreJobId);
    e2eCheck($restoreJob['status'] === MYD\Duplicator\Core\JobState::COMPLETED && $restoreResult['database_restored'] === true, 'WordPress full backup restores into isolated staging filesystem and database');
    e2eCheck(is_file($stageFiles . '/wp-config.php'), 'restored wp-config.php exists in staging');
    $stagedConfig = file_get_contents($stageFiles . '/wp-config.php');
    e2eCheck(strpos($stagedConfig, $stageDatabase) !== false && $restoreResult['config_rewritten'] === true, 'staged wp-config.php points to the isolated staging database');
    e2eCheck(is_file($stageFiles . '/wp-includes/version.php'), 'restored WordPress core version file exists in staging');
    $restoredSiteUrl = $stage->query("SELECT option_value FROM `" . $GLOBALS['wpdb']->prefix . "options` WHERE option_name = 'siteurl'")->fetchColumn();
    e2eCheck($restoredSiteUrl === home_url(), 'restored WordPress database retains the site URL');
    $migrationReader = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $stageDatabase . ';charset=utf8mb4', 'root', $adminPassword, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $migrationWriter = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $stageDatabase . ';charset=utf8mb4', 'root', $adminPassword, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $migrator = new MYD\Duplicator\Migration\PdoWordPressUrlMigrator($migrationReader, $migrationWriter, new MYD\Duplicator\Migration\SerializedValueRewriter());
    $dryMigration = $migrator->migrate(home_url(), 'https://restored.example.test', true, 50);
    e2eCheck($dryMigration['rows_changed'] >= 3, 'WordPress URL migration dry-run finds plain and serialized WordPress option values');
    $appliedMigration = $migrator->migrate(home_url(), 'https://restored.example.test', false, 50);
    $newSiteUrl = $stage->query("SELECT option_value FROM `" . $GLOBALS['wpdb']->prefix . "options` WHERE option_name = 'siteurl'")->fetchColumn();
    $serializedFixture = $stage->query("SELECT option_value FROM `" . $GLOBALS['wpdb']->prefix . "options` WHERE option_name = 'myd_e2e_serialized_fixture'")->fetchColumn();
    $decodedFixture = unserialize($serializedFixture, array('allowed_classes' => false));
    e2eCheck($appliedMigration['conflicts'] === 0 && $newSiteUrl === 'https://restored.example.test', 'WordPress site URL migrates without optimistic-lock conflicts');
    e2eCheck($decodedFixture['url'] === 'https://restored.example.test' && $decodedFixture['nested']['url'] === 'https://restored.example.test/nested', 'serialized WordPress option remains valid after URL length rewrite');
    $migrationReader = null;
    $migrationWriter = null;
    $tableCount = (int) $stage->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")->fetchColumn();
    e2eCheck($tableCount >= 10, 'restored WordPress database contains the expected core tables');
    $jobTableCount = (int) $stage->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . $GLOBALS['wpdb']->prefix . "myd_jobs'")->fetchColumn();
    e2eCheck($jobTableCount === 0, 'backup excludes volatile MYD job-control table from restored site database');

    $workerBackupName = 'myd-backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.zip';
    $workerBackupJobId = $jobs->create('backup', array('mode' => 'full', 'archive' => $workerBackupName, 'site_url' => home_url()));
    MYD\Duplicator\WordPress\AdminOperations::processJob($workerBackupJobId);
    $workerBackupJob = $jobs->find($workerBackupJobId);
    $workerBackupPath = $privateDirectory . DIRECTORY_SEPARATOR . $workerBackupName;
    e2eCheck($workerBackupJob['status'] === MYD\Duplicator\Core\JobState::COMPLETED && is_file($workerBackupPath), 'WP-Cron worker processes a queued full backup job');

    $workerStageDatabase = 'myd_worker_' . bin2hex(random_bytes(4));
    $admin->exec('CREATE DATABASE `' . $workerStageDatabase . '` CHARACTER SET utf8mb4');
    $grantUser = str_replace("'", "''", DB_USER);
    $admin->exec("GRANT ALL PRIVILEGES ON `" . $workerStageDatabase . "`.* TO '" . $grantUser . "'@'%'");
    $workerRestoreJobId = $jobs->create('restore', array('archive' => $workerBackupName, 'target_database' => $workerStageDatabase));
    MYD\Duplicator\WordPress\AdminOperations::processJob($workerRestoreJobId);
    $workerRestoreJob = $jobs->find($workerRestoreJobId);
    $workerRestorePath = $privateDirectory . DIRECTORY_SEPARATOR . 'restore-' . $workerRestoreJobId;
    $workerStagePdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $workerStageDatabase . ';charset=utf8mb4', 'root', $adminPassword, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $workerRestoredUrl = $workerStagePdo->query("SELECT option_value FROM `" . $GLOBALS['wpdb']->prefix . "options` WHERE option_name = 'siteurl'")->fetchColumn();
    e2eCheck($workerRestoreJob['status'] === MYD\Duplicator\Core\JobState::COMPLETED && is_file($workerRestorePath . '/wp-config.php'), 'WP-Cron worker completes staged restore into private filesystem');
    $workerConfig = file_get_contents($workerRestorePath . '/wp-config.php');
    e2eCheck(strpos($workerConfig, $workerStageDatabase) !== false, 'WP-Cron worker rewrites staged wp-config.php to the worker target database');
    e2eCheck($workerRestoredUrl === home_url(), 'WP-Cron worker imports the queued restore into its separate staging database');
    $workerStagePdo = null;
    $admin->exec('DROP DATABASE IF EXISTS `' . $workerStageDatabase . '`');
    e2eRemoveTree($workerRestorePath);
    @unlink($workerBackupPath);

    echo 'WORDPRESS E2E RESULT: ' . $GLOBALS['myd_e2e_passed'] . ' passed, 0 failed' . PHP_EOL;
} finally {
    $stage = null;
    $backupRunner = null;
    $restoreRunner = null;
    $jobs = null;
    $source = null;
    if (isset($admin) && $stageDatabase !== '') { $admin->exec('DROP DATABASE IF EXISTS `' . $stageDatabase . '`'); }
    e2eRemoveTree($temp);
}
