<?php
/**
 * Horoscope du personnel & Intégration Bouton Outlook v2
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit;
}

// 1. CHARGEMENT DES ASSETS (CSS + JS) AVEC ANTI-CACHE DYNAMIQUE
add_action('wp_enqueue_scripts', 'intranet_horoscope_enqueue_assets');
function intranet_horoscope_enqueue_assets()
{
    $css_url = get_stylesheet_directory_uri() . '/inc/custom/assets/css/horoscope.css';
    $js_url = get_stylesheet_directory_uri() . '/inc/custom/assets/js/horoscope.js';
    $version = time();

    wp_enqueue_style('intranet-horoscope-style', $css_url, [], $version);
    wp_enqueue_script('intranet-horoscope-script', $js_url, [], $version, true);
    wp_localize_script('intranet-horoscope-script', 'wpHoroArgs', [
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);
}

/**
 * 2. FONCTION HELPER : Récupère uniquement le texte du prochain RDV Outlook
 */
function intranet_get_outlook_button_label() {
    if ( ! is_user_logged_in() ) {
        return "Mon Calendrier";
    }

    $current_user = wp_get_current_user();
    $user_email   = $current_user->user_email;

    // Texte par défaut si aucun RDV ou erreur API
    $label = "Outlook (Pas de rdv pour aujourd'hui)";

    // Appel à l'API Microsoft Graph définie plus bas
    $next_rdv = intranet_get_next_outlook_event( $user_email );

    if ( ! empty( $next_rdv ) && isset( $next_rdv['time'] ) && isset( $next_rdv['title'] ) ) {
        $label = $next_rdv['time'] . ' - ' . $next_rdv['title'];
    }

    return $label;
}

