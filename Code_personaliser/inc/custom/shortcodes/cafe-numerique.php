<?php
/**
 * 1. ENREGISTREMENT DE LA TAXONOMIE POUR LES MÉDIAS
 * Permet d'attribuer des catégories aux fichiers de la bibliothèque
 */
function intranet_enqueue_cafe_numerique_styles()
{
    wp_enqueue_style(
        'cafe-numerique-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/liste_doc.css',
        [],
        file_exists(get_stylesheet_directory() . '/inc/custom/assets/css/liste_doc.css') ? filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/liste_doc.css') : '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'intranet_enqueue_cafe_numerique_styles');

add_action('init', 'intranet_register_file_taxonomy');
function intranet_register_file_taxonomy()
{
    register_taxonomy('categorie_fichier', 'attachment', array(
        'labels' => array('name' => 'Catégories de fichiers'),
        'hierarchical' => true,
        'show_admin_column' => true,
        'public' => false,
        'show_ui' => true,
    ));

    // Crée automatiquement la catégorie café numérique si elle n'existe pas
    if (!term_exists('cafe-numerique', 'categorie_fichier')) {
        wp_insert_term('Café Numérique', 'categorie_fichier', array('slug' => 'cafe-numerique'));
    }
}

/**
 * 2. LE SHORTCODE DYNAMIQUE & ACCESSIBLE (DOCUMENTS & VIDÉOS)
 * Exemple : [liste_fichiers categorie="cafe-numerique"]
 */
add_shortcode( 'liste_fichiers', 'intranet_shortcode_liste_fichiers' );
function intranet_shortcode_liste_fichiers( $atts ) {
    $atts = shortcode_atts( array(
        'categorie' => '',
    ), $atts, 'liste_fichiers' );

    if ( empty( $atts['categorie'] ) ) {
        return '<p style="color:#d93025; font-weight:bold;">⚠️ Erreur : Spécifiez une catégorie. Exemple : [liste_fichiers categorie="cafe-numerique"]</p>';
    }

    $query = new WP_Query( array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => -1,
        'tax_query'      => array(
            array(
                'taxonomy' => 'categorie_fichier',
                'field'    => 'slug',
                'terms'    => $atts['categorie'],
            ),
        ),
    ) );

    if ( ! $query->have_posts() ) {
        return '<div class="intranet-file-empty"><p>ℹ️ Aucun document ou vidéo n\'est disponible dans cette catégorie pour le moment.</p></div>';
    }

    $html = '<ul class="intranet-file-list" role="list">';
    
    while ( $query->have_posts() ) {
        $query->the_post();
        $file_id = get_the_ID();
        $file_url = wp_get_attachment_url( $file_id );
        $file_title = get_the_title();
        $file_date = get_the_date( 'd/m/Y' );
        
        // Récupération des infos du fichier
        $file_path = get_attached_file( $file_id );
        $file_ext = strtoupper( pathinfo( $file_path, PATHINFO_EXTENSION ) );
        $file_size = file_exists( $file_path ) ? size_format( filesize( $file_path ) ) : '';
        $meta_info = $file_ext . ( $file_size ? ' • ' . $file_size : '' );

        // DÉTECTION AUTOMATIQUE : Est-ce une vidéo ?
        $is_video = wp_attachment_is( 'video', $file_id );

        // Classe CSS alternative si c'est une vidéo pour styliser différemment
        $item_class = $is_video ? 'intranet-file-item intranet-item-video' : 'intranet-file-item';

        $html .= '<li class="' . $item_class . '">';
        
        // 1. Icône SVG dynamique
        $html .= '<div class="intranet-file-icon" aria-hidden="true">';
        if ( $is_video ) {
            // Icône Vidéo/Caméra
            $html .= '<svg viewBox="0 0 24 24" width="32" height="32"><path fill="currentColor" d="M17,10.5V7A1,1 0 0,0 16,6H4A1,1 0 0,0 3,7V17A1,1 0 0,0 4,18H16A1,1 0 0,0 17,17V13.5L21,17.5V6.5L17,10.5Z"/></svg>';
        } else {
            // Icône Document classique
            $html .= '<svg viewBox="0 0 24 24" width="32" height="32"><path fill="currentColor" d="M14,2H6A2,2 0 0,0 4,4V20A2,2 0 0,0 6,28H18A2,2 0 0,0 20,18V8L14,2M13,9V3.5L18.5,9H13Z"/></svg>';
        }
        $html .= '</div>';
        
        // 2. Textes informatifs
        $html .= '<div class="intranet-file-details">';
        $html .= '<span class="intranet-file-name">' . esc_html( $file_title ) . '</span>';
        $html .= '<span class="intranet-file-meta">Ajouté le ' . esc_html( $file_date ) . ' <span class="intranet-file-badge">' . esc_html( $meta_info ) . '</span></span>';
        $html .= '</div>';
        
        // 3. Bouton d'action dynamique et accessible
        $button_text = $is_video ? 'Visionner la vidéo' : 'Voir le document';
        $aria_action = $is_video ? 'Visionner la vidéo' : 'Télécharger ou lire le document';

        $html .= '<div class="intranet-file-action">';
        $html .= sprintf( 
            '<a href="%s" target="_blank" rel="noopener" class="intranet-file-button" aria-label="%s : %s (%s, s\'ouvre dans un nouvel onglet)">%s <span aria-hidden="true">→</span></a>',
            esc_url( $file_url ),
            esc_html( $aria_action ),
            esc_html( $file_title ),
            esc_html( $meta_info ),
            esc_html( $button_text )
        );
        $html .= '</div>';
        
        $html .= '</li>';
    }
    
    wp_reset_postdata();
    $html .= '</ul>';

    return $html;
}

