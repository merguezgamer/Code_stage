<?php
/**
 * Plugin Name: Outlook Multi-Calendar (Optimisé)
 * Description: Grille de réservation sécurisée avec sélection au clic et JS externalisé. Modales déportées en footer.
 * Version: 5.5.0
 * Author: Votre Nom
 */

if (!defined('ABSPATH')) {
    exit;
}

// =============================================================================
// 1. INITIALISATION
// =============================================================================
class Outlook_Booking_Calendar
{
    // TABLEAU TECHNIQUE : Permet de mémoriser les calendriers affichés sur la page pour générer leurs modales en footer
    private static $rendered_instances = [];

    public static function init()
    {
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets'], 1);
        add_shortcode('outlook_calendar', [__CLASS__, 'render_calendar_shortcode']);
        
        // 🏢 ANCRAGE EN FOOTER : On demande à WordPress d'injecter nos formulaires tout en bas
        add_action('wp_footer', [__CLASS__, 'render_modals_in_footer']);

        // AJAX Actions
        add_action('wp_ajax_get_outlook_events', [__CLASS__, 'ajax_get_events']);
        add_action('wp_ajax_nopriv_get_outlook_events', [__CLASS__, 'ajax_get_events']);
        add_action('wp_ajax_add_outlook_event', [__CLASS__, 'ajax_add_event']);
        add_action('wp_ajax_nopriv_add_outlook_event', [__CLASS__, 'ajax_add_event']);
    }