// 3. ENREGISTREMENT DU SHORTCODE PRINCIPAL [horoscope_overlay]
add_shortcode('horoscope_overlay', 'intranet_horoscope_overlay_shortcode');
function intranet_horoscope_overlay_shortcode()
{
    $signs = [
        'aries' => ['Bélier', '♈'], 'taurus' => ['Taureau', '♉'], 'gemini' => ['Gémeaux', '♊'],
        'cancer' => ['Cancer', '♋'], 'leo' => ['Lion', '♌'], 'virgo' => ['Vierge', '♍'],
        'libra' => ['Balance', '♎'], 'scorpio' => ['Scorpion', '♏'], 'sagittarius' => ['Sagittaire', '♐'],
        'capricorn' => ['Capricorne', '♑'], 'aquarius' => ['Verseau', '♒'], 'pisces' => ['Poissons', '♓'],
    ];

    // Appel de la fonction pour récupérer le texte dynamique Outlook
    $texte_outlook = intranet_get_outlook_button_label();

    ob_start();
    ?>
    <div class="horoscope-container">
        <div style="display:inline">
            <button id="open-horoscope" class="horoscope-open-btn">
                🔮 Voir Votre Horoscope du jour
            </button>
            
            <a href="https://outlook.office.com/calendar/" target="_blank" class="btn-outlook" title="Accéder à mon calendrier Outlook">
                <?php echo esc_html( $texte_outlook ); ?>
            </a>
        </div>

        <div class="zodiac-wrapper" id="zodiac-wrapper">
            <div class="zodiac-grid" id="zodiac-grid">
                <?php foreach ($signs as $key => $sign): ?>
                    <button class="zodiac-btn" data-sign="<?php echo esc_attr($key); ?>">
                        <span class="zodiac-ico"><?php echo esc_html($sign[1]); ?></span>
                        <span class="zodiac-txt"><?php echo esc_html($sign[0]); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// 4. INJECTION DE LA MODALE DANS LE FOOTER
add_action('wp_footer', 'intranet_horoscope_footer_modal', 99);
function intranet_horoscope_footer_modal()
{
    ?>
    <div id="horoscope-modal-overlay" class="horoscope-modal-overlay">
        <div class="horoscope-modal-card">
            <button id="close-horo-modal" class="horoscope-modal-close" aria-label="Fermer">✕</button>
            <div id="horoscope-modal-text" class="horoscope-modal-body"></div>
        </div>
    </div>
    <?php
}

// 5. GESTIONNAIRE AJAX ET SCRAPING (20MINUTES)
add_action('wp_ajax_horoscope_overlay_ajax', 'intranet_horoscope_overlay_ajax');
add_action('wp_ajax_nopriv_horoscope_overlay_ajax', 'intranet_horoscope_overlay_ajax');

function intranet_horoscope_overlay_ajax()
{
    if (!isset($_POST['sign'])) {
        wp_send_json_error(['message' => 'Signe astrologique manquant.']);
    }

    $sign = sanitize_text_field($_POST['sign']);
    $cache_key = 'horo_' . $sign . '_' . date('Y-m-d');
    $cached = get_transient($cache_key);

    $default_fallback = 'Les énergies cosmiques vous guident aujourd’hui.';
    if ($cached && $cached !== $default_fallback && !in_array($cached, intranet_get_random_horoscope_phrases())) {
        wp_send_json_success(['text' => $cached]);
    }

    $text = intranet_get_20minutes_horoscope($sign);

    if (!$text) {
        $phrases = intranet_get_random_horoscope_phrases();
        $random_key = array_rand($phrases);
        $text = $phrases[$random_key];
    }

    set_transient($cache_key, $text, DAY_IN_SECONDS);
    wp_send_json_success(['text' => $text]);
}

function intranet_get_20minutes_horoscope($sign)
{
    $sign_mapping = [
        'aries' => 'belier', 'taurus' => 'taureau', 'gemini' => 'gemeaux',
        'cancer' => 'cancer', 'leo' => 'lion', 'virgo' => 'vierge',
        'libra' => 'balance', 'scorpio' => 'scorpion', 'sagittarius' => 'sagittaire',
        'capricorn' => 'capricorne', 'aquarius' => 'verseau', 'pisces' => 'poissons'
    ];

    if (!isset($sign_mapping[$sign])) {
        return false;
    }

    $french_sign = $sign_mapping[$sign];
    $url = "https://www.20minutes.fr/horoscope/horoscope-" . $french_sign;

    $response = wp_remote_get($url, [
        'timeout' => 10,
        'sslverify' => false,
        'headers' => [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ]
    ]);

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $html = wp_remote_retrieve_body($response);
    if (empty($html)) {
        return false;
    }

    $dom = new DOMDocument();
    @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
    $xpath = new DOMXPath($dom);

    $text_parts = [];
    $nodes = $xpath->query('//div[contains(@class, "horoscope-item-text")]//p | //div[contains(@class, "article-content")]//p');

    if ($nodes->length === 0) {
        $nodes = $xpath->query('//main//p');
    }

    foreach ($nodes as $node) {
        $p_text = trim($node->nodeValue);
        if (strlen($p_text) > 30 && !str_contains(strtolower($p_text), 'partager') && !str_contains(strtolower($p_text), 'suivre')) {
            $text_parts[] = $p_text;
        }
    }

    if (!empty($text_parts)) {
        return implode("\n\n", $text_parts);
    }

    return false;
}

function intranet_get_random_horoscope_phrases()
{
    return [
        "Les énergies cosmiques vous inspirent aujourd'hui. C'est le moment idéal pour prendre des initiatives.",
        "Votre charisme est au maximum. C'est votre jour pour briller et prendre la place que vous méritez.",
        "Une belle énergie vous pousse à l'action. Profitez de cet élan pour finaliser vos projets en cours.",
        "La persévérance porte ses fruits. Vos efforts récents vont enfin commencer à se concrétiser visiblement.",
        "L'harmonie règne dans votre univers. C'est un excellent jour pour résoudre d'anciens conflits ou malentendus."
    ];
}

/**
 * 6. RÉCUPÉRATION DU PROCHAIN RDV OUTLOOK DE LA JOURNÉE
 */
function intranet_get_next_outlook_event( $user_email ) {
    // APPEL DE TON TOKEN EXISTANT DEPUIS SA CLASSE
    $token = Outlook_Booking_Calendar::get_microsoft_token(); 
    
    if ( ! $token ) {
        return false;
    }

    // 1. Heure actuelle au format ISO 8601 UTC (ex: 2026-06-24T16:19:35Z)
    $now = current_time( 'Y-m-d\TH:i:s\Z', 0 ); 

    // 2. Fin de la journée actuelle à 23:59:59 UTC
    $end_of_day = current_time( 'Y-m-d\T23:59:59\Z', 0 );

    $url = "https://graph.microsoft.com/v1.0/users/" . urlencode( $user_email ) . "/calendar/events";
    
    // 3. Modification du filtre : supérieur ou égal à "maintenant" ET inférieur ou égal à "ce soir 23:59"
    $url = add_query_arg( [
        '$filter'  => "start/dateTime ge '{$now}' and start/dateTime le '{$end_of_day}'",
        '$orderby' => "start/dateTime asc",
        '$top'     => '1',
        '$select'  => 'subject,start'
    ], $url );

    $response = wp_remote_get( $url, [
        'headers' => [
            'Authorization' => 'Bearer ' . $token,
            'Prefer'        => 'outlook.timezone="Europe/Paris"'
        ]
    ]);

    if ( is_wp_error( $response ) ) {
        return false;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( ! empty( $body['value'] ) && isset( $body['value'][0] ) ) {
        $event = $body['value'][0];
        $date_time = new DateTime( $event['start']['dateTime'] );
        
        return [
            'title' => $event['subject'],
            'time'  => $date_time->format( 'H:i' ),
            'date'  => $date_time->format( 'd/m' )
        ];
    }

    return false;
}