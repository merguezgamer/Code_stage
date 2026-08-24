<?php
// SHORTCODE : [carrousel_actu_it]
function intranet_carrousel_actu_rendu($atts)
{
    // Intégration des outils de flux WordPress
    include_once(ABSPATH . WPINC . '/feed.php');

    $defaults = [
        // Flux ciblé "sécurité grand public / vie numérique lamba" (Cybermalveillance gouv)
        'url_flux' => 'https://www.cybermalveillance.gouv.fr/feed/atom-flux-bonnes-pratiques',
        'nombre' => 6 // Nombre d'actualités à afficher
    ];
    $a = shortcode_atts($defaults, $atts);

    // Récupération du flux avec cache automatique de WordPress
    $rss = fetch_feed($a['url_flux']);

    if (is_wp_error($rss)) {
        return '<p style="color:#64748b; font-style:italic; text-align:center;">Mise à jour des actualités en cours...</p>';
    }

    $maxitems = $rss->get_item_quantity((int) $a['nombre']);
    $rss_items = $rss->get_items(0, $maxitems);

    ob_start();
    ?>
    <style>
        .actu-carousel-container {
            position: relative;
            max-width: 1200px;
            margin: 30px auto;
            box-sizing: border-box;
        }

        /* Le titre prend maintenant 100% de la largeur du conteneur */
        .carroussel-title {
            font-size: 22px;
            color: #1e1b4b;
            font-weight: 700;
            margin-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
            width: 100%;
        }

        /* Nouveau conteneur intermédiaire pour isoler les boutons et les cartes */
        .actu-carousel-body {
            position: relative;
            padding: 0 45px;
            box-sizing: border-box;
            width: 100%;
        }

        .actu-carousel-track-wrapper {
            overflow: hidden;
            width: 100%;
        }

        .actu-carousel-track {
            display: flex;
            gap: 20px;
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: transform;
        }

        .actu-card {
            flex: 0 0 calc(33.333% - 14px);
            /* 3 cartes par ligne sur desktop */
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.03);
            min-height: 240px;
            transition: all 0.3s ease;
        }

        .actu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px -4px rgba(0, 0, 0, 0.08);
            border-color: #cbd5e1;
        }

        .actu-card-top {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .actu-title {
            font-size: 15px;
            color: #000000;
            line-height: 1.4;
            margin: 0 !important;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .actu-desc {
            font-size: 13px;
            color: #000000;
            line-height: 1.5;
            margin: 5px 0 0 0 !important;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .actu-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
        }

        .actu-date {
            font-size: 12px;
            color: #94a3b8;
        }

        .actu-link {
            font-size: 13px;
            color: #4f46e5 !important;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .actu-link:hover {
            color: #4338ca !important;
            text-decoration: underline !important;
        }

        /* Boutons de navigation alignés aux extrémités du titre et des cartes */
        .actu-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            padding: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 50% !important;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            z-index: 10;
            transition: all 0.2s ease;
            color: #475569;
            box-sizing: border-box;
        }

        .actu-nav-btn svg {
            width: 20px;
            height: 20px;
            stroke-width: 2.5;
            transition: color 0.2s;
        }

        .actu-nav-btn:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
            transform: translateY(-50%) scale(1.05);
            box-shadow: 0 6px 10px -2px rgba(0, 0, 0, 0.1);
        }

        .actu-nav-btn.prev {
            left: 0;
        }

        .actu-nav-btn.next {
            right: 0;
        }

        .actu-nav-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: translateY(-50%) scale(1);
            box-shadow: none;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .actu-card {
                flex: 0 0 calc(50% - 10px);
            }
        }

        @media (max-width: 600px) {
            .actu-carousel-container {
                padding: 0 15px;
            }

            .actu-carousel-body {
                padding: 0;
            }

            .actu-card {
                flex: 0 0 100%;
            }

            .actu-nav-btn {
                display: none;
            }

            .actu-carousel-track-wrapper {
                overflow-x: auto;
                scroll-snap-type: x mandatory;
            }

            .actu-card {
                scroll-snap-align: start;
            }
        }
    </style>

    <div class="actu-carousel-container">
        <h2 class="carroussel-title">
            Les dernières infos IT
        </h2>
        
        <div class="actu-carousel-body">
            <button class="actu-nav-btn prev" id="actuPrev" disabled aria-label="Précédent">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 18l-6-6 6-6" />
                </svg>
            </button>
            <button class="actu-nav-btn next" id="actuNext" aria-label="Suivant">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 18l6-6-6-6" />
                </svg>
            </button>

            <div class="actu-carousel-track-wrapper" id="actuWrapper">
                <div class="actu-carousel-track" id="actuTrack">
                    <?php
                    if ($maxitems == 0):
                        echo '<p class="actu-card" style="width:100%; text-align:center; color:#64748b;">Aucune actualité disponible pour le moment.</p>';
                    else:
                        foreach ($rss_items as $item):
                            $titre = $item->get_title();
                            $lien = $item->get_permalink();
                            $date = $item->get_date('d/m/Y');
                            $description = wp_strip_all_tags($item->get_description());
                            ?>
                            <div class="actu-card">
                                <div class="actu-card-top">
                                    <h4 class="actu-title"><?php echo esc_html($titre); ?></h4>
                                    <p class="actu-desc"><?php echo esc_html($description); ?></p>
                                </div>
                                <div class="actu-meta">
                                    <span class="actu-date">📅 <?php echo esc_html($date); ?></span>
                                    <a href="<?php echo esc_url($lien); ?>" target="_blank" rel="noopener" class="actu-link">
                                        Lire l'article →
                                    </a>
                                </div>
                            </div>
                            <?php
                        endforeach;
                    endif;
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const track = document.getElementById('actuTrack');
            const wrapper = document.getElementById('actuWrapper');
            const btnPrev = document.getElementById('actuPrev');
            const btnNext = document.getElementById('actuNext');

            if (!track || !btnPrev || !btnNext) return;

            let index = 0;

            function getVisibleCards() {
                if (window.innerWidth <= 600) return 1;
                if (window.innerWidth <= 900) return 2;
                return 3;
            }

            function updateCarousel() {
                const cards = track.querySelectorAll('.actu-card');
                const totalCards = cards.length;
                if (totalCards === 0) return;
                
                const visibleCards = getVisibleCards();
                const maxIndex = Math.max(0, totalCards - visibleCards);

                if (index > maxIndex) index = maxIndex;
                if (index < 0) index = 0;

                const cardWidth = cards[0].getBoundingClientRect().width + 20;
                track.style.transform = `translateX(-${index * cardWidth}px)`;

                btnPrev.disabled = (index === 0);
                btnNext.disabled = (index >= maxIndex);
            }

            btnNext.addEventListener('click', function () {
                index++;
                updateCarousel();
            });

            btnPrev.addEventListener('click', function () {
                index--;
                updateCarousel();
            });

            window.addEventListener('resize', updateCarousel);
            setTimeout(updateCarousel, 300);
        });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('carrousel_actu_it', 'intranet_carrousel_actu_rendu');