    // =========================================================================
    // 2. CHARGEMENT DES ASSETS (CSS + JS)
    // =========================================================================
    public static function enqueue_assets()
    {
        if (!is_page('vehicule1') && !is_page('bus2') && !is_page('clio')) {
            return;
        }

        // --- CSS ---
        $css_relative_path = '/inc/custom/assets/css/outlook.css';
        $css_file_path = get_stylesheet_directory() . $css_relative_path;
        $css_uri = get_stylesheet_directory_uri() . $css_relative_path;
        $version = file_exists($css_file_path) ? filemtime($css_file_path) : '1.0.0';
        wp_enqueue_style('resource-outlook-css', $css_uri, [], $version);

        // --- FullCalendar ---
        wp_enqueue_script(
            'fullcalendar',
            'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js',
            ['jquery'],
            '6.1.11',
            true
        );

        // --- Script principal JS ---
        $js_relative_path = '/inc/custom/assets/js/outlook.js';
        $js_file_path = get_stylesheet_directory() . $js_relative_path;
        $js_uri = get_stylesheet_directory_uri() . $js_relative_path;
        $js_version = file_exists($js_file_path) ? filemtime($js_file_path) : '1.0.0';

        wp_enqueue_script(
            'outlook-calendar-js',
            $js_uri,
            ['jquery', 'fullcalendar'],
            $js_version,
            true
        );

        wp_localize_script('outlook-calendar-js', 'OutlookCalendarConfig', [
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);
    }

    // =========================================================================
    // 3. RENDU DU SHORTCODE (HTML DE LA GRILLE SEULEMENT)
    // =========================================================================
    public static function render_calendar_shortcode($atts)
    {
        $args = shortcode_atts(['calendar_id' => ''], $atts);
        if (empty($args['calendar_id'])) {
            return '<p style="color:red;">Erreur shortcode : calendar_id absent.</p>';
        }

        $unique_id = 'fc-' . substr(md5($args['calendar_id']), 0, 6);

        // 💾 INTERCEPT : On stocke l'ID et l'identifiant unique pour traitement ultérieur dans le footer
        self::$rendered_instances[$unique_id] = $args['calendar_id'];

        ob_start();
        ?>
        <div class="obc-grid-card">
            <h3 class="obc-title">📅 Ici vous réservez le <?php echo esc_html(get_the_title()); ?></h3>
            <div id="obc-global-error-<?php echo $unique_id; ?>" class="obc-global-error-display"></div>
            <div id="<?php echo esc_attr($unique_id); ?>"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    // =========================================================================
    // 3b. EXÉCUTION EN FOOTER : IMPRESSION DES FORMULAIRES MODALES HORS-PROSE
    // =========================================================================
    public static function render_modals_in_footer()
    {
        // Si aucun calendrier n'a été appelé par le shortcode sur cette page, on ne fait rien
        if (empty(self::$rendered_instances)) {
            return;
        }

        // On boucle sur chaque calendrier détecté (au cas où il y en aurait plusieurs sur la même page)
        foreach (self::$rendered_instances as $unique_id => $calendar_id) {
            ?>
            <!-- Le formulaire se retrouve ici, libéré des contraintes de mise en page thématique -->
            <div id="obc-modal-<?php echo $unique_id; ?>" class="obc-modal-overlay">
                <div class="obc-modal-box">
                    <div class="obc-modal-header">
                        <h4>Créer une réservation</h4>
                        <p>Modifiez vos horaires si nécessaire puis validez.</p>
                    </div>
                    <div class="obc-time-badge">
                        <span id="obc-time-render-<?php echo $unique_id; ?>"></span>
                    </div>
                    <div id="obc-error-<?php echo $unique_id; ?>" class="obc-modal-error"></div>
                    
                    <div class="obc-form-body">
                        <div class="obc-form-group">
                            <label for="res-start-date-<?php echo $unique_id; ?>">Date et heure de début :</label>
                            <div class="obc-datetime-split">
                                <input type="date" id="res-start-date-<?php echo $unique_id; ?>" required>
                                <select id="res-start-hour-<?php echo $unique_id; ?>" required></select>
                            </div>
                        </div>
                        <div class="obc-form-group">
                            <label for="res-end-date-<?php echo $unique_id; ?>">Date et heure de fin :</label>
                            <div class="obc-datetime-split">
                                <input type="date" id="res-end-date-<?php echo $unique_id; ?>" required>
                                <select id="res-end-hour-<?php echo $unique_id; ?>" required></select>
                            </div>
                        </div>
                        
                        <input type="hidden" id="res-start-<?php echo $unique_id; ?>" name="start" required>
                        <input type="hidden" id="res-end-<?php echo $unique_id; ?>" name="end" required>
                        
                        <div class="obc-form-group">
                            <label>Conducteur :</label>
                            <input type="text" id="obc-input-name-<?php echo $unique_id; ?>" placeholder="Ex: Jean Dupont" required>
                        </div>
                        <div class="obc-form-group">
                            <label>Motif de la réservation :</label>
                            <input type="text" id="obc-input-reason-<?php echo $unique_id; ?>" placeholder="Ex: Réunion d'équipe">
                        </div>
                        <div class="obc-form-group">
                            <label>Destination :</label>
                            <input type="text" id="obc-input-destination-<?php echo $unique_id; ?>" placeholder="Ex: Meaux, Provins, Paris...">
                        </div>
                    </div>
                    <div class="obc-modal-footer">
                        <button class="obc-btn obc-btn-secondary" id="obc-close-<?php echo $unique_id; ?>">Annuler</button>
                        <button class="obc-btn obc-btn-primary" id="obc-submit-<?php echo $unique_id; ?>">
                            <span class="obc-spinner" id="obc-spinner-<?php echo $unique_id; ?>"></span>
                            <span id="obc-btn-text-<?php echo $unique_id; ?>">Confirmer</span>
                        </button>
                    </div>
                </div>
            </div>

            <script>
                window.OutlookCalendarData = window.OutlookCalendarData || {};
                OutlookCalendarData['<?php echo $unique_id; ?>'] = {
                    calendarId: '<?php echo esc_js($calendar_id); ?>',
                    uniqueId: '<?php echo esc_js($unique_id); ?>',
                    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>'
                };
            </script>
            <?php
        }
    }

    // =========================================================================
    // 4. AJAX : RÉCUPÉRATION DES ÉVÉNEMENTS
    // =========================================================================
    public static function ajax_get_events()
    {
        header('Content-Type: application/json');
        $calendar_id = isset($_GET['calendar_id']) ? sanitize_email($_GET['calendar_id']) : '';
        $start_date = isset($_GET['start']) ? sanitize_text_field($_GET['start']) : '';
        $end_date = isset($_GET['end']) ? sanitize_text_field($_GET['end']) : '';

        $token = self::get_microsoft_token();
        if (!$token) {
            echo json_encode(['error' => true, 'message' => 'Erreur d\'authentification token Azure API.']);
            wp_die();
        }

        $url = "https://graph.microsoft.com/v1.0/users/{$calendar_id}/calendar/calendarView?startDateTime={$start_date}&endDateTime={$end_date}&\$top=150";
        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Prefer' => 'outlook.timezone="Europe/Paris"'
            ],
        ]);

        if (is_wp_error($response)) {
            echo json_encode(['error' => true, 'message' => $response->get_error_message()]);
            wp_die();
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code !== 200) {
            $msg = isset($body['error']['message']) ? $body['error']['message'] : 'Erreur API Microsoft.';
            echo json_encode(['error' => true, 'message' => $msg]);
            wp_die();
        }

