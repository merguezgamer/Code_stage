<?php
/**
 * Shortcode de Salutation personnalisé (Bonjour, Saint du jour et Météo)
 *
 * Affiche une bannière dynamique de bienvenue personnalisée pour l'utilisateur connecté.
 * Affiche la date locale du jour, le Saint célébré aujourd'hui (via Nominis API)
 * ainsi que les conditions météo actuelles de Coulommiers (via Open-Meteo API).
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sortir si le fichier est appelé directement
}
add_shortcode('intranet_bonjour', 'intranet_bonjour_shortcode');

/**
 * Fonction de rendu du shortcode de salutation.
 *
 * Gère l'identification de l'utilisateur, formate la date en français,
 * interroge les APIs avec fallback et met en cache (transients) les résultats.
 *
 * @return string Code HTML de la bannière
 */
function intranet_bonjour_shortcode()
{
    $current_user = wp_get_current_user();
    $name = $current_user->ID ? $current_user->display_name : '';
    $date_str = date_i18n('l j F Y');
    $refresh_url = wp_nonce_url(add_query_arg('refresh_weather_inline', '1'), 'refresh_weather_inline_action');

/* ==========================================================================
   1. RÉCUPÉRATION DU SAINT DU JOUR (VIA FICHIER JSON LOCAL)
   ========================================================================== */
$saint = get_transient('intranet_saint_du_jour');

// Si le cache est vide ou a expiré, on va lire le fichier JSON
if (false === $saint) {
    
    // Chemin validé vers ton fichier (au singulier)
    $file_path = get_stylesheet_directory() . '/saint.json';

    if (file_exists($file_path)) {
        // Lire et décoder le fichier JSON
        $json_content = file_get_contents($file_path);
        $saints_data = json_decode($json_content, true);

        // Récupérer le mois ('n') et le jour ('j') actuels sans les zéros initiaux
        $mois = wp_date('n');
        $jour = wp_date('j');

        // Vérifier si la fête existe dans le JSON
        if (isset($saints_data[$mois][$jour])) {
            $saint = $saints_data[$mois][$jour];
        } else {
            $saint = 'Fête du jour'; // Fallback de sécurité si la clé manque
        }
    } else {
        $saint = 'Fête du jour'; // Sécurité si le fichier saint.json disparaît
    }

    // On remet en cache pour 12 heures pour éviter de relire le fichier à chaque clic
    set_transient('intranet_saint_du_jour', $saint, 12 * HOUR_IN_SECONDS);
}
    /* ==========================================================================
MÉTÉO COULOMMIERS (CACHE PROPRE)
========================================================================== */

    $cache_key = 'weather_coulommiers';
    $weather_data = get_transient($cache_key);

    $current_weather = null;
    $current_index = 0;

    // On décode proprement la chaîne JSON stockée
    if (!empty($weather_data) && is_string($weather_data)) {
        $weather_data = json_decode($weather_data, true);
    }

    // Sécurité supplémentaire : Si le cache est cassé, on évite le plantage
    if (!empty($weather_data['hourly'])) {

        $tz = new DateTimeZone('Europe/Paris');
        $now = new DateTime('now', $tz);

        // On cherche l'index correspondant à l'heure actuelle
        foreach ($weather_data['hourly']['time'] as $index => $time_str) {
            if (substr($time_str, 0, 13) === $now->format('Y-m-d\TH')) {
                $current_index = $index;
                break;
            }
        }

        $temp = round($weather_data['hourly']['temperature_2m'][$current_index]);
        $code = $weather_data['hourly']['weather_code'][$current_index];

        // Note : assurez-vous que cette fonction existe bien dans vos fichiers
        $map = function_exists('intranet_weather_code_map') ? intranet_weather_code_map() : [];

        $icon = $map[$code]['icon'] ?? '🌡️';
        $text = $map[$code]['text'] ?? 'Météo';

        $current_weather = [
            'icon' => $icon,
            'temp' => $temp,
            'text' => $text,
        ];
    }
    /* --------------------------------------------------------------------------
       TRAITEMENT DU BOUTON INLINE MÉTÉO
       -------------------------------------------------------------------------- */
    add_action('init', 'intranet_handle_inline_weather_refresh');
    function intranet_handle_inline_weather_refresh()
    {
        // On vérifie si notre paramètre "refresh_weather_inline" est présent dans l'URL
        if (isset($_GET['refresh_weather_inline']) && isset($_GET['_wpnonce'])) {

            // Sécurité : On vérifie le jeton pour éviter les abus
            if (wp_verify_nonce($_GET['_wpnonce'], 'refresh_weather_inline_action')) {

                // On appelle ta méthode de classe pour forcer la météo
                if (class_exists('Intranet_Cron')) {
                    Intranet_Cron::preload_weather();
                }

                // On redirige sur la même page exacte mais "propre" (sans les variables de refresh dans l'URL)
                wp_redirect(remove_query_arg(array('refresh_weather_inline', '_wpnonce')));
                exit;
            }
        }
    }

    ob_start();
    ?>
    <div class="greeting-simple">
        <div class="greeting-content">
            <div class="greeting-name">Bonjour <?php echo esc_html($name); ?> 👋</div>
            <div class="greeting-date">Nous sommes le <?php echo esc_html($date_str); ?></div>
            <?php if (!empty($saint)): ?>
                <div class="greeting-saint">
                    🎉 Aujourd'hui nous fêtons les <strong><?php echo esc_html($saint); ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($current_weather && !empty($weather_data['hourly']['time'])): ?>
            <div class="greeting-weather">
                <div class="weather-current">
                    <span class="weather-icon"><?php echo esc_html($current_weather['icon']); ?></span>
                    <strong class="weather-temp"><?php echo esc_html($current_weather['temp']); ?>°C</strong>
                    <span class="weather-text">— <?php echo esc_html($current_weather['text']); ?></span>
                </div>
                <div class="weather-forecast-wrapper">
                    <button class="forecast-nav-btn prev-btn"
                        onclick="document.getElementById('weather-forecast-list').scrollBy({left: -110, behavior: 'smooth'});">‹</button>

                    <div class="weather-forecast-list" id="weather-forecast-list">
                        <?php
                        $map = function_exists('intranet_weather_code_map') ? intranet_weather_code_map() : [];
                        $total_hours = count($weather_data['hourly']['time']);

                        // Afficher les heures restantes de la journée pré-calculée
                        for ($i = $current_index; $i < $total_hours; $i++) {
                            $time_val = $weather_data['hourly']['time'][$i];
                            $temp_val = round($weather_data['hourly']['temperature_2m'][$i]);
                            $code_val = $weather_data['hourly']['weather_code'][$i];

                            $hour_formatted = substr($time_val, 11, 2) . 'h';
                            $icon_val = $map[$code_val]['icon'] ?? '🌡️';
                            $text_val = $map[$code_val]['text'] ?? '';
                            ?>
                            <div class="forecast-item" title="<?php echo esc_attr($text_val); ?>">
                                <span class="forecast-hour"><?php echo esc_html($hour_formatted); ?></span>
                                <span class="forecast-icon"><?php echo esc_html($icon_val); ?></span>
                                <span class="forecast-temp"><?php echo esc_html($temp_val); ?>°</span>
                            </div>
                            <?php
                        }
                        ?>
                    </div>

                    <button class="forecast-nav-btn next-btn"
                        onclick="document.getElementById('weather-forecast-list').scrollBy({left: 110, behavior: 'smooth'});">›</button>
                </div>
            </div>
        <?php else: ?>
            <div class="greeting-weather">
                <div class="weather-current">
                    <span class="weather-icon">🌤️</span>
                    <span class="weather-text">Météo en cours de synchronisation... </span>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
/**
 * Traduit les codes météo standards WMO de l'API Open-Meteo
 * en icônes émojis et libellés français clairs.
 *
 * @return array Table de correspondance des codes météo
 */
if (!function_exists('intranet_weather_code_map')) {
    function intranet_weather_code_map()
    {
        return [
            0 => ['icon' => '☀️', 'text' => 'Ensoleillé'],
            1 => ['icon' => '🌤️', 'text' => 'Peu nuageux'],
            2 => ['icon' => '⛅', 'text' => 'Partiellement couvert'],
            3 => ['icon' => '☁️', 'text' => 'Couvert'],
            45 => ['icon' => '🌫️', 'text' => 'Brouillard'],
            48 => ['icon' => '🌫️', 'text' => 'Brouillard'],
            51 => ['icon' => '🌦️', 'text' => 'Bruine'],
            53 => ['icon' => '🌦️', 'text' => 'Bruine'],
            55 => ['icon' => '🌧️', 'text' => 'Pluvieux'],
            61 => ['icon' => '🌧️', 'text' => 'Pluie'],
            63 => ['icon' => '🌧️', 'text' => 'Pluie'],
            65 => ['icon' => '🌧️', 'text' => 'Forte pluie'],
            71 => ['icon' => '❄️', 'text' => 'Neige'],
            73 => ['icon' => '❄️', 'text' => 'Neige'],
            75 => ['icon' => '❄️', 'text' => 'Forte neige'],
            95 => ['icon' => '⛈️', 'text' => 'Orage'],
        ];
    }
}