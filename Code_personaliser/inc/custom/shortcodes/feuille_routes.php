<?php
/* --------------------------------------------------------------------------
   FRONT-END : FRISE CHRONOLOGIQUE REFAITE (ÉCART FIXE & TOOLTIP VOLANT)
   -------------------------------------------------------------------------- */

if (!function_exists('intranet_roadmap_frontend_timeline_shortcode')) {
    add_shortcode('intranet_roadmap', 'intranet_roadmap_frontend_timeline_shortcode');
    function intranet_roadmap_frontend_timeline_shortcode()
    {
        $query = new WP_Query(array(
            'post_type' => 'intranet_roadmap',
            'posts_per_page' => -1,
            'meta_key' => '_roadmap_start_date',
            'orderby' => 'meta_value',
            'order' => 'ASC'
        ));

        if (!$query->have_posts()) {
            return '<p class="it-frise-empty">Aucun projet inscrit à la feuille de route pour le moment.</p>';
        }

        // 1. Collecte et calcul des bornes temporelles globales
        $timeline_items = [];
        $global_min = PHP_INT_MAX;
        $global_max = 0;

        while ($query->have_posts()) {
            $query->the_post();
            $rid = get_the_ID();
            $start = get_post_meta($rid, '_roadmap_start_date', true);
            $end = get_post_meta($rid, '_roadmap_end_date', true);
            $status = get_post_meta($rid, '_roadmap_status', true);

            $start_ts = $start ? strtotime($start) : time();
            $end_ts = $end ? strtotime($end) : $start_ts;

            if ($end_ts < $start_ts) {
                $end_ts = $start_ts;
            }

            if ($start_ts < $global_min)
                $global_min = $start_ts;
            if ($end_ts > $global_max)
                $global_max = $end_ts;

            $timeline_items[] = [
                'id' => $rid,
                'title' => trim(get_the_title()),
                'content' => get_the_content(),
                'start' => $start_ts,
                'end' => $end_ts,
                'start_raw' => $start,
                'end_raw' => $end,
                'status' => $status
            ];
        }
        wp_reset_postdata();

        usort($timeline_items, function ($a, $b) {
            return $a['start'] <=> $b['start'];
        });

        // 2. ALGORITHME DE GROUPEMENT : Même nom = Même ligne (piste)
        $title_to_track = [];
        $track_count = 0;
        foreach ($timeline_items as &$item) {
            $title = $item['title'];
            if (!isset($title_to_track[$title])) {
                $title_to_track[$title] = $track_count;
                $track_count++;
            }
            $item['track'] = $title_to_track[$title];
        }
        unset($item);

        $total_tracks = $track_count;
        $container_height = ($total_tracks * 85) + 80;

        // 3. CONFIGURATION DE L'ÉCARTEMENT CONSTANT (En pixels)
        $pixels_per_month = 400; // Ajuste cette valeur pour augmenter/réduire l'écart entre les mois

        $start_dt = new DateTime();
        $start_dt->setTimestamp($global_min);
        $start_dt->modify('first day of this month')->setTime(0, 0, 0);

        $end_dt = new DateTime();
        $end_dt->setTimestamp($global_max);
        $end_dt->modify('first day of next month')->setTime(0, 0, 0); // Va jusqu'au mois d'après pour englober le dernier mois complet

        $interval = new DateInterval('P1M');
        $period = new DatePeriod($start_dt, $interval, $end_dt);

        $month_markers = [];
        $month_index = 0;
        foreach ($period as $dt) {
            $month_markers[] = [
                'label' => date_i18n('M Y', $dt->getTimestamp()),
                'left' => $month_index * $pixels_per_month
            ];
            $month_index++;
        }

        // Largeur totale dynamique de la frise calculée en pixels
        $container_width = $month_index * $pixels_per_month;

        // Fonction anonyme pour calculer la position exacte en pixels d'une date sur la frise
        $get_pixel_position = function ($ts) use ($start_dt, $pixels_per_month) {
            $current_dt = new DateTime();
            $current_dt->setTimestamp($ts);

            // Calcul de la différence absolue en mois complets
            $diff = $start_dt->diff($current_dt);
            $months_diff = ($diff->y * 12) + $diff->m;

            // Calcul du ratio du jour dans le mois en cours
            $days_in_month = (int) $current_dt->format('t');
            $day_of_month = (int) $current_dt->format('d') - 1; // Indexé à 0

            $fraction = $days_in_month > 0 ? ($day_of_month / $days_in_month) : 0;

            return ($months_diff + $fraction) * $pixels_per_month;
        };

        // Palette de couleurs claires
        $color_palette = [
            ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'accent' => '#3b82f6'],
            ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'accent' => '#22c55e'],
            ['bg' => '#faf5ff', 'border' => '#e9d5ff', 'accent' => '#a855f7'],
            ['bg' => '#fffbeb', 'border' => '#fde68a', 'accent' => '#f59e0b'],
            ['bg' => '#fff1f2', 'border' => '#fecdd3', 'accent' => '#f43f5e'],
            ['bg' => '#f0fdfa', 'border' => '#99f6e4', 'accent' => '#14b8a6'],
            ['bg' => '#eef2ff', 'border' => '#c7d2fe', 'accent' => '#4f46e5'],
            ['bg' => '#ecfeff', 'border' => '#a5f3fc', 'accent' => '#06b6d4'],
        ];

        $today_ts = strtotime(current_time('Y-m-d'));

        ob_start();
        ?>
        <style>
            .it-timeline-scroller {
                width: 100%;
                overflow-x: auto;
                overflow-y: hidden;
                /* Empêche l'apparition d'un scroll vertical provoqué par la frise */
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                box-sizing: border-box;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }

            .it-timeline-container {
                position: relative;
                margin-top: 40px;
                box-sizing: border-box;
                /* La largeur est gérée dynamiquement par le PHP en pixels */
            }

            .it-timeline-v-line {
                position: absolute;
                top: 0;
                bottom: 0;
                width: 1px;
                background: #e2e8f0;
                z-index: 1;
            }

            .it-timeline-month-label {
                position: absolute;
                top: -35px;
                transform: translateX(-50%);
                color: #475569;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                background: #f8fafc;
                padding: 3px 8px;
                border-radius: 4px;
                border: 1px solid #e2e8f0;
                z-index: 2;
                white-space: nowrap;
            }

            .it-frise-item {
                position: absolute;
                height: 65px;
                border-radius: 6px;
                padding: 10px 14px;
                box-sizing: border-box;
                z-index: 10;
                cursor: pointer;
                transition: transform 0.15s ease, box-shadow 0.15s ease;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .it-frise-item:hover {
                transform: translateY(-2px);
                z-index: 999 !important;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            }

            .it-frise-item-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 6px;
                margin-bottom: 2px;
            }

            .it-frise-item-title {
                margin: 0;
                font-size: 13px;
                font-weight: 700;
                color: #1e293b;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                flex: 1;
            }

            .it-frise-mini-badge {
                font-size: 10px;
                padding: 1px 5px;
                border-radius: 4px;
                font-weight: 600;
                white-space: nowrap;
                display: inline-block;
            }

            .it-frise-item-dates {
                font-size: 11px;
                color: #64748b;
                font-weight: 500;
                display: block;
            }

            /* SÉCURITÉ : Le bloc desc interne ne s'affiche plus en CSS pour ne pas casser le flux */
            .it-frise-item-desc {
                display: none !important;
            }

            /* LE NOUVEAU TOOLTIP GLOBAL VOLANT */
            .it-timeline-global-tooltip {
                position: fixed;
                /* Fixé au viewport pour ne jamais créer de scroll inutile */
                z-index: 999999;
                /* Au-dessus de toutes les couches */
                display: none;
                /* Géré par JS */
                pointer-events: none;
                /* Évite les saccades et clignotements au mouvement */
                width: 300px;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                color: #334155;
                padding: 12px;
                border-radius: 6px;
                font-size: 12px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -5px rgba(0, 0, 0, 0.08);
                white-space: normal;
            }

            .it-frise-empty {
                color: #64748b;
                text-align: center;
                padding: 30px;
                font-style: italic;
            }
        </style>

        <div class="it-timeline-scroller">
            <div class="it-timeline-container"
                style="width: <?php echo esc_attr($container_width); ?>px; height: <?php echo esc_attr($container_height); ?>px;">

                <?php foreach ($month_markers as $marker): ?>
                    <div class="it-timeline-v-line" style="left: <?php echo esc_attr($marker['left']); ?>px;">
                        <span class="it-timeline-month-label"><?php echo esc_html($marker['label']); ?></span>
                    </div>
                <?php endforeach; ?>

                <?php
                foreach ($timeline_items as $index => $item):
                    // Utilisation des valeurs calculées en pixels plutôt qu'en %
                    $pixel_left = $get_pixel_position($item['start']);
                    $pixel_end = $get_pixel_position($item['end']);
                    $pixel_width = $pixel_end - $pixel_left;

                    // Sécurité d'affichage minimal pour les événements très courts
                    if ($pixel_width < 40) {
                        $pixel_width = 40;
                    }

                    $top = ($item['track'] * 85) + 15;
                    $color_set = $color_palette[$item['track'] % count($color_palette)];

                    $formatted_start = date_i18n('d M Y', $item['start']);
                    $formatted_end = date_i18n('d M Y', $item['end']);

                    // Gestion des statuts
                    $item_status = $item['status'];
                    if (empty($item_status) || $item_status === 'auto') {
                        if ($today_ts > $item['end']) {
                            $status_text = '✅ Déployé';
                            $status_style = 'background:#d1fae5; color:#065f46;';
                        } elseif ($today_ts >= $item['start'] && $today_ts <= $item['end']) {
                            $status_text = '⚡ En cours';
                            $status_style = 'background:#fef3c7; color:#92400e;';
                        } else {
                            $status_text = '⏳ Planifié';
                            $status_style = 'background:#dbeafe; color:#1e40af;';
                        }
                    } else {
                        if ($item_status === 'past') {
                            $status_text = '✅ Déployé';
                            $status_style = 'background:#d1fae5; color:#065f46;';
                        } elseif ($item_status === 'current') {
                            $status_text = '⚡ En cours';
                            $status_style = 'background:#fef3c7; color:#92400e;';
                        } else {
                            $status_text = '⏳ Planifié';
                            $status_style = 'background:#dbeafe; color:#1e40af;';
                        }
                    }
                    $badge_html = '<span class="it-frise-mini-badge" style="' . $status_style . '">' . $status_text . '</span>';
                    ?>

                    <div class="it-frise-item" style="left: <?php echo esc_attr($pixel_left); ?>px; 
                                width: <?php echo esc_attr($pixel_width); ?>px; 
                                top: <?php echo esc_attr($top); ?>px; 
                                z-index: <?php echo esc_attr(10 + $item['track']); ?>;
                                background-color: <?php echo esc_attr($color_set['bg']); ?>;
                                border: 1px solid <?php echo esc_attr($color_set['border']); ?>;
                                border-left: 4px solid <?php echo esc_attr($color_set['accent']); ?>;">

                        <div class="it-frise-item-header">
                            <h3 class="it-frise-item-title"><?php echo esc_html($item['title']); ?></h3>
                            <?php echo $badge_html; ?>
                        </div>

                        <span class="it-frise-item-dates">Du <?php echo esc_html($formatted_start); ?> au
                            <?php echo esc_html($formatted_end); ?></span>

                        <div class="it-frise-item-desc">

                            <div style="font-size: 14px; font-weight: 800; color: #0f172a; margin-bottom: 6px; line-height: 1.3;">
                                <?php echo esc_html($item['title']); ?>
                            </div>

                            <div style="margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #e2e8f0;">
                                <strong style="color: #475569; font-size: 11px;">Statut :</strong> <?php echo $badge_html; ?>
                            </div>

                            <?php if (!empty($item['content'])): ?>
                                <strong style="color: #0f172a;">Description :</strong><br>
                                <span style="color: #334155; line-height: 1.4;"><?php echo nl2br(esc_html($item['content'])); ?></span>
                            <?php else: ?>
                                <span style="font-style: italic; color: #94a3b8;">Aucune description fournie.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php endforeach; ?>

            </div>
        </div>

        <div class="it-timeline-global-tooltip" id="it-js-global-tooltip"></div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const timelineItems = document.querySelectorAll('.it-frise-item');
                const globalTooltip = document.getElementById('it-js-global-tooltip');

                if (!timelineItems.length || !globalTooltip) return;

                timelineItems.forEach(function (item) {
                    const hiddenDesc = item.querySelector('.it-frise-item-desc');
                    if (!hiddenDesc) return;

                    const contentHtml = hiddenDesc.innerHTML;

                    // Au survol : injection du HTML et affichage temporaire (masqué mais dans le DOM)
                    item.addEventListener('mouseenter', function () {
                        globalTooltip.innerHTML = contentHtml;
                        globalTooltip.style.display = 'block';
                    });

                    // Au déplacement : Calcul intelligent anti-débordement
                    item.addEventListener('mousemove', function (e) {
                        const tooltipWidth = globalTooltip.offsetWidth;
                        const tooltipHeight = globalTooltip.offsetHeight;
                        const padding = 15; // Écart de confort avec le curseur

                        // Position théorique par défaut (en bas à droite du curseur)
                        let left = e.clientX + padding;
                        let top = e.clientY + padding;

                        // 1. Débordement à DROITE ? On bascule le tooltip à GAUCHE du curseur
                        if (left + tooltipWidth > window.innerWidth) {
                            left = e.clientX - tooltipWidth - padding;
                        }

                        // 2. Débordement en BAS ? On bascule le tooltip AU-DESSUS du curseur
                        if (top + tooltipHeight > window.innerHeight) {
                            top = e.clientY - tooltipHeight - padding;
                        }

                        // Sécurité anti-débordement négatif (si l'écran est minuscule)
                        if (left < 0) left = padding;
                        if (top < 0) top = padding;

                        // Application des coordonnées rectifiées
                        globalTooltip.style.left = left + 'px';
                        globalTooltip.style.top = top + 'px';
                    });

                    // Quand on quitte l'événement : on cache
                    item.addEventListener('mouseleave', function () {
                        globalTooltip.style.display = 'none';
                    });
                });
            });
        </script>
        <?php
        return ob_get_clean();
    }
}