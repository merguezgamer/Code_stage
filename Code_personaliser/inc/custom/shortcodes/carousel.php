<?php
/**
 * Shortcode de Carrousel d'articles à la une
 *
 * Affiche les derniers articles de la catégorie "news_interne" sous forme
 * d'un carrousel interactif animé en boucle grâce à la bibliothèque Swiper.
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sortir si le fichier est appelé directement
}

add_shortcode('intranet_carrousel_articles', 'intranet_carrousel_articles_shortcode');

/**
 * Rendu du shortcode de carrousel d'articles.
 */
function intranet_carrousel_articles_shortcode()
{
    // Chargement systématique des assets si on est sur la page d'accueil (gère mobile et desktop proprement)
    // Chargement des assets Swiper
    if (is_front_page() === true) {
        // ICI : On charge le CSS depuis ton thème enfant (local)
        wp_enqueue_style(
            'swiper-css',
            get_stylesheet_directory_uri() . '/inc/custom/assets/css/swiper-bundle.min.css',
            [],
            '11.0.0'
        );

        // Le JS peut rester sur le CDN (ou tu pourras faire pareil si tu veux l'isoler plus tard)
        wp_enqueue_script('swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', [], '11.0.0', true);
    }

    // Feuille de style personnalisée
    wp_enqueue_style(
        'intranet-carousel-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/carousel.css',
        [],
        filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/carousel.css')
    );

    // Requête : Cible spécifiquement le CPT 'news_interne'
    $posts = get_posts([
        'post_type' => 'news_interne',
        'posts_per_page' => 4,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
    ]);

    if (empty($posts)) {
        return '<p class="no-news-carousel">' . esc_html__('Aucune actualité interne à afficher.', 'astra') . '</p>';
    }

    ob_start();
    ?>
    <div class="intranet-news-slider swiper">
        <h2 style="text-align:center;">Infos à la Une</h2>
        <div class="swiper-wrapper">
            <?php foreach ($posts as $news_post): ?>
                <?php
                // Gestion de l'image
                $thumbnail = get_the_post_thumbnail_url($news_post->ID, 'large');
                if (!$thumbnail) {
                    $thumbnail = 'https://placehold.co/800x400';
                }

                // Récupération du début du texte (extrait) - limité à 15 mots
                $excerpt = get_the_excerpt($news_post->ID);
                if (empty($excerpt)) {
                    $excerpt = wp_trim_words($news_post->post_content, 15, '...');
                }
                ?>
                <div class="swiper-slide">
                    <a href="<?php echo esc_url(get_permalink($news_post->ID)); ?>" class="horizontal-news-card">

                        <div class="news-card-image">
                            <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php echo esc_attr($news_post->post_title); ?>"
                                loading="lazy">
                        </div>

                        <div class="news-card-content">
                            <div class="news-card-date"><?php echo esc_html(get_the_date('', $news_post->ID)); ?></div>
                            <h3 class="news-card-title"><?php echo esc_html($news_post->post_title); ?></h3>
                            <p class="news-card-excerpt"><?php echo esc_html($excerpt); ?></p>
                        </div>

                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="swiper-pagination"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
    </div>

    <div class="carousel-footer">
        <button class="obc-btn obc-btn-primary"
            onclick="window.open('<?php echo esc_url(home_url('/news_interne')); ?>', '_blank')">
            Voir toutes les actualités
        </button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swiper !== 'undefined') {
                // On laisse Swiper tout gérer de manière fluide via ses "breakpoints" natifs
                const swiperInstance = new Swiper('.intranet-news-slider', {
                    slidesPerView: 1,
                    spaceBetween: 20,
                    loop: true,
                    autoplay: {
                        delay: 5000,
                        disableOnInteraction: false
                    },
                    pagination: {
                        el: '.swiper-pagination',
                        clickable: true
                    },
                    navigation: {
                        nextEl: '.swiper-button-next',
                        prevEl: '.swiper-button-prev'
                    },
                    // Configuration responsive propre sans casser le JS
                    breakpoints: {
                        // Quand l'écran est >= 0px et < 1000px
                        0: {
                            loop: false,
                            autoplay: false,
                            simulateTouch: false
                        },
                        // Quand l'écran est >= 1000px (Desktop)
                        1000: {
                            loop: true,
                            autoplay: { delay: 5000, disableOnInteraction: false },
                            simulateTouch: true
                        }
                    }
                });
            }
        });
    </script>
    <?php
    return ob_get_clean();
}