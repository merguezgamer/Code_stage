<?php

if (!defined('ABSPATH')) {
    exit;
}

class Intranet_Cron
{
    // User-Agent commun pour toutes les requêtes API
    private static $user_agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    /*
    |--------------------------------------------------------------------------
    | INIT
    |--------------------------------------------------------------------------
    */
    public static function init()
    {
        add_action('wp', [__CLASS__, 'schedule_events']);
        add_action('intranet_preload_caches_event', [__CLASS__, 'preload_all_caches']);
        add_action('intranet_preload_weather_event', [__CLASS__, 'preload_weather']); // Nouveau hook pour la météo
    }

    /*
    |--------------------------------------------------------------------------
    | PLANIFICATION
    |--------------------------------------------------------------------------
    */
    public static function schedule_events()
    {
        // 1. Tâches quotidiennes (Minuit)
        if (!wp_next_scheduled('intranet_preload_caches_event')) {
            $midnight = strtotime('tomorrow midnight');
            wp_schedule_event($midnight, 'daily', 'intranet_preload_caches_event');
        }

        // 2. Tâche horaire (Météo toutes les heures)
        if (!wp_next_scheduled('intranet_preload_weather_event')) {
            wp_schedule_event(time(), 'hourly', 'intranet_preload_weather_event');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | NETTOYAGE
    |--------------------------------------------------------------------------
    */
    public static function clear_scheduled_events()
    {
        $timestamp_daily = wp_next_scheduled('intranet_preload_caches_event');
        if ($timestamp_daily) {
            wp_unschedule_event($timestamp_daily, 'intranet_preload_caches_event');
        }

        $timestamp_weather = wp_next_scheduled('intranet_preload_weather_event');
        if ($timestamp_weather) {
            wp_unschedule_event($timestamp_weather, 'intranet_preload_weather_event');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PRELOAD GLOBAL (TOUTES LES 24H)
    |--------------------------------------------------------------------------
    */
    public static function preload_all_caches()
    {
        self::preload_saint_du_jour();
        self::preload_apidae_events();
        self::preload_rss_feeds();
        self::preload_horoscopes();
        self::preload_columerien();
        self:intranet_run_organigramme_sync();
        // self::preload_weather(); -> Retiré d'ici car géré toutes les heures maintenant
    }

/*
    |--------------------------------------------------------------------------
    | FÊTE DU CALENDRIER CIVIL (ÉPHÉMÉRIDE LOCAL SANS API)
    |--------------------------------------------------------------------------
    |*/
    private static function preload_saint_du_jour()
    {
        // 1. VÉRIFICATION PRIORITAIRE : Si le transient existe (généré ou modifié ailleurs), on ne fait RIEN
        if ( false !== get_transient('intranet_saint_du_jour') ) {
            return;
        }

        $jour = date('j');
        $mois = date('n');

        // Chemin vers le fichier JSON dans le thème enfant
        $file_path = get_stylesheet_directory() . '\astra-child\saint.json';

        // 2. VÉRIFICATION DU FICHIER JSON
        if (!file_exists($file_path)) {
            error_log('Erreur Intranet : Le fichier saint.json est introuvable à l\'adresse : ' . $file_path);
            set_transient('intranet_saint_du_jour', 'Saint du jour', HOUR_IN_SECONDS);
            return;
        }

        $json_data = file_get_contents($file_path);
        $calendrier = json_decode($json_data, true);

        // 3. RÉCUPÉRATION DE LA VALEUR PAR DÉFAUT SI LE TRANSIENT ÉTAIT VIDE
        if (isset($calendrier[$mois][$jour])) {
            $saint_du_jour = $calendrier[$mois][$jour];
        } else {
            $saint_du_jour = 'À définir';
        }

        // On ne remplit le transient pour 24h que si la case était vide
        set_transient('intranet_saint_du_jour', $saint_du_jour, DAY_IN_SECONDS);
    }

    /*
    |--------------------------------------------------------------------------
    | APIDAE / CALENDRIER
    |--------------------------------------------------------------------------
    */
    private static function preload_apidae_events()
    {
        if (function_exists('apidae_refresh_events_cache')) {
            apidae_refresh_events_cache(true);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RSS FEEDS
    |--------------------------------------------------------------------------
    */
    private static function preload_rss_feeds()
    {
        global $wpdb;

        $results = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_content
                FROM $wpdb->posts
                WHERE post_status = 'publish'
                AND post_content LIKE '%%[rss_flux%%'
                AND post_date > DATE_SUB(NOW(), INTERVAL 30 DAY)
                LIMIT 100"
            )
        );

        if (empty($results)) {
            return;
        }

        foreach ($results as $content) {
            preg_match_all('/\[rss_flux\s+[^\]]*\]/i', $content, $matches);

            if (!empty($matches[0])) {
                foreach ($matches[0] as $shortcode_str) {
                    $attribs = shortcode_parse_atts($shortcode_str);
                    if (isset($attribs['url'])) {
                        $url = esc_url_raw(trim($attribs['url']));
                        if (!empty($url)) {
                            try {
                                if (function_exists('intranet_rss_flux_shortcode')) {
                                    ob_start();
                                    intranet_rss_flux_shortcode($attribs);
                                    ob_end_clean();
                                }
                            } catch (Exception $e) {
                                error_log('RSS Feed - Erreur pour URL : ' . $url . ' - ' . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HOROSCOPES
    |--------------------------------------------------------------------------
    */
    private static function preload_horoscopes()
    {
        $signs = [
            'aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo',
            'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'
        ];

        foreach ($signs as $sign) {
            $cache_key = 'horo_' . $sign . '_' . date('Y-m-d');

            if (get_transient($cache_key)) {
                continue;
            }

            $text = '';
            if (function_exists('intranet_get_20minutes_horoscope')) {
                $text = intranet_get_20minutes_horoscope($sign);
            }

            if (empty($text) && function_exists('intranet_get_horoscope_fallback')) {
                $fallbacks = intranet_get_horoscope_fallback();
                $text = $fallbacks[$sign] ?? 'Les énergies cosmiques vous guident aujourd’hui.';
            } elseif (empty($text)) {
                $text = 'Les énergies cosmiques vous guident aujourd’hui.';
            }

            set_transient($cache_key, $text, DAY_IN_SECONDS);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | WEATHER (APPELÉ TOUTES LES HEURES VIA LE CRON HOURLY)
    |--------------------------------------------------------------------------
    */
    public static function preload_weather()
    {
        $cache_key = 'weather_coulommiers';
        $url = 'https://api.open-meteo.com/v1/forecast?latitude=48.8167&longitude=3.2833&hourly=temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,wind_speed_10m,wind_direction_10m,precipitation_probability,precipitation,uv_index&forecast_days=1&timezone=Europe/Paris';

        $response = wp_remote_get(
            $url,
            [
                'timeout' => 5,
                'headers' => ['User-Agent' => self::$user_agent]
            ]
        );

        if (is_wp_error($response)) {
            error_log('Open-Meteo API - Erreur : ' . $response->get_error_message());
            return;
        }

        $body = wp_remote_retrieve_body($response);
        if (!empty($body)) {
            // Le cache d'une heure est maintenant parfaitement synchronisé avec le rythme du Cron !
            set_transient($cache_key, $body, 1 * HOUR_IN_SECONDS);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | COLUMERIEN
    |--------------------------------------------------------------------------
    */
    private static function preload_columerien()
    {
        $cache_key = 'intranet_latest_columerien';
        $url = 'https://www.coulommiers.fr/publications/';

        $response = wp_remote_get(
            $url,
            [
                'timeout' => 15,
                'headers' => ['User-Agent' => self::$user_agent]
            ]
        );

        if (is_wp_error($response)) {
            error_log('Columérien - Erreur API : ' . $response->get_error_message());
            set_transient($cache_key, ['link' => 'https://www.coulommiers.fr/publications/'], 24 * HOUR_IN_SECONDS);
            return;
        }

        $html = wp_remote_retrieve_body($response);
        if (empty($html)) {
            error_log('Columérien - Réponse vide');
            set_transient($cache_key, ['link' => 'https://www.coulommiers.fr/publications/'], 24 * HOUR_IN_SECONDS);
            return;
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $links = $xpath->query("//a[contains(@href, 'calameo.com')]");

        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $title = '';

            $figcaption = $xpath->query(".//figcaption", $link->parentNode);
            if ($figcaption->length > 0) {
                $title = trim($figcaption->item(0)->textContent);
            }

            if (empty($title)) {
                $sibling = $link->parentNode;
                while ($sibling) {
                    $sibling = $sibling->nextSibling;
                    if ($sibling && $sibling->nodeName === 'p') {
                        $title = trim($sibling->textContent);
                        break;
                    }
                    if ($sibling && $sibling->nodeName !== '#text') {
                        break;
                    }
                }
            }

            if (empty($title)) {
                $imgs = $link->getElementsByTagName('img');
                if ($imgs->length > 0) {
                    $title = trim($imgs->item(0)->getAttribute('alt'));
                }
            }

            if (empty($title)) {
                $title = trim($link->parentNode->textContent);
            }

            if (stripos($title, 'Colum') !== false) {
                $data = [
                    'title' => $title,
                    'link' => esc_url_raw($href),
                    'date' => date('Y-m-d H:i:s'),
                ];
                set_transient($cache_key, $data, 24 * HOUR_IN_SECONDS);
                return;
            }
        }
    }

    public static function get_latest_columerien_url()
    {
        $cache_key = 'intranet_latest_columerien';
        $data = get_transient($cache_key);

        if (false === $data || !is_array($data) || empty($data['link'])) {
            self::preload_columerien();
            $data = get_transient($cache_key);
        }

        return (!empty($data) && is_array($data) && !empty($data['link']))
            ? $data['link']
            : 'https://www.coulommiers.fr/publications/';
    }
}

Intranet_Cron::init();