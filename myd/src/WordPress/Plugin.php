<?php
namespace MYD\Duplicator\WordPress;

final class Plugin
{
    private static $registered = false;

    public static function register()
    {
        if (self::$registered) { return; }
        self::$registered = true;
        add_action('admin_menu', array(__CLASS__, 'registerAdminPage'));
        AdminOperations::register();
    }

    public static function registerAdminPage()
    {
        add_management_page(
            __('MYD Duplicator', 'duplicator'),
            __('MYD Duplicator', 'duplicator'),
            'manage_options',
            'myd-duplicator-core',
            array('MYD\\Duplicator\\WordPress\\AdminOperations', 'renderAdminPage')
        );
    }

    public static function renderAdminPage()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to view this page.', 'duplicator'));
        }

        $checks = array(
            'MYD namespace autoloader' => class_exists('MYD\\Duplicator\\Core\\JobStateMachine'),
            'ZIP extension' => class_exists('ZipArchive'),
            'PDO MySQL extension' => extension_loaded('pdo_mysql'),
            'upstream runtime' => defined('DUPLICATOR_VERSION') && defined('DUPLICATOR____PATH'),
        );

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('MYD Duplicator Core', 'duplicator') . '</h1>';
        echo '<p>' . esc_html__('Runtime diagnostics and protected backup/restore operations.', 'duplicator') . '</p>';
        echo '<table class="widefat striped"><tbody>';
        foreach ($checks as $label => $passed) {
            echo '<tr><th scope="row">' . esc_html($label) . '</th><td>';
            echo $passed
                ? '<span style="color:green">' . esc_html__('Available', 'duplicator') . '</span>'
                : '<span style="color:#b32d2e">' . esc_html__('Unavailable', 'duplicator') . '</span>';
            echo '</td></tr>';
        }
        echo '<tr><th scope="row">' . esc_html__('PHP version', 'duplicator') . '</th><td>' . esc_html(PHP_VERSION) . '</td></tr>';
        if (defined('DUPLICATOR_VERSION')) {
            echo '<tr><th scope="row">' . esc_html__('Embedded upstream baseline', 'duplicator') . '</th><td>' . esc_html(DUPLICATOR_VERSION) . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }
}
