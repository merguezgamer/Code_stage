<?php
/**
 * Intranet Topbar Ultimate
 * Gère l'affichage, la fermeture et le cache de la topbar d'alerte
 * Compatible avec Edge (Tracking Prevention) et tous les navigateurs
 */

if (!defined('ABSPATH')) {
    exit;
}

class Intranet_Topbar_Ultimate
{

    public static function init()
    {
        // Enregistre les paramètres dans le back-office
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);

        add_filter('option_page_capability_intranet_topbar_group', [__CLASS__, 'allow_options_save']);

        // Met à jour la version du cache si les paramètres changent
        add_action('update_option_intranet_topbar_enabled', [__CLASS__, 'refresh_version']);
        add_action('update_option_intranet_topbar_message', [__CLASS__, 'refresh_version']);
        add_action('update_option_intranet_topbar_type', [__CLASS__, 'refresh_version']);
        add_action('update_option_intranet_topbar_dismissible', [__CLASS__, 'refresh_version']);

        // Charge les assets (CSS/JS)
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Injecte la topbar dans le DOM (via wp_body_open)
        add_action('wp_body_open', [__CLASS__, 'render_topbar']);
    }


    public static function allow_options_save($capability)
    {
        // On baisse la barrière à 'read' uniquement pour ce groupe de réglages
        return 'read';
    }
    
    /**
     * Met à jour la version du cache pour forcer le rafraîchissement
     */
    public static function refresh_version()
    {
        update_option('intranet_topbar_version', time());
    }

    /**
     * CRÉATION DU MENU BACK-OFFICE BARRE D'ALERTE POUR L'UTILISATEUR 'info'
     */
    public static function add_admin_menu()
    {
        $current_user = wp_get_current_user();

        if (in_array('info', (array) $current_user->roles) || $current_user->user_login === 'info' || in_array('administrator', (array) $current_user->roles)) {
            
            add_menu_page(
                'Barre d\'alerte Intranet',
                'Barre d\'alerte',
                'read', // Permet au rôle 'info' d'y accéder
                'intranet-topbar-settings',
                [__CLASS__, 'render_settings_page'], // Utilise la page de réglages de cette classe
                'dashicons-megaphone',
                11
            );
        }
    }

    /**
     * Enregistre les paramètres
     */
    public static function register_settings()
    {
        register_setting('intranet_topbar_group', 'intranet_topbar_enabled');
        register_setting('intranet_topbar_group', 'intranet_topbar_message');
        register_setting('intranet_topbar_group', 'intranet_topbar_type');
        register_setting('intranet_topbar_group', 'intranet_topbar_dismissible');
        register_setting('intranet_topbar_group', 'intranet_topbar_version');
    }

    /**
     * Charge les assets (CSS/JS)
     */
    public static function enqueue_assets()
    {
        if (!get_option('intranet_topbar_enabled')) return;

        $base = get_stylesheet_directory_uri() . '/inc/custom/assets/';
        $version = get_option('intranet_topbar_version', time());

        // Cache busting avec filemtime pour forcer Edge à recharger
        $js_url = $base . 'js/topbar.js?ver=' . filemtime(get_stylesheet_directory() . '/inc/custom/assets/js/topbar.js');
        $css_url = $base . 'css/topbar.css?ver=' . filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/topbar.css');

        wp_enqueue_style('topbar-css', $css_url, [], $version);
        wp_enqueue_script('topbar-js', $js_url, [], $version, true);

        // Désactive le cache pour Edge via meta tags
        add_action('wp_head', function() {
            echo '<meta http-equiv="Permissions-Policy" content="storage=(self)">';
        });
    }

    /**
     * Affiche la topbar dans le DOM
     */
    public static function render_topbar()
    {
        if (!get_option('intranet_topbar_enabled')) return;

        $message = get_option('intranet_topbar_message', '');
        if (empty(trim($message))) return;

        $type = get_option('intranet_topbar_type', 'info');
        $version = (string) get_option('intranet_topbar_version', time());

        $icons = [
            'info' => 'ℹ️',
            'warning' => '⚠️',
            'danger' => '🚨',
            'success' => '✅'
        ];
        $icon = $icons[$type] ?? 'ℹ️';

        // Affiche la topbar avec un ID et un data-version pour le JS
        echo '<div id="intranet-topbar" class="intranet-topbar intranet-topbar-' . esc_attr($type) . '" data-version="' . esc_attr($version) . '">';
        echo '<span class="intranet-topbar-icon">' . esc_html($icon) . '</span>';
        echo '<div class="intranet-topbar-message">' . wp_kses_post($message) . '</div>';

        if (get_option('intranet_topbar_dismissible')) {
            echo '<button class="intranet-topbar-close" aria-label="Fermer">&times;</button>';
        }
        echo '</div>';
    }

    /**
     * Affiche la page des paramètres dans le back-office
     */
    public static function render_settings_page()
    {
        ?>
        <div class="wrap">
            <h1>Barre d'alerte Intranet</h1>
            <form method="post" action="options.php">
                <?php settings_fields('intranet_topbar_group'); ?>
                <table class="form-table">
                    <tr>
                        <th>Activer</th>
                        <td>
                            <input type="checkbox" name="intranet_topbar_enabled" value="1" <?php checked('1', get_option('intranet_topbar_enabled')); ?>>
                        </td>
                    </tr>
                    <tr>
                        <th>Message</th>
                        <td>
                            <?php
                            wp_editor(
                                get_option('intranet_topbar_message', ''),
                                'intranet_topbar_message',
                                [
                                    'textarea_name' => 'intranet_topbar_message',
                                    'textarea_rows' => 4,
                                    'media_buttons' => false,
                                    'teeny' => true
                                ]
                            );
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Type</th>
                        <td>
                            <?php $type = get_option('intranet_topbar_type', 'info'); ?>
                            <select name="intranet_topbar_type">
                                <option value="info" <?php selected($type, 'info'); ?>>Info</option>
                                <option value="warning" <?php selected($type, 'warning'); ?>>Warning</option>
                                <option value="danger" <?php selected($type, 'danger'); ?>>Danger</option>
                                <option value="success" <?php selected($type, 'success'); ?>>Success</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th>Fermeture</th>
                        <td>
                            <input type="checkbox" name="intranet_topbar_dismissible" value="1" <?php checked('1', get_option('intranet_topbar_dismissible')); ?>>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

// Initialise la classe
Intranet_Topbar_Ultimate::init();