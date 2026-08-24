<?php
/**
 * Intranet Helpers Class
 * Classe utilitaire pour les fonctions communes
 */

if (!defined('ABSPATH')) {
    exit;
}

class Intranet_Helpers
{

    /**
     * Récupérer les événements d'un mois
     */
    public static function get_events_by_month($month, $year, $post_type = 'evenement')
    {
        $events_by_day = [];

        $args = [
            'post_type'      => $post_type,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $events = get_posts($args);

        foreach ($events as $event) {
            $event_date = get_post_meta($event->ID, '_event_date', true);

            if (empty($event_date)) {
                $event_date = $event->post_date;
            }

            $event_month = (int)date('n', strtotime($event_date));
            $event_year = (int)date('Y', strtotime($event_date));

            if ($event_month === $month && $event_year === $year) {
                $day = (int)date('j', strtotime($event_date));
                if (!isset($events_by_day[$day])) {
                    $events_by_day[$day] = [];
                }
                $events_by_day[$day][] = $event;
            }
        }

        return $events_by_day;
    }

    /**
     * Récupérer les événements futurs triés par date
     */
    public static function get_upcoming_events($limit = 4, $post_type = 'evenement')
    {
        $args = [
            'post_type'      => $post_type,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'ASC',
        ];

        $events = get_posts($args);
        $today = current_time('Y-m-d');
        $events_arr = [];

        foreach ($events as $event) {
            $event_date = get_post_meta($event->ID, '_event_date', true);

            if (empty($event_date)) {
                $event_date = date('Y-m-d', strtotime($event->post_date));
            }

            if ($event_date >= $today) {
                $events_arr[] = [
                    'event' => $event,
                    'date'  => $event_date,
                ];
            }
        }

        usort($events_arr, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        return array_slice($events_arr, 0, $limit);
    }

    /**
     * Récupérer les posts d'une catégorie
     */
    public static function get_posts_by_category($category_slug, $limit = -1, $orderby = 'date', $order = 'DESC')
    {
        $args = [
            'post_type'      => 'post',
            'posts_per_page' => $limit,
            'category_name'  => $category_slug,
            'orderby'        => $orderby,
            'order'          => $order,
            'post_status'    => 'publish',
        ];

        return get_posts($args);
    }

    /**
     * Récupérer les posts par custom post type
     */
    public static function get_posts_by_type($post_type, $limit = -1, $status = 'publish')
    {
        $args = [
            'post_type'      => $post_type,
            'posts_per_page' => $limit,
            'post_status'    => $status,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        return get_posts($args);
    }

    /**
     * Nettoyer et retourner HTML sécurisé
     */
    public static function sanitize_output($output)
    {
        return wp_kses_post($output);
    }

    /**
     * Formater une date
     */
    public static function format_date($date, $format = 'd M Y')
    {
        return date_i18n($format, strtotime($date));
    }

    /**
     * Obtenir le mois/année actuels avec validation
     */
    public static function get_current_month_year()
    {
        $month = isset($_GET['cal_month']) ? intval($_GET['cal_month']) : (int)date('n');
        $year = isset($_GET['cal_year']) ? intval($_GET['cal_year']) : (int)date('Y');

        // Validation
        $month = max(1, min(12, $month));

        return [
            'month' => $month,
            'year'  => $year,
        ];
    }

    /**
     * Calculer mois précédent/suivant
     */
    public static function get_adjacent_months($month, $year)
    {
        $prev_month = $month - 1;
        $prev_year = $year;

        if ($prev_month < 1) {
            $prev_month = 12;
            $prev_year--;
        }

        $next_month = $month + 1;
        $next_year = $year;

        if ($next_month > 12) {
            $next_month = 1;
            $next_year++;
        }

        return [
            'prev' => [
                'month' => $prev_month,
                'year'  => $prev_year,
            ],
            'next' => [
                'month' => $next_month,
                'year'  => $next_year,
            ],
        ];
    }
}