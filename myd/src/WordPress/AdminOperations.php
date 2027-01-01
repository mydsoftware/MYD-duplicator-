<?php
namespace MYD\Duplicator\WordPress;

use MYD\Duplicator\Archive\ZipArchiveInspector;
use MYD\Duplicator\Archive\ZipArchiveWriter;
use MYD\Duplicator\Backup\BackupJobRunner;
use MYD\Duplicator\Backup\BackupManifestBuilder;
use MYD\Duplicator\Backup\BackupMode;
use MYD\Duplicator\Backup\BackupPackageBuilder;
use MYD\Duplicator\Backup\BackupPlan;
use MYD\Duplicator\Backup\FileScanner;
use MYD\Duplicator\Core\JobState;
use MYD\Duplicator\Core\Persistence\PdoJobRepository;
use MYD\Duplicator\Database\PdoJsonlDatabaseImporter;
use MYD\Duplicator\Integrity\FileHasher;
use MYD\Duplicator\Restore\RestoreJobRunner;
use MYD\Duplicator\Restore\ZipArchiveExtractor;
use PDO;
use RuntimeException;
use Throwable;

final class AdminOperations
{
    private static $registered = false;
    private static $storage;

    public static function register()
    {
        if (self::$registered) { return; }
        self::$registered = true;
        self::$storage = new PrivateStorage();
        add_action('admin_post_myd_duplicator_backup', array(__CLASS__, 'handleBackup'));
        add_action('admin_post_myd_duplicator_restore', array(__CLASS__, 'handleRestore'));
        add_action('admin_post_myd_duplicator_download', array(__CLASS__, 'handleDownload'));
        add_action('myd_duplicator_process_job', array(__CLASS__, 'processJob'), 10, 1);
    }

