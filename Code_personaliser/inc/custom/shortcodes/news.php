<?php
/**
 * Custom Post Type, Custom Taxonomy, and Shortcode for Internal News (news_interne)
 *
 * Provides a backend CPT with custom thumbnail and category columns,
 * automatic creation of default news categories, and a front-end shortcode
 * to render news cards with responsive styling and instant client-side filtering.
 *
 * @package child-astra
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/* ==========================================================================
   1. REGISTRATION OF CUSTOM POST TYPE "news_interne"
   ========================================================================== */

add_action( 'init', 'intranet_register_news_post_type' );

/**
 * Registers the CPT "news_interne" and its taxonomy "news_category".
 */
function intranet_register_news_post_type() {
    // Custom Taxonomy
    register_taxonomy( 'news_category', 'news_interne', [
        'labels'            => [
            'name'              => __( 'Catégories News', 'astra' ),
            'singular_name'     => __( 'Catégorie News', 'astra' ),
            'search_items'      => __( 'Rechercher des catégories', 'astra' ),
            'all_items'         => __( 'Toutes les catégories', 'astra' ),
            'parent_item'       => __( 'Catégorie parente', 'astra' ),
            'parent_item_colon' => __( 'Catégorie parente :', 'astra' ),
            'edit_item'         => __( 'Modifier la catégorie', 'astra' ),
            'update_item'       => __( 'Mettre à jour la catégorie', 'astra' ),
            'add_new_item'      => __( 'Ajouter une nouvelle catégorie', 'astra' ),
            'new_item_name'     => __( 'Nom de la nouvelle catégorie', 'astra' ),
            'menu_name'         => __( 'Catégories', 'astra' ),
        ],
        'hierarchical'      => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'show_in_rest'      => true,
        'rewrite'           => [ 'slug' => 'news-categorie' ],
    ] );

    // Custom Post Type
    register_post_type( 'news_interne', [
        'labels'             => [
            'name'               => __( 'News Internes', 'astra' ),
            'singular_name'      => __( 'News Interne', 'astra' ),
            'menu_name'          => __( 'News Internes', 'astra' ),
            'name_admin_bar'     => __( 'News Interne', 'astra' ),
            'add_new'            => __( 'Ajouter une news', 'astra' ),
            'add_new_item'       => __( 'Ajouter une nouvelle news', 'astra' ),
            'new_item'           => __( 'Nouvelle news', 'astra' ),
            'edit_item'          => __( 'Modifier la news', 'astra' ),
            'view_item'          => __( 'Voir la news', 'astra' ),
            'all_items'          => __( 'Toutes les news', 'astra' ),
            'search_items'       => __( 'Rechercher des news', 'astra' ),
            'not_found'          => __( 'Aucune news trouvée.', 'astra' ),
            'not_found_in_trash' => __( 'Aucune news trouvée dans la corbeille.', 'astra' )
        ],
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => [ 'slug' => 'news-interne', 'with_front' => false ],
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 4,
        'menu_icon'          => 'dashicons-megaphone',
        'show_in_rest'       => true, // Active l'éditeur Gutenberg
        'supports'           => [ 'title', 'editor', 'thumbnail', 'excerpt', 'author' ]
    ] );

    // Initialize default taxonomy categories
    intranet_init_default_news_categories();
}

/**
 * Creates default categories for internal news if they don't exist yet.
 */
function intranet_init_default_news_categories() {
    $defaults = [
        'Direction'           => 'direction',
        'Ressources Humaines' => 'rh',
        'Vie de la commune'   => 'vie-commune',
        'Événements'          => 'evenements',
    ];

    foreach ( $defaults as $name => $slug ) {
        if ( ! term_exists( $slug, 'news_category' ) ) {
            wp_insert_term( $name, 'news_category', [ 'slug' => $slug ] );
        }
    }
}

/* ==========================================================================
   2. CUSTOMIZING THE WORDPRESS ADMIN INTERFACE (BACK-OFFICE)
   ========================================================================== */

// Add Thumbnail Column in the news_interne list in administration
add_filter( 'manage_news_interne_posts_columns', 'intranet_news_interne_columns' );

function intranet_news_interne_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        // Insert thumbnail preview column right before the title
        if ( 'title' === $key ) {
            $new_columns['news_thumbnail'] = __( 'Illustration', 'astra' );
        }
        $new_columns[$key] = $title;
    }
    return $new_columns;
}

// Render custom columns content
add_action( 'manage_news_interne_posts_custom_column', 'intranet_news_interne_column_content', 10, 2 );

function intranet_news_interne_column_content( $column, $post_id ) {
    if ( 'news_thumbnail' === $column ) {
        if ( has_post_thumbnail( $post_id ) ) {
            echo get_the_post_thumbnail( $post_id, [ 50, 50 ], [ 
                'style' => 'border-radius: 6px; object-fit: cover; width: 45px; height: 45px; border: 1px solid #ddd;' 
            ] );
        } else {
            echo '<div style="width: 45px; height: 45px; border-radius: 6px; background: #f0f0f0; border: 1px dashed #ccc; display: flex; align-items: center; justify-content: center; color: #999; font-size: 10px; font-weight: 500;">No image</div>';
        }
    }
}

// Inline admin styling for the columns
add_action( 'admin_head', 'intranet_news_interne_admin_css' );

function intranet_news_interne_admin_css() {
    global $typenow;
    if ( 'news_interne' === $typenow ) {
        echo '<style>
            .column-news_thumbnail { width: 80px; text-align: center; }
            .column-news_thumbnail img { display: inline-block; }
        </style>';
    }
}

