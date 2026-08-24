<?php
/**
 * Shortcode, CPT et gestionnaires AJAX pour le module de Petites Annonces
 *
 * Permet aux utilisateurs de visualiser les dernières petites annonces et d'en
 * soumettre de nouvelles directement depuis un formulaire popup sécurisé.
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sortir si le fichier est appelé directement
}

/* ==========================================================================
   0. ENREGISTREMENT DU CPT ANNONCE ET DU STATUT ARCHIVE
   ========================================================================== */

add_action('init', 'intranet_register_annonce_module');
function intranet_register_annonce_module()
{
    // 1. Enregistrement du statut Custom "Archivé"
    register_post_status('archive', [
        'label' => _x('Archivée', 'post status', 'astra'),
        'public' => true,
        'exclude_from_search' => false,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Archivée (%s)', 'Archivées (%s)', 'astra'),
    ]);

    // 2. Enregistrement du Custom Post Type 'annonce'
    $labels = [
        'name' => 'Petites Annonces',
        'singular_name' => 'Petite Annonce',
        'menu_name' => 'Petites Annonces',
        'all_items' => 'Toutes les annonces',
        'add_new' => 'Ajouter une annonce',
        'add_new_item' => 'Ajouter une nouvelle annonce',
        'edit_item' => 'Modifier l\'annonce',
        'new_item' => 'Nouvelle annonce',
        'view_item' => 'Voir l\'annonce',
        'search_items' => 'Rechercher des annonces',
        'not_found' => 'Aucune annonce trouvée',
        'not_found_in_trash' => 'Aucune annonce trouvée dans la corbeille',
    ];

    $args = [
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true, // Fait réapparaître le menu de côté
        'query_var' => true,
        'rewrite' => ['slug' => 'annonce'],
        'capability_type' => 'post',
        'hierarchy' => false,
        'supports' => ['title', 'editor', 'thumbnail', 'author'],
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-format-chat',
    ];

    register_post_type('annonce', $args);
}

/* ==========================================================================
   1. CHARGEMENT DES HOOKS ET ASSETS
   ========================================================================== */

add_shortcode('petite_annonce_card', 'intranet_petite_annonce_card_shortcode');
add_action('wp_enqueue_scripts', 'intranet_annonce_enqueue_assets');
add_filter('the_content', 'intranet_annonce_add_tag_to_content');

function intranet_annonce_enqueue_assets()
{
    if (is_singular('annonce') || has_shortcode(get_post_field('post_content', get_queried_object_id()), 'petite_annonce_card')) {
        wp_enqueue_style(
            'intranet-annonces-css',
            get_stylesheet_directory_uri() . '/inc/custom/assets/css/announcements.css',
            [],
            filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/announcements.css')
        );
    }
}