/**
 * 3. CRÉATION DU MENU BACK-OFFICE POUR L'UTILISATEUR 'info'
 */
add_action('admin_menu', 'intranet_add_cafe_numerique_menu');
function intranet_add_cafe_numerique_menu()
{
    $current_user = wp_get_current_user();

    if (in_array('info', (array) $current_user->roles) || $current_user->user_login === 'info' || in_array('administrator', (array) $current_user->roles)) {
        add_menu_page(
            'Café Numérique',
            'Café Numérique',
            'read',
            'cafe-numerique',
            'intranet_render_cafe_numerique_page',
            'dashicons-coffee',
            6
        );
    }
}

/**
 * 4. RENDU DE LA PAGE BACK-OFFICE (UPLOAD + RECHERCHE + LISTE + SUPPRESSION)
 */
function intranet_render_cafe_numerique_page()
{
    // --- 1. TRAITEMENT DE LA SUPPRESSION ---
    if (isset($_GET['action']) && $_GET['action'] === 'delete_cafe_pdf' && isset($_GET['file_id'])) {
        check_admin_referer('delete_cafe_action_' . $_GET['file_id'], 'cafe_delete_nonce');
        
        if (current_user_can('delete_post', $_GET['file_id'])) {
            $deleted = wp_delete_attachment($_GET['file_id'], true); // Supprime définitivement
            
            if ($deleted) {
                echo '<div class="updated"><p>Le fichier a été supprimé définitivement.</p></div>';
            } else {
                echo '<div class="error"><p>Erreur lors de la suppression du fichier.</p></div>';
            }
        } else {
            echo '<div class="error"><p>Vous n\'avez pas les permissions nécessaires pour supprimer ce fichier.</p></div>';
        }
    }

    // --- 2. TRAITEMENT DE L'UPLOAD ---
    if (isset($_POST['submit_cafe_pdf']) && !empty($_FILES['cafe_pdf'])) {
        check_admin_referer('cafe_upload_action', 'cafe_upload_nonce');

        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('cafe_pdf', 0);

        if (!is_wp_error($attachment_id)) {
            wp_set_object_terms($attachment_id, 'cafe-numerique', 'categorie_fichier');
            echo '<div class="updated"><p>Le PDF du Café Numérique a été ajouté avec succès !</p></div>';
        } else {
            echo '<div class="error"><p>Erreur lors de l\'envoi : ' . $attachment_id->get_error_message() . '</p></div>';
        }
    }

    // --- 3. GESTION DE LA RECHERCHE ---
    $search_term = isset($_GET['s_cafe']) ? sanitize_text_field($_GET['s_cafe']) : '';

    $args = array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => -1,
        'tax_query'      => array(
            array(
                'taxonomy' => 'categorie_fichier',
                'field'    => 'slug',
                'terms'    => 'cafe-numerique',
            ),
        ),
    );

    if (!empty($search_term)) {
        $args['s'] = $search_term;
    }

    $query = new WP_Query($args);
    ?>

    <div class="wrap">
        <h1>☕ Café Numérique - Gestion des documents</h1>

        <div class="card" style="max-width: 600px; margin-top: 20px; padding: 20px;">
            <h2>Ajouter un nouveau PDF</h2>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('cafe_upload_action', 'cafe_upload_nonce'); ?>
                <p>
                    <label for="cafe_pdf">Sélectionnez le fichier PDF :</label><br><br>
                    <input type="file" name="cafe_pdf" id="cafe_pdf" accept="application/pdf" required />
                </p>
                <p>
                    <?php submit_button('Mettre en ligne', 'primary button-large', 'submit_cafe_pdf', false); ?>
                </p>
            </form>
        </div>

        <hr style="margin-top: 30px;" />

        <div class="tablenav top" style="max-width: 1000px; margin-top: 20px;">
            <form method="get" action="">
                <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>" />
                
                <p class="search-box" style="position: relative; float: right; margin: 0;">
                    <label class="screen-reader-text" for="cafe-search-input">Rechercher des fichiers :</label>
                    <input type="search" id="cafe-search-input" name="s_cafe" value="<?php echo esc_attr($search_term); ?>" placeholder="Nom du fichier..." />
                    <input type="submit" id="search-submit" class="button" value="Rechercher" />
                    <?php if (!empty($search_term)) : ?>
                        <a href="?page=<?php echo esc_attr($_GET['page']); ?>" class="button button-secondary">Réinitialiser</a>
                    <?php endif; ?>
                </p>
            </form>
            <br class="clear">
        </div>

        <h2 style="margin-top: 20px;">Historique des documents partagés</h2>
        <table class="wp-list-table widefat fixed striped posts" style="max-width: 1000px;">
            <thead>
                <tr>
                    <th style="font-weight: bold;">Nom du Document</th>
                    <th style="font-weight: bold; width: 200px;">Date d'ajout</th>
                    <th style="font-weight: bold; width: 220px; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query->have_posts()) : ?>
                    <?php while ($query->have_posts()) : $query->the_post(); 
                        $file_id = get_the_ID();
                        $file_url = wp_get_attachment_url($file_id);
                        $delete_url = wp_nonce_url(
                            admin_url('admin.php?page=' . $_GET['page'] . '&action=delete_cafe_pdf&file_id=' . $file_id),
                            'delete_cafe_action_' . $file_id,
                            'cafe_delete_nonce'
                        );
                    ?>
                        <tr>
                            <td><strong><?php the_title(); ?></strong></td>
                            <td><?php echo get_the_date('d/m/Y à H:i'); ?></td>
                            <td style="text-align: center;">
                                <a href="<?php echo esc_url($file_url); ?>" target="_blank" class="button button-small" style="margin-right: 5px;">
                                    Open PDF
                                </a>
                                <a href="<?php echo esc_url($delete_url); ?>" 
                                   class="button button-small button-link-delete" 
                                   style="color: #dc3232;" 
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce fichier ?');">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; wp_reset_postdata(); ?>
                <?php else : ?>
                    <tr>
                        <td colspan="3">Aucun fichier PDF trouvé<?php echo !empty($search_term) ? ' pour cette recherche.' : ' pour le Café Numérique pour le moment.'; ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}