// Add taxonomy dropdown filter for the administration CPT news list
add_action( 'restrict_manage_posts', 'intranet_news_interne_filter_by_taxonomy' );

function intranet_news_interne_filter_by_taxonomy() {
    global $typenow;
    if ( 'news_interne' === $typenow ) {
        $selected      = isset( $_GET['news_category'] ) ? sanitize_text_field( $_GET['news_category'] ) : '';
        $info_taxonomy = get_taxonomy( 'news_category' );
        wp_dropdown_categories( [
            'show_option_all' => sprintf( __( 'Toutes les %s', 'astra' ), $info_taxonomy->labels->name ),
            'taxonomy'        => 'news_category',
            'name'            => 'news_category',
            'orderby'         => 'name',
            'selected'        => $selected,
            'show_count'      => true,
            'hide_empty'      => false,
            'value_field'     => 'slug',
        ] );
    }
}

/* ==========================================================================
   3. FRONT-END RENDERING SHORTCODE [news_internes_grid]
   ========================================================================== */

add_shortcode( 'news_internes_grid', 'intranet_news_internes_grid_shortcode' );

/**
 * Shortcode callback to render the news grid.
 *
 * @param array $atts Shortcode attributes.
 * @return string HTML output.
 */
function intranet_news_internes_grid_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'limit' => -1, // -1 means no limit
    ], $atts, 'news_internes_grid' );

    $limit = intval( $atts['limit'] );

    // OPTIMISATION : Enqueue styles and scripts only when shortcode is active
    wp_enqueue_style(
        'intranet-news-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/news.css',
        [],
        filemtime( get_stylesheet_directory() . '/inc/custom/assets/css/news.css' )
    );

    wp_enqueue_script(
        'intranet-news-js',
        get_stylesheet_directory_uri() . '/inc/custom/assets/js/news.js',
        [],
        filemtime( get_stylesheet_directory() . '/inc/custom/assets/js/news.js' ),
        true
    );

    // Fetch all news categories to build the filter bar
    $categories = get_terms( [
        'taxonomy'   => 'news_category',
        'hide_empty' => true,
    ] );

    // Query arguments for internal news
    $args = [
        'post_type'      => 'news_interne',
        'posts_per_page' => $limit,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];

    $query = new WP_Query( $args );

    ob_start();
    ?>
    <div class="news-feed-container">
        <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
            <div class="news-filter-tabs">
                <button type="button" class="news-filter-tab active" data-filter="all">
                    <?php esc_html_e( 'Tout', 'astra' ); ?>
                </button>
                <?php foreach ( $categories as $cat ) : ?>
                    <button type="button" class="news-filter-tab" data-filter="<?php echo esc_attr( $cat->slug ); ?>">
                        <?php echo esc_html( $cat->name ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="news-grid-wrapper">
            <?php if ( $query->have_posts() ) : ?>
                <?php while ( $query->have_posts() ) : $query->the_post();
                    // Get assigned category slugs
                    $post_categories = get_the_terms( get_the_ID(), 'news_category' );
                    $cat_slugs       = [];
                    $cat_names       = [];
                    if ( $post_categories && ! is_wp_error( $post_categories ) ) {
                        foreach ( $post_categories as $c ) {
                            $cat_slugs[] = $c->slug;
                            $cat_names[] = $c->name;
                        }
                    }
                    $slug_class = implode( ' ', $cat_slugs );
                    $display_cat = ! empty( $cat_names ) ? $cat_names[0] : 'Actualité';
                    ?>
                    <article class="news-card-item <?php echo esc_attr( $slug_class ); ?>" data-categories="<?php echo esc_attr( implode( ',', $cat_slugs ) ); ?>">
                        
                        <div class="news-card-media">
                            <?php if ( has_post_thumbnail() ) : ?>
                                <a href="<?php echo esc_url( get_permalink() ); ?>">
                                    <?php the_post_thumbnail( 'medium_large', [ 'class' => 'news-card-img' ] ); ?>
                                </a>
                            <?php else : ?>
                                <a href="<?php echo esc_url( get_permalink() ); ?>" class="news-card-img-placeholder">
                                    <span class="dashicons dashicons-images-alt2"></span>
                                </a>
                            <?php endif; ?>
                            
                            <span class="news-card-badge">
                                <?php echo esc_html( $display_cat ); ?>
                            </span>
                        </div>

                        <div class="news-card-body">
                            <div class="news-card-meta">
                                <span class="news-meta-date">
                                    📅 <?php echo esc_html( get_the_date() ); ?>
                                </span>
                            </div>

                            <h3 class="news-card-title">
                                <a href="<?php echo esc_url( get_permalink() ); ?>">
                                    <?php echo esc_html( get_the_title() ); ?>
                                </a>
                            </h3>

                            <div class="news-card-excerpt">
                                <?php 
                                if ( has_excerpt() ) {
                                    echo esc_html( wp_trim_words( get_the_excerpt(), 18, '...' ) );
                                } else {
                                    echo esc_html( wp_trim_words( get_the_content(), 18, '...' ) );
                                }
                                ?>
                            </div>

                            <div class="news-card-footer">
                                <div class="news-author-avatar">
                                    <?php echo get_avatar( get_the_author_meta( 'ID' ), 32 ); ?>
                                </div>
                                <div class="news-author-info">
                                    <span class="news-author-name"><?php echo esc_html( get_the_author() ); ?></span>
                                </div>
                                <a href="<?php echo esc_url( get_permalink() ); ?>" class="news-card-readmore">
                                    <?php esc_html_e( 'Lire la suite', 'astra' ); ?> →
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="news-no-results">
                    <p><?php esc_html_e( 'Aucune actualité interne publiée pour le moment.', 'astra' ); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}