        $formatted_events = [];
        if (isset($body['value']) && is_array($body['value'])) {
            foreach ($body['value'] as $event) {
                $raw_response = isset($event['responseStatus']['response']) ? $event['responseStatus']['response'] : 'NON_DEFINI';
                
                if ($raw_response === 'accepted') {
                    $display_title = "🔴 Occupé (Validé)";
                    $className = 'ev-valide';
                    $color = '#3b82f6';
                } else {
                    $display_title = "⏳ En attente de validation";
                    $className = 'ev-en-attente';
                    $color = '#f59e0b';
                }

                $formatted_events[] = [
                    'id'              => $event['id'],
                    'title'           => $display_title,
                    'start'           => $event['start']['dateTime'],
                    'end'             => $event['end']['dateTime'],
                    'classNames'      => [$className],
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => [
                        'fullSubject' => isset($event['subject']) ? esc_html($event['subject']) : 'Réservation sans détails'
                    ]
                ];
            }
        }

        echo json_encode($formatted_events);
        wp_die();
    }

    // =========================================================================
    // 5. AJAX : CRÉATION D'UN ÉVÉNEMENT
    // =========================================================================
    public static function ajax_add_event()
    {
        if (!defined('OUTLOOK_CLIENT_SECRET') || !defined('OUTLOOK_CLIENT_ID')) {
            wp_send_json_error(['message' => 'Erreur critique : Clés API manquantes.']);
            wp_die();
        }

        $calendar_id = isset($_POST['calendar_id']) ? sanitize_email($_POST['calendar_id']) : '';
        $user_name = isset($_POST['user_name']) ? sanitize_text_field($_POST['user_name']) : '';
        $reason = isset($_POST['reason']) ? sanitize_text_field($_POST['reason']) : '';
        $destination = isset($_POST['destination']) ? sanitize_text_field($_POST['destination']) : '';
        $start = isset($_POST['start']) ? sanitize_text_field($_POST['start']) : '';
        $end = isset($_POST['end']) ? sanitize_text_field($_POST['end']) : '';

        $token = self::get_microsoft_token();
        if (!$token) {
            wp_send_json_error(['message' => 'Impossible de générer le jeton Microsoft Graph.']);
            wp_die();
        }

        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
        $emoji = (strpos($referer, '/clio') !== false) ? "🚗" : "🚌";

        $subject = $emoji . " " . $user_name . " 🎯 " . $reason . " 📍 " . $destination;
        $event_payload = [
            'subject' => $subject,
            'body' => [
                'contentType' => 'HTML',
                'content' => "Demande de réservation pour <b>{$user_name}</b>.<br>Motif : {$reason} <br>Destination : {$destination}"
            ],
            'start' => ['dateTime' => $start, 'timeZone' => 'Europe/Paris'],
            'end' => ['dateTime' => $end, 'timeZone' => 'Europe/Paris'],
            'attendees' => [
                [
                    'emailAddress' => ['address' => $calendar_id, 'name' => 'Ressource'],
                    'type' => 'required'
                ]
            ]
        ];

        $organizer_pwd = OUTLOOK_ORGANIZER_EMAIL;
        $graph_url = "https://graph.microsoft.com/v1.0/users/{$organizer_pwd}/calendar/events";
        $graph_response = wp_remote_post($graph_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($event_payload)
        ]);

        $response_code = wp_remote_retrieve_response_code($graph_response);
        if ($response_code === 201) {
            wp_send_json_success();
        } else {
            wp_send_json_error(['message' => 'Microsoft Graph a refusé l\'insertion. Code: ' . $response_code]);
        }
        wp_die();
    }

    // =========================================================================
    // 6. OBTENTION DU TOKEN Microsoft
    // =========================================================================
    public static function get_microsoft_token()
    {
        if (!defined('OUTLOOK_TENANT_ID') || !defined('OUTLOOK_CLIENT_ID') || !defined('OUTLOOK_CLIENT_SECRET')) {
            return false;
        }

        $transient_key = 'outlook_token_' . md5(OUTLOOK_CLIENT_ID);
        $cached_token = get_transient($transient_key);
        if ($cached_token) {
            return $cached_token;
        }

        $url = "https://login.microsoftonline.com/" . OUTLOOK_TENANT_ID . "/oauth2/v2.0/token";
        $response = wp_remote_post($url, [
            'body' => [
                'client_id' => OUTLOOK_CLIENT_ID,
                'scope' => 'https://graph.microsoft.com/.default',
                'client_secret' => OUTLOOK_CLIENT_SECRET,
                'grant_type' => 'client_credentials',
            ],
        ]);

        if (is_wp_error($response)) {
            return false;
        }
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['access_token'])) {
            set_transient($transient_key, $body['access_token'], 50 * MINUTE_IN_SECONDS);
            return $body['access_token'];
        }
        return false;
    }
}

// Lancement global
Outlook_Booking_Calendar::init();