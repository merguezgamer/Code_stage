<?php
/**
 * Shortcode de Grille d'Articles filtrable par Catégorie
 *
 * Affiche tous les articles d'une catégorie donnée sous forme de grille adaptative.
 * Par défaut, cible la catégorie "petite_annonce".
 *
 * @package child-astra
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Sortir si le fichier est appelé directement
}

add_shortcode( 'articles_by_category', 'articles_by_category_shortcode' );

/**
 * Rendu du shortcode [articles_by_category category="slug"]
 *
 * @param array $atts Attributs du shortcode
 * @return string HTML de la grille d'articles
 */
function articles_by_category_shortcode( $atts ) {
    // Récupère les attributs avec valeur par défaut
    $atts = shortcode_atts( [
        'category' => 'petite_annonce',
    ], $atts, 'articles_by_category' );

    // OPTIMISATION : Charge le style CSS uniquement si le shortcode est présent sur la page
    wp_enqueue_style(
        'articles-category-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/grille_article.css',
        [],
        filemtime( get_stylesheet_directory() . '/inc/custom/assets/css/grille_article.css' )
    );

    // Requête WP_Query pour extraire tous les posts associés
    $args = [
        'post_type'      => 'post',
        'posts_per_page' => -1, // Affiche tous les articles
        'category_name'  => sanitize_text_field( $atts['category'] ),
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];

    $query = new WP_Query( $args );
    ob_start();
    ?>
    <div class="articles-wrapper">

        <div class="articles-grid collapsed">
            <?php if ( $query->have_posts() ) : ?>
                <?php while ( $query->have_posts() ) : $query->the_post(); ?>
                    <article class="article-card">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <a href="<?php echo esc_url( get_permalink() ); ?>">
                                <?php the_post_thumbnail( 'medium_large', [ 'class' => 'article-image' ] ); ?>
                            </a>
                        <?php endif; ?>

                        <div class="article-card-content">
                            <h3>
                                <a href="<?php echo esc_url( get_permalink() ); ?>">
                                    <?php echo esc_html( get_the_title() ); ?>
                                </a>
                            </h3>

                            <div class="article-meta">
                                📅 <?php echo esc_html( get_the_date() ); ?>
                            </div>

                            <p>
                                <?php echo esc_html( wp_trim_words( get_the_excerpt(), 20, '...' ) ); ?>
                            </p>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else : ?>
                <p class="no-articles-found"><?php esc_html_e( 'Aucun article trouvé dans cette catégorie.', 'astra' ); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}