    public static function renderAdminPage()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to view this page.', 'duplicator'));
        }

        echo '<div class="wrap"><h1>' . esc_html__('MYD Duplicator', 'duplicator') . '</h1>';
        self::renderNotice();
        $checks = array(
            'MYD namespace autoloader' => class_exists('MYD\\Duplicator\\Core\\JobStateMachine'),
            'ZIP extension' => class_exists('ZipArchive'),
            'PDO MySQL extension' => extension_loaded('pdo_mysql'),
            'upstream runtime' => defined('DUPLICATOR_VERSION') && defined('DUPLICATOR____PATH'),
        );
        echo '<h2>' . esc_html__('Runtime diagnostics', 'duplicator') . '</h2>';
        echo '<table class="widefat striped"><tbody>';
        foreach ($checks as $label => $passed) {
            echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . ($passed ? esc_html__('Available', 'duplicator') : esc_html__('Unavailable', 'duplicator')) . '</td></tr>';
        }
        echo '<tr><th scope="row">' . esc_html__('PHP version', 'duplicator') . '</th><td>' . esc_html(PHP_VERSION) . '</td></tr>';
        if (defined('DUPLICATOR_VERSION')) {
            echo '<tr><th scope="row">' . esc_html__('Embedded upstream baseline', 'duplicator') . '</th><td>' . esc_html(DUPLICATOR_VERSION) . '</td></tr>';
        }
        echo '</tbody></table>';
        try {
            $archives = self::storage()->listArchives();
            echo '<p>' . esc_html__('Backups are stored outside the WordPress installation directory. Backup and restore jobs are queued through WP-Cron; refresh this page to see their status.', 'duplicator') . '</p>';
            echo '<h2>' . esc_html__('Create full backup', 'duplicator') . '</h2>';
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="myd_duplicator_backup">';
            wp_nonce_field('myd-duplicator-backup');
            submit_button(__('Create full backup', 'duplicator'));
            echo '</form>';

            echo '<h2>' . esc_html__('Available backup archives', 'duplicator') . '</h2>';
            if (!$archives) {
                echo '<p>' . esc_html__('No backup archive is available yet.', 'duplicator') . '</p>';
            } else {
                echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Archive', 'duplicator') . '</th><th>' . esc_html__('Size', 'duplicator') . '</th><th>' . esc_html__('Download', 'duplicator') . '</th></tr></thead><tbody>';
                foreach ($archives as $archive) {
                    $url = wp_nonce_url(
                        add_query_arg(array('action' => 'myd_duplicator_download', 'archive' => $archive['name']), admin_url('admin-post.php')),
                        'myd-duplicator-download-' . $archive['name']
                    );
                    echo '<tr><td>' . esc_html($archive['name']) . '</td><td>' . esc_html(size_format((int) $archive['size'])) . '</td><td><a href="' . esc_url($url) . '">' . esc_html__('Download', 'duplicator') . '</a></td></tr>';
                }
                echo '</tbody></table>';

                echo '<h2>' . esc_html__('Stage restore', 'duplicator') . '</h2>';
                echo '<p>' . esc_html__('Restore extracts files to a new private staging directory and imports the database into a separate, pre-created empty database. It never overwrites the live site.', 'duplicator') . '</p>';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
                echo '<input type="hidden" name="action" value="myd_duplicator_restore">';
                wp_nonce_field('myd-duplicator-restore');
                echo '<p><label for="myd_archive">' . esc_html__('Backup archive', 'duplicator') . '</label><br><select required id="myd_archive" name="archive">';
                foreach ($archives as $archive) {
                    echo '<option value="' . esc_attr($archive['name']) . '">' . esc_html($archive['name']) . '</option>';
                }
                echo '</select></p>';
                echo '<p><label for="myd_target_database">' . esc_html__('Existing empty staging database name', 'duplicator') . '</label><br><input required type="text" pattern="[A-Za-z0-9_]{1,64}" maxlength="64" id="myd_target_database" name="target_database" class="regular-text"></p>';
                submit_button(__('Restore to staging', 'duplicator'), 'secondary');
                echo '</form>';
            }

            if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
                echo '<div class="notice notice-warning"><p>' . esc_html__('WP-Cron is disabled. Configure a real system cron to execute wp-cron.php or queued jobs will remain pending.', 'duplicator') . '</p></div>';
            }
            $jobRepository = new PdoJobRepository(self::connectDatabase(), self::jobTableName());
            $jobRepository->install();
            $recentJobs = $jobRepository->recent(20);
            echo '<h2>' . esc_html__('Recent jobs', 'duplicator') . '</h2>';
            if (!$recentJobs) {
                echo '<p>' . esc_html__('No jobs have been recorded yet.', 'duplicator') . '</p>';
            } else {
                echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Job ID', 'duplicator') . '</th><th>' . esc_html__('Type', 'duplicator') . '</th><th>' . esc_html__('Status', 'duplicator') . '</th><th>' . esc_html__('Progress', 'duplicator') . '</th><th>' . esc_html__('Created (UTC)', 'duplicator') . '</th><th>' . esc_html__('Error', 'duplicator') . '</th></tr></thead><tbody>';
                foreach ($recentJobs as $job) {
                    echo '<tr><td><code>' . esc_html($job['job_id']) . '</code></td><td>' . esc_html($job['job_type']) . '</td><td>' . esc_html($job['status']) . '</td><td>' . esc_html((string) $job['progress']) . '%</td><td>' . esc_html($job['created_at']) . '</td><td>' . esc_html((string) $job['error_message']) . '</td></tr>';
                }
                echo '</tbody></table>';
            }
        } catch (Throwable $e) {
            echo '<div class="notice notice-error"><p>' . esc_html($e->getMessage()) . '</p></div>';
        }
        echo '</div>';
    }

    public static function handleBackup()
    {
        self::authorize('myd-duplicator-backup');
        try {
            $directory = self::storage()->directory();
            $jobs = new PdoJobRepository(self::connectDatabase(), self::jobTableName());
            $jobs->install();
            $filename = 'myd-backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.zip';
            $jobId = $jobs->create('backup', array(
                'mode' => BackupMode::FULL,
                'archive' => $filename,
                'site_url' => home_url(),
                'created_by' => get_current_user_id(),
            ));
            try {
                self::scheduleJob($jobId);
            } catch (Throwable $scheduleError) {
                $jobs->transition($jobId, JobState::PENDING, JobState::FAILED, null, substr($scheduleError->getMessage(), 0, 4000));
                throw $scheduleError;
            }
            self::redirectNotice(sprintf(__('Backup queued: %1$s (job %2$s).', 'duplicator'), $filename, $jobId), 'success');
        } catch (Throwable $e) {
            self::redirectNotice($e->getMessage(), 'error');
        }
    }

    public static function handleRestore()
    {
        self::authorize('myd-duplicator-restore');
        try {
            $filename = isset($_POST['archive']) ? sanitize_text_field(wp_unslash($_POST['archive'])) : '';
            $targetDatabase = isset($_POST['target_database']) ? sanitize_text_field(wp_unslash($_POST['target_database'])) : '';
            if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $targetDatabase) || !defined('DB_NAME') || strcasecmp((string) DB_NAME, $targetDatabase) === 0) {
                throw new RuntimeException('A separate staging database name is required; the live database is not an allowed target.');
            }
            self::storage()->archivePath($filename);
            $target = self::connectDatabase($targetDatabase);
            (new PdoJsonlDatabaseImporter($target))->assertTargetEmpty();
            $jobs = new PdoJobRepository(self::connectDatabase(), self::jobTableName());
            $jobs->install();
            $jobId = $jobs->create('restore', array(
                'archive' => $filename,
                'target_database' => $targetDatabase,
                'created_by' => get_current_user_id(),
            ));
            try {
                self::scheduleJob($jobId);
            } catch (Throwable $scheduleError) {
                $jobs->transition($jobId, JobState::PENDING, JobState::FAILED, null, substr($scheduleError->getMessage(), 0, 4000));
                throw $scheduleError;
            }
            self::redirectNotice(sprintf(__('Staged restore queued for database %1$s (job %2$s). No live deployment will be performed.', 'duplicator'), $targetDatabase, $jobId), 'success');
        } catch (Throwable $e) {
            self::redirectNotice($e->getMessage(), 'error');
        }
    }

    /**
     * WP-Cron worker entry point. Jobs are claimed by the runner's atomic state transition.
     *
     * @param string $jobId
     * @return void
     */
    public static function processJob($jobId)
    {
        $jobs = null;
        try {
            if (!is_string($jobId) || !preg_match('/^[a-f0-9]{32}$/', $jobId)) {
                throw new RuntimeException('Invalid queued job identifier.');
            }
            $source = self::connectDatabase();
            $jobs = new PdoJobRepository($source, self::jobTableName());
            $jobs->install();
            $job = $jobs->find($jobId);
            if ($job === null || $job['status'] !== JobState::PENDING) { return; }

            $payload = $job['payload'];
            $directory = self::storage()->directory();
            if ($job['job_type'] === 'backup') {
                $filename = isset($payload['archive']) ? $payload['archive'] : '';
                if (!is_string($filename) || !preg_match('/^myd-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\\.zip$/', $filename)) {
                    throw new RuntimeException('Queued backup archive name is invalid.');
                }
                $archive = $directory . DIRECTORY_SEPARATOR . $filename;
                if (file_exists($archive) || is_link($archive)) {
                    throw new RuntimeException('Queued backup destination already exists.');
                }
                $hasher = new FileHasher();
                $builder = new BackupPackageBuilder(
                    new BackupManifestBuilder(new FileScanner(), $hasher),
                    new ZipArchiveWriter($hasher),
                    $hasher,
                    array(self::jobTableName())
                );
                $runner = new BackupJobRunner($jobs, $builder, $directory . DIRECTORY_SEPARATOR . 'locks', home_url());
                $runner->run($jobId, new BackupPlan(ABSPATH, BackupMode::FULL), $archive, $source, 1.0);
                return;
            }

            if ($job['job_type'] === 'restore') {
                $filename = isset($payload['archive']) ? $payload['archive'] : '';
                $targetDatabase = isset($payload['target_database']) ? $payload['target_database'] : '';
                if (!is_string($targetDatabase) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $targetDatabase) || !defined('DB_NAME') || strcasecmp((string) DB_NAME, $targetDatabase) === 0) {
                    throw new RuntimeException('Queued restore target database is invalid.');
                }
                $archive = self::storage()->archivePath($filename);
                $target = self::connectDatabase($targetDatabase);
                $importer = new PdoJsonlDatabaseImporter($target);
                $importer->assertTargetEmpty();
                $stage = $directory . DIRECTORY_SEPARATOR . 'restore-' . $jobId;
                if (file_exists($stage) || is_link($stage)) {
                    throw new RuntimeException('Queued restore staging path already exists.');
                }
                $inspector = new ZipArchiveInspector();
                $runner = new RestoreJobRunner($jobs, $inspector, new ZipArchiveExtractor($inspector), $directory . DIRECTORY_SEPARATOR . 'locks', home_url());
                $runner->run($jobId, $archive, $stage, $importer, 1.0, $targetDatabase);
                return;
            }

            throw new RuntimeException('Unsupported queued job type.');
        } catch (Throwable $e) {
            error_log('[MYD Duplicator] queued job ' . (is_string($jobId) ? $jobId : '[invalid]') . ' failed: ' . $e->getMessage());
            if ($jobs !== null && is_string($jobId) && preg_match('/^[a-f0-9]{32}$/', $jobId)) {
                try {
                    $job = $jobs->find($jobId);
                    if ($job !== null && $job['status'] === JobState::PENDING) {
                        if (strpos($e->getMessage(), 'currently holds the site lock') !== false) {
                            self::scheduleRetry($jobId);
                            return;
                        }
                        $jobs->transition($jobId, JobState::PENDING, JobState::FAILED, null, substr($e->getMessage(), 0, 4000));
                    }
                } catch (Throwable $ignored) {
                    // Leave persistent state inspectable when the repository itself is unavailable.
                }
            } else {
                self::scheduleRetry($jobId);
            }
        }
    }

    private static function scheduleJob($jobId)
    {
        $scheduled = wp_schedule_single_event(time() + 5, 'myd_duplicator_process_job', array($jobId), true);
        if (is_wp_error($scheduled)) {
            throw new RuntimeException($scheduled->get_error_message());
        }
        if ($scheduled === false && !wp_next_scheduled('myd_duplicator_process_job', array($jobId))) {
            throw new RuntimeException('Unable to schedule the MYD background job through WP-Cron.');
        }
    }

    private static function scheduleRetry($jobId)
    {
        if (!is_string($jobId) || !preg_match('/^[a-f0-9]{32}$/', $jobId)) { return; }
        $scheduled = wp_schedule_single_event(time() + 60, 'myd_duplicator_process_job', array($jobId), true);
        if (is_wp_error($scheduled)) {
            error_log('[MYD Duplicator] unable to reschedule job ' . $jobId . ': ' . $scheduled->get_error_message());
        }
    }

    public static function handleDownload()
    {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You are not allowed to download backups.', 'duplicator'), '', array('response' => 403)); }
        $filename = isset($_GET['archive']) ? sanitize_text_field(wp_unslash($_GET['archive'])) : '';
        check_admin_referer('myd-duplicator-download-' . $filename);
        try {
            $path = self::storage()->archivePath($filename);
            if (!is_readable($path)) { throw new RuntimeException('Backup archive is not readable.'); }
            nocache_headers();
            header('Content-Type: application/zip');
            header('Content-Length: ' . (string) filesize($path));
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            exit;
        } catch (Throwable $e) {
            wp_die(esc_html($e->getMessage()), '', array('response' => 400));
        }
    }

    private static function authorize($nonceAction)
    {
        if (!current_user_can('manage_options')) { wp_die(esc_html__('You are not allowed to perform this operation.', 'duplicator'), '', array('response' => 403)); }
        check_admin_referer($nonceAction);
    }

    private static function connectDatabase($databaseName = null)
    {
        if (!defined('DB_HOST') || !defined('DB_USER') || !defined('DB_PASSWORD') || !defined('DB_NAME')) {
            throw new RuntimeException('WordPress database configuration is incomplete.');
        }
        $databaseName = $databaseName === null ? DB_NAME : $databaseName;
        $host = DB_HOST;
        $dsn = '';
        if (strpos($host, '/') !== false) {
            $socket = $host;
            if (preg_match('/^[^:]+:(\\/.*)$/', $host, $socketMatch)) { $socket = $socketMatch[1]; }
            $dsn = 'mysql:unix_socket=' . $socket . ';dbname=' . $databaseName . ';charset=utf8mb4';
        } else {
            $port = null;
            if (preg_match('/^\\[([^]]+)\\](?::([0-9]+))?$/', $host, $match)) {
                $host = $match[1];
                $port = isset($match[2]) ? (int) $match[2] : null;
            } elseif (preg_match('/^(.+):([0-9]+)$/', $host, $match)) {
                $host = $match[1];
                $port = (int) $match[2];
            }
            $dsn = 'mysql:host=' . $host . ($port ? ';port=' . $port : '') . ';dbname=' . $databaseName . ';charset=utf8mb4';
        }
        return new PDO($dsn, DB_USER, DB_PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 10));
    }

    private static function jobTableName()
    {
        global $wpdb;
        $name = $wpdb->prefix . 'myd_jobs';
        if (!preg_match('/^[A-Za-z0-9_]{1,48}$/', $name)) { throw new RuntimeException('WordPress table prefix is too long for MYD job storage.'); }
        return $name;
    }

    private static function storage()
    {
        if (!self::$storage) { self::$storage = new PrivateStorage(); }
        return self::$storage;
    }

    private static function redirectNotice($message, $type)
    {
        $key = 'myd_duplicator_notice_' . get_current_user_id();
        set_transient($key, array('message' => (string) $message, 'type' => $type === 'success' ? 'success' : 'error'), 90);
        wp_safe_redirect(add_query_arg(array('page' => 'myd-duplicator-core'), admin_url('tools.php')));
        exit;
    }

    private static function renderNotice()
    {
        $key = 'myd_duplicator_notice_' . get_current_user_id();
        $notice = get_transient($key);
        if (!is_array($notice) || !isset($notice['message'], $notice['type'])) { return; }
        delete_transient($key);
        $class = $notice['type'] === 'success' ? 'notice-success' : 'notice-error';
        echo '<div class="notice ' . esc_attr($class) . '"><p>' . esc_html($notice['message']) . '</p></div>';
    }
}