function intranet_annonce_add_tag_to_content($content)
{
    if (!is_singular('annonce') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $type = get_post_meta(get_the_ID(), 'annonce_type', true);
    if (empty($type)) {
        return $content;
    }

    $tag_text = sanitize_title($type);
    $tag = '#' . $tag_text;

    $content = preg_replace(
        '/^\s*(?:<span[^>]*>' . preg_quote($tag, '/') . '<\/span>|' . preg_quote($tag, '/') . ')\s*/u',
        '',
        $content,
        1
    );

    $image_html = '';
    if (has_post_thumbnail()) {
        $image_html = '<div class="annonce-single-image" style="margin: 15px 0 20px 0; max-width: 100%; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">' . get_the_post_thumbnail(get_the_ID(), 'large', ['style' => 'width: 100%; height: auto; max-height: 400px; display: block; object-fit: cover;']) . '</div>';
    }

    $tag_html = '<span class="annonce-tag annonce-tag--' . esc_attr($tag_text) . '">' . esc_html($tag) . '</span>';

    return $tag_html . $image_html . '<div class="annonce-content">' . $content . '</div>';
}

/* ==========================================================================
   2. SHORTCODE RENDU DE LA CARTE DES ANNONCES
   ========================================================================== */

function intranet_petite_annonce_card_shortcode()
{
    wp_enqueue_script(
        'intranet-annonces-js',
        get_stylesheet_directory_uri() . '/inc/custom/assets/js/announcements.js',
        [],
        filemtime(get_stylesheet_directory() . '/inc/custom/assets/js/announcements.js'),
        true
    );

    wp_localize_script('intranet-annonces-js', 'intranetAnnonces', [
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);

    ob_start();
    ?>
    <div class="petite-annonce-card-wrapper">
        <div class="petite-annonce-card">
            <a href="/annonce/">
                <div class="card-header">
                    <span class="card-icon">📢</span>
                    <h3 class="card-title"><?php esc_html_e('Dernières annonces', 'astra'); ?></h3>
                </div>
            </a>

            <div class="card-content">
                <?php
                $query = new WP_Query([
                    'post_type' => 'annonce',
                    'posts_per_page' => 3,
                    'post_status' => 'publish',
                    'orderby' => 'date',
                    'order' => 'DESC',
                ]);

                if ($query->have_posts()) {
                    echo '<div class="history-items">';
                    while ($query->have_posts()) {
                        $query->the_post();
                        $post_id = get_the_ID();
                        $type = get_post_meta($post_id, 'annonce_type', true);
                        $location = get_post_meta($post_id, 'annonce_location', true);
                        ?>
                        <div class="history-item" id="annonce-<?php echo $post_id; ?>">
                            <a href="<?php the_permalink(); ?>">
                                <div class="history-header">
                                    <span class="history-type <?php echo esc_attr($type); ?>">
                                        <?php echo esc_html(ucfirst($type)); ?>
                                    </span>
                                    <span class="history-date"><?php echo esc_html(get_the_date('j M Y')); ?></span>
                                </div>
                                <div class="annonce-item-flex" style="display: flex; gap: 12px; align-items: flex-start;">
                                    <?php if (has_post_thumbnail()): ?>
                                        <div class="annonce-thumbnail"
                                            style="flex-shrink: 0; width: 60px; height: 60px; border-radius: 8px; overflow: hidden; border: 1px solid #e9edf4;">
                                            <?php the_post_thumbnail('thumbnail', ['style' => 'width: 100%; height: 100%; object-fit: cover;']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="annonce-item-details" style="flex-grow: 1; min-width: 0;">
                                        <h4 style="margin: 0 0 6px 0; line-height: 1.3;"><?php the_title(); ?></h4>
                                        <?php if (!empty($location)): ?>
                                            <div class="history-location" style="margin: 0;">📍 <?php echo esc_html($location); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>

                            <?php
                            if (get_current_user_id() === (int) get_the_author_meta('ID') || current_user_can('manage_options')):
                                ?>
                                <button class="archive-annonce-btn" data-post-id="<?php echo $post_id; ?>"
                                    title="Déplacer vers les archives">
                                    📁 Archiver
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                    echo '</div>';
                    wp_reset_postdata();
                } else {
                    echo '<p class="no-annonces">' . esc_html__('Aucune annonce publiée pour le moment.', 'astra') . '</p>';
                }
                ?>

                <button class="annonce-button" id="openAnnonceForm">
                    <span class="button-icon">➕</span>
                    <span class="button-text"><?php esc_html_e('Déposer une annonce', 'astra'); ?></span>
                </button>
                <button class="annonce-button" onclick="window.location.href='/annonce/'">
                    voir toutes les annonces 
            </button>
            </div>
        </div>

        <div class="annonce-form-overlay" id="annonceFormContainer">
    <div class="annonce-form">
        <button class="close-form" aria-label="<?php esc_attr_e('Fermer la boîte de dialogue', 'astra'); ?>">&times;</button>
        
        <div class="annonce-form-layout">
            
            <!-- BLOC RÈGLEMENT (À gauche sur PC) -->
            <aside class="annonce-rules-sidebar">
                <h3><?php esc_html_e('Règlement des annonces', 'astra'); ?></h3>
                <ul class="rules-list">
                    <li>
                        <strong><?php esc_html_e('Cadre professionnel :', 'astra'); ?></strong>
                        <?php esc_html_e('Service réservé exclusivement aux agents de la collectivité.', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Gratuité & Entraide :', 'astra'); ?></strong>
                        <?php esc_html_e('Seuls les dons, échanges et covoiturages sont autorisés (aucune vente).', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Courtoisie :', 'astra'); ?></strong>
                        <?php esc_html_e('Merci de proposer des objets propres, en bon état ou décrits précisément.', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Moderation :', 'astra'); ?></strong>
                        <?php esc_html_e('Toute annonce est relue par l\'équipe avant publication sur l\'intranet.', 'astra'); ?>
                    </li>
                </ul>
            </aside>

            <!-- BLOC FORMULAIRE (À droite sur PC) -->
            <div class="annonce-form-main">
                <h2><?php esc_html_e('Nouvelle Annonce', 'astra'); ?></h2>
                
                <form id="petiteAnnonceForm" enctype="multipart/form-data">
                    <?php wp_nonce_field('petite_annonce_nonce', 'nonce'); ?>
                    <input type="hidden" name="action" value="create_petite_annonce">

                    <div class="form-group">
                        <label for="annonceTitle"><?php esc_html_e('Titre*', 'astra'); ?></label>
                        <input type="text" id="annonceTitle" name="title" required
                            placeholder="<?php esc_attr_e('Ex: Cartons à donner', 'astra'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="annonceTypeSelect"><?php esc_html_e('Type*', 'astra'); ?></label>
                        <select id="annonceTypeSelect" name="annonce_type" required>
                            <option value=""><?php esc_html_e('-- Sélectionner --', 'astra'); ?></option>
                            <option value="don"><?php esc_html_e('Don', 'astra'); ?></option>
                            <option value="covoiturage"><?php esc_html_e('Covoiturage', 'astra'); ?></option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="annonceContent"><?php esc_html_e('Description*', 'astra'); ?></label>
                        <textarea id="annonceContent" name="content" rows="3" required
                            placeholder="<?php esc_attr_e('Décrivez votre annonce...', 'astra'); ?>"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="annonceLocation"><?php esc_html_e('Lieu (optionnel)', 'astra'); ?></label>
                        <input type="text" id="annonceLocation" name="location"
                            placeholder="<?php esc_attr_e('Ex: Coulommiers', 'astra'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="annonceContact"><?php esc_html_e('Contact*', 'astra'); ?></label>
                        <input type="text" id="annonceContact" name="contact" required
                            placeholder="<?php esc_attr_e('Email ou téléphone', 'astra'); ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="annonceImage"><?php esc_html_e('Image (optionnelle)', 'astra'); ?></label>
                        <input type="file" id="annonceImage" name="annonce_image" accept="image/*">
                    </div>

                    <button type="submit" class="submit-button"><?php esc_html_e('Soumettre pour validation', 'astra'); ?></button>
                </form>
                
                <div class="form-message" id="formMessage"></div>
            </div>

        </div>
    </div>
</div>
    </div>
    <?php
    return ob_get_clean();
}

/* ==========================================================================
   3. GESTIONNAIRE AJAX DE SOUMISSION D'ANNONCE
   ========================================================================== */

add_action('wp_ajax_create_petite_annonce', 'intranet_handle_petite_annonce_submission');
add_action('wp_ajax_nopriv_create_petite_annonce', 'intranet_handle_petite_annonce_submission');

function intranet_handle_petite_annonce_submission()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'petite_annonce_nonce')) {
        wp_send_json_error(['message' => __('Erreur de sécurité.', 'astra')]);
    }

    $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
    $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';
    $type = isset($_POST['annonce_type']) ? sanitize_text_field($_POST['annonce_type']) : '';
    $location = isset($_POST['location']) ? sanitize_text_field($_POST['location']) : '';
    $contact = isset($_POST['contact']) ? sanitize_text_field($_POST['contact']) : '';

    if (empty($title) || empty($content) || empty($contact) || empty($type)) {
        wp_send_json_error(['message' => __('Tous les champs obligatoires doivent être remplis.', 'astra')]);
    }

    $post_id = wp_insert_post([
        'post_title' => $title,
        'post_content' => $content,
        'post_status' => 'pending',
        'post_author' => get_current_user_id() ? get_current_user_id() : 1,
        'post_type' => 'annonce',
    ]);

    if (is_wp_error($post_id)) {
        wp_send_json_error(['message' => __('Erreur lors de la création de l\'annonce.', 'astra')]);
    }

    update_post_meta($post_id, 'annonce_type', $type);
    if (!empty($location)) {
        update_post_meta($post_id, 'annonce_location', $location);
    }
    update_post_meta($post_id, 'annonce_contact', $contact);

    if (isset($_FILES['annonce_image']) && !empty($_FILES['annonce_image']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('annonce_image', $post_id, array(), array('test_form' => false));

        if (!is_wp_error($attachment_id)) {
            set_post_thumbnail($post_id, $attachment_id);
        }
    }

    wp_send_json_success(__('Votre annonce a bien été envoyée pour validation !', 'astra'));
}

/* ==========================================================================
   4. GESTIONNAIRE AJAX POUR METTRE EN ARCHIVE
   ========================================================================== */

add_action('wp_ajax_archive_petite_annonce', 'intranet_handle_petite_annonce_archiving');

function intranet_handle_petite_annonce_archiving()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'petite_annonce_nonce')) {
        wp_send_json_error(['message' => __('Erreur de sécurité.', 'astra')]);
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id) {
        wp_send_json_error(['message' => __('Annonce introuvable.', 'astra')]);
    }

    $post_author_id = (int) get_post_field('post_author', $post_id);
    $current_user_id = get_current_user_id();

    if ($current_user_id !== $post_author_id && !current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Vous n\'avez pas la permission de modifier cette annonce.', 'astra')]);
    }

    $archive_post = [
        'ID' => $post_id,
        'post_status' => 'archive'
    ];

    $result = wp_update_post($archive_post);

    if ($result && !is_wp_error($result)) {
        wp_send_json_success(__('L\'annonce a été transférée dans les archives.', 'astra'));
    } else {
        wp_send_json_error(['message' => __('Impossible d\'archiver cette annonce.', 'astra')]);
    }
}