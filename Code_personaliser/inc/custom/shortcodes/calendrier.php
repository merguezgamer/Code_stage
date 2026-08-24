<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| ASSETS
|--------------------------------------------------------------------------
*/

function calendrier_enqueue_assets()
{
    $post = get_post();

    if (is_page() && $post && has_shortcode($post->post_content, 'agenda_coulommiers')) {

        wp_enqueue_style(
            'calendrier-css',
            get_stylesheet_directory_uri() . '/inc/custom/assets/css/calendrier.css',
            [],
            '1.1'
        );

        wp_enqueue_script(
            'calendrier-js',
            get_stylesheet_directory_uri() . '/inc/custom/assets/js/calendrier.js',
            [],
            '1.1',
            true
        );
    }
}

add_action('wp_enqueue_scripts', 'calendrier_enqueue_assets');

/*
|--------------------------------------------------------------------------
| CACHE + SCRAPING APIDAE
|--------------------------------------------------------------------------
*/

function apidae_refresh_events_cache($force_refresh = false)
{
    $cache_key = 'agenda_coulommiers_responsive_tooltip_v1_child';

    if (!$force_refresh) {

        $cached = get_transient($cache_key);

        if ($cached !== false) {
            return $cached;
        }
    }

    $events = [];

    $current_url = 'https://www.sortirenpaysdebrie.com/?vue&r=rechercher-une-sortie&rechercher-une-sortie&dates-min&dates-max&dates&ou=coulommiers';

    $max_pages = 40;
    $page_count = 0;
    $event_idx = 0;

    while (!empty($current_url) && $page_count < $max_pages) {

        $page_count++;

        $response = wp_remote_get($current_url, [
            'timeout' => 25,
            'user-agent' => 'Mozilla/5.0'
        ]);

        if (is_wp_error($response)) {
            break;
        }

        $html = wp_remote_retrieve_body($response);

        if (empty($html)) {
            break;
        }

        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);

        $xpath = new DOMXPath($dom);

        $articles = $xpath->query("//article[contains(@class, 'apidae-liste-objet')]");

        foreach ($articles as $article) {

            $title = $article->getAttribute('data-apidae-nom');
            $link = $article->getAttribute('data-apidae-lien');
            $image = $article->getAttribute('data-apidae-image');

            $description = $article->getAttribute('data-apidae-description');

            if (empty($description)) {

                $descNode = $xpath->query(".//div[contains(@class, 'description')]|.//p", $article)->item(0);

                if ($descNode) {
                    $description = $descNode->textContent;
                }
            }

            $title = html_entity_decode(trim($title), ENT_QUOTES, 'UTF-8');

            $description = html_entity_decode(trim($description), ENT_QUOTES, 'UTF-8');
            $description = wp_trim_words($description, 22, '...');

            $dateNodes = $xpath->query(".//div[contains(@class,'objet-liste-objet-date')]//span", $article);

            $dates = [];

            foreach ($dateNodes as $node) {

                $titleDate = $node->getAttribute('title');

                if (!empty($titleDate)) {

                    $date = DateTime::createFromFormat('d/m/Y', $titleDate);

                    if ($date) {
                        $dates[] = $date;
                    }
                }
            }

            if (empty($dates)) {
                continue;
            }

            $startDateObj = $dates[0];
            $endDateObj = $dates[1] ?? $startDateObj;

            $interval = $startDateObj->diff($endDateObj);

            if ($interval->days > 120) {
                continue;
            }

            $colors = [
                '#ef4444',
                '#f97316',
                '#f59e0b',
                '#10b981',
                '#06b6d4',
                '#3b82f6',
                '#6366f1',
                '#8b5cf6',
                '#ec4899',
                '#14b8a6',
                '#84cc16',
                '#0ea5e9',
                '#a855f7',
                '#d946ef'
            ];

            $events[] = [
                'id' => 'evt_' . $event_idx++,
                'title' => esc_html($title),
                'start' => $startDateObj->format('Y-m-d'),
                'end' => $endDateObj->format('Y-m-d'),
                'link' => esc_url($link),
                'image' => esc_url($image),
                'description' => esc_html($description),
                'color' => $colors[array_rand($colors)],
                'isDashed' => ($interval->days > 30)
            ];
        }

        $next_url = '';

        $section = $xpath->query("//section[contains(@class, 'apidae-recherche')]")->item(0);

        if ($section && $section->hasAttribute('data-url-next')) {
            $next_url = html_entity_decode($section->getAttribute('data-url-next'));
        }

        if (!empty($next_url)) {

            if (strpos($next_url, 'http') !== 0) {
                $current_url = 'https://www.sortirenpaysdebrie.com' . $next_url;
            } else {
                $current_url = $next_url;
            }

        } else {

            $current_url = '';
        }
    }

    set_transient($cache_key, $events, 6 * HOUR_IN_SECONDS);

    return $events;
}

/*
|--------------------------------------------------------------------------
| SHORTCODE
|--------------------------------------------------------------------------
*/

function agenda_coulommiers_shortcode()
{
    $events = apidae_refresh_events_cache();

    if (empty($events)) {
        return '<p>Aucun événement trouvé pour le moment.</p>';
    }

    wp_localize_script('calendrier-js', 'calendrierData', [
        'events' => $events
    ]);

    ob_start();
    ?>

    <div class="event-calendar-layout">

        <div class="calendar-container">

            <div class="calendar-header">
                <button id="prevMonth">← Précédent</button>
                <h3 id="monthTitle"></h3>
                <button id="nextMonth">Suivant →</button>
            </div>

            <div class="calendar-grid" id="calendar"></div>
            <div class="event-tooltip" id="eventTooltip">
                <div class="event-tooltip-image"></div>
                <div class="event-tooltip-content">
                    <div class="event-tooltip-title"></div>
                    <div class="event-tooltip-date"></div>
                    <div class="event-tooltip-desc"></div>
                    <a class="event-tooltip-link" href="#" target="_blank">Voir l'événement complet</a>
                </div>
            </div>

        </div>

        <div class="events-sidebar">

            <div class="sidebar-header">

                <h2 id="sidebarTitle">Événements du mois</h2>

                <button id="resetFilterBtn" class="reset-filter-btn" style="display:none;">
                    Voir tout le mois
                </button>

            </div>

            <div id="eventsList"></div>

        </div>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode('agenda_coulommiers', 'agenda_coulommiers_shortcode');