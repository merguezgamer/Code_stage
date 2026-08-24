<?php
/**
 * ==========================================================================
 * GESTION DE L'ESPACE INFORMATIQUE (RÔLE 'INFO', HUB, PLANIFICATION & CYBER)
 * ==========================================================================
 */

/* --------------------------------------------------------------------------
   1. INITIALISATION GLOBALE (Rôle, Taxonomies, Catégories & CPT)
   -------------------------------------------------------------------------- */
add_action('init', 'intranet_info_system_init');
function intranet_info_system_init()
{
    // A. Enregistrement du rôle 'info'
    if (!get_role('info')) {
        add_role(
            'info',
            __('Informatique'),
            [
                'read' => true,
                'upload_files' => true,
                'edit_posts' => false,
            ]
        );
    }

    // B. Enregistrement unique de la taxonomie pour les fichiers
    if (!taxonomy_exists('categorie_fichier')) {
        register_taxonomy('categorie_fichier', 'attachment', array(
            'labels' => array('name' => 'Catégories de fichiers'),
            'post_types' => array('attachment'),
            'hierarchical' => true,
            'show_admin_column' => true,
            'public' => false,
            'show_ui' => true,
        ));
    }

    // C. Création automatique des termes médias s'ils n'existent pas (Slugs en minuscules)
    if (!term_exists('tutoriel', 'categorie_fichier')) {
        wp_insert_term('Tutoriels', 'categorie_fichier', array('slug' => 'tutoriel'));
    }
    if (!term_exists('guide', 'categorie_fichier')) {
        wp_insert_term('Guides', 'categorie_fichier', array('slug' => 'guide'));
    }

    // D. Enregistrement du CPT virtuel pour la Feuille de Route
    register_post_type('intranet_roadmap', array(
        'labels' => array('name' => 'Feuille de route'),
        'public' => false,
        'show_ui' => false,
        'supports' => array('title', 'editor'),
        'has_archive' => false,
    ));
}

/* --------------------------------------------------------------------------
   2. MENUS ADMIN : RESTRICTIONS + REGROUPEMENT DES MENUS
   -------------------------------------------------------------------------- */
add_action('admin_menu', 'intranet_info_menus_and_restrictions', 999);
function intranet_info_menus_and_restrictions()
{
    $current_user = wp_get_current_user();
    $has_access = in_array('info', (array) $current_user->roles) || $current_user->user_login === 'info' || in_array('administrator', (array) $current_user->roles);

    if (current_user_can('info')) {
        remove_menu_page('edit.php');
        remove_menu_page('edit.php?post_type=page');
        remove_menu_page('edit-comments.php');
        remove_menu_page('themes.php');
        remove_menu_page('plugins.php');
        remove_menu_page('users.php');
        remove_menu_page('tools.php');
        remove_menu_page('options-general.php');
        remove_menu_page('edit.php?post_type=news_interne');
        remove_menu_page('edit.php?post_type=idee');
        remove_menu_page('edit.php?post_type=annonce');
        remove_menu_page('edit.php?post_type=cantine');
        remove_menu_page('edit.php?post_type=journal_interne');
        remove_menu_page('upload.php');
    }

    if ($has_access) {
        add_menu_page('Tutoriels & Guides', 'Tutoriels & Guides', 'read', 'intranet-docs', 'intranet_render_docs_page', 'dashicons-clipboard', 7);
        add_menu_page('Feuille de route', 'Feuille de route', 'read', 'intranet-roadmap', 'intranet_render_roadmap_page', 'dashicons-chart-line', 9);
    }
}

/* --------------------------------------------------------------------------
   3. ENGIN DE TRAITEMENT DES ACTIONS (S'exécute AVANT le rendu HTML)
   -------------------------------------------------------------------------- */
add_action('admin_init', 'intranet_info_handle_global_actions');
function intranet_info_handle_global_actions()
{
    // A. Suppression unique centralisée
    if (isset($_GET['action']) && $_GET['action'] === 'delete_item' && isset($_GET['item_id'])) {
        $item_id = intval($_GET['item_id']);
        $current_page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'intranet-docs';

        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'delete_item_' . $item_id)) {
            wp_safe_redirect(admin_url('admin.php?page=' . $current_page . '&status=nonce_error'));
            exit;
        }

        if (current_user_can('info') || current_user_can('administrator')) {
            $deleted = wp_delete_post($item_id, true);
            if ($deleted) {
                // Nettoyage du cache shortcode à la suppression
                delete_transient('intranet_docs_cached_data_v2');
                wp_safe_redirect(admin_url('admin.php?page=' . $current_page . '&status=deleted'));
                exit;
            } else {
                wp_safe_redirect(admin_url('admin.php?page=' . $current_page . '&status=error'));
                exit;
            }
        }
    }

    // AA. Suppression MULTIPLE
    if (isset($_POST['submit_bulk_docs']) && isset($_POST['bulk_action']) && $_POST['bulk_action'] === 'delete') {
        if (!isset($_POST['bulk_docs_nonce']) || !wp_verify_nonce($_POST['bulk_docs_nonce'], 'bulk_docs_action')) {
            wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=nonce_error'));
            exit;
        }

        if ((current_user_can('info') || current_user_can('administrator')) && !empty($_POST['bulk_delete_ids']) && is_array($_POST['bulk_delete_ids'])) {
            $deleted_count = 0;
            foreach ($_POST['bulk_delete_ids'] as $item_id) {
                $id = intval($item_id);
                if ($id > 0) {
                    $deleted = wp_delete_post($id, true);
                    if ($deleted) {
                        $deleted_count++;
                    }
                }
            }
            // Nettoyage du cache shortcode
            delete_transient('intranet_docs_cached_data_v2');
            wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=bulk_deleted&count=' . $deleted_count));
            exit;
        } else {
            wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=no_selection'));
            exit;
        }
    }

    // B. Importation Documents
    if (isset($_POST['submit_doc_file']) && !empty($_FILES['doc_files'])) {
        if (!isset($_POST['doc_upload_nonce']) || !wp_verify_nonce($_POST['doc_upload_nonce'], 'doc_upload_action')) {
            wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=nonce_error'));
            exit;
        }
        $doc_category = isset($_POST['doc_category']) ? sanitize_key($_POST['doc_category']) : 'tutoriel';

        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $files = $_FILES['doc_files'];
        $uploaded_count = 0;
        $error_count = 0;

        if (is_array($files['name'])) {
            foreach ($files['name'] as $key => $value) {
                if ($files['error'][$key] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($files['error'][$key] === UPLOAD_ERR_OK) {
                    $_FILES['single_doc_file'] = array(
                        'name'     => $files['name'][$key],
                        'type'     => $files['type'][$key],
                        'tmp_name' => $files['tmp_name'][$key],
                        'error'    => $files['error'][$key],
                        'size'     => $files['size'][$key]
                    );

                    $attachment_id = media_handle_upload('single_doc_file', 0);

                    if (!is_wp_error($attachment_id)) {
                        // Utilisation du slug directement
                        wp_set_object_terms($attachment_id, $doc_category, 'categorie_fichier');
                        $uploaded_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    $error_count++;
                }
            }
            unset($_FILES['single_doc_file']);
        }

        if ($uploaded_count > 0) {
            // Nettoyage du cache shortcode à l'ajout
            delete_transient('intranet_docs_cached_data_v2');
            if ($error_count === 0) {
                wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=uploaded'));
            } else {
                wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=partial_upload'));
            }
        } else {
            wp_safe_redirect(admin_url('admin.php?page=intranet-docs&status=error'));
        }
        exit;
    }

    // D. Traitement : Feuille de Route
    if (isset($_POST['submit_roadmap_item'])) {
        if (!isset($_POST['roadmap_add_nonce']) || !wp_verify_nonce($_POST['roadmap_add_nonce'], 'roadmap_add_action')) {
            wp_safe_redirect(admin_url('admin.php?page=intranet-roadmap&status=nonce_error'));
            exit;
        }

        $item_id = isset($_POST['roadmap_item_id']) ? intval($_POST['roadmap_item_id']) : 0;
        $item_title = sanitize_text_field($_POST['roadmap_title']);
        $item_desc = sanitize_textarea_field($_POST['roadmap_desc']);
        $start_date = sanitize_text_field($_POST['roadmap_start_date']);
        $end_date = sanitize_text_field($_POST['roadmap_end_date']);
        $roadmap_status = isset($_POST['roadmap_status']) ? sanitize_key($_POST['roadmap_status']) : 'auto';

        $post_data = array(
            'post_title' => $item_title,
            'post_content' => $item_desc,
            'post_status' => 'publish',
            'post_type' => 'intranet_roadmap'
        );

        if ($item_id > 0) {
            $post_data['ID'] = $item_id;
            $post_id = wp_update_post($post_data);
        } else {
            $post_id = wp_insert_post($post_data);
        }

        if ($post_id && !is_wp_error($post_id)) {
            update_post_meta($post_id, '_roadmap_start_date', $start_date);
            update_post_meta($post_id, '_roadmap_end_date', $end_date);
            update_post_meta($post_id, '_roadmap_status', $roadmap_status);
            wp_safe_redirect(admin_url('admin.php?page=intranet-roadmap&status=uploaded'));
            exit;
        } else {
            wp_safe_redirect(admin_url('admin.php?page=intranet-roadmap&status=error'));
            exit;
        }
    }

    // F. Traitement : Charte Informatique
    if (isset($_POST['submit_charte_texte'])) {
        if (!isset($_POST['charte_upload_nonce']) || !wp_verify_nonce($_POST['charte_upload_nonce'], 'charte_upload_action')) {
            wp_safe_redirect(admin_url('admin.php?page=intranet-cybervigilance&status=nonce_error'));
            exit;
        }

        $charte_texte = wp_kses_post(stripslashes($_POST['intranet_charte_texte']));
        update_option('intranet_charte_texte', $charte_texte);

        wp_safe_redirect(admin_url('admin.php?page=intranet-cybervigilance&status=uploaded'));
        exit;
    }
}

// Notifications de retour d'action
function intranet_display_admin_status_notices()
{
    if (!isset($_GET['status']))
        return;
    switch ($_GET['status']) {
        case 'uploaded':
            echo '<div class="updated"><p>Les éléments ont été configurés et enregistrés avec succès !</p></div>';
            break;
        case 'partial_upload':
            echo '<div class="update-nag" style="background:#fff; border-left-color:#ffb900;"><p>Certains documents ont été enregistrés, mais d\'autres ont rencontré une erreur lors du transfert.</p></div>';
            break;
        case 'deleted':
            echo '<div class="updated"><p>L\'élément a été définitivement supprimé de la base.</p></div>';
            break;
        case 'bulk_deleted':
            $count = isset($_GET['count']) ? intval($_GET['count']) : 0;
            echo '<div class="updated"><p><strong>' . $count . '</strong> document(s) sélectionné(s) ont été définitivement supprimé(s).</p></div>';
            break;
        case 'no_selection':
            echo '<div class="error"><p>Veuillez sélectionner au moins un document à supprimer.</p></div>';
            break;
        case 'nonce_error':
            echo '<div class="error"><p>Erreur de sécurité : Jeton expiré ou action interdite.</p></div>';
            break;
        case 'error':
        default:
            echo '<div class="error"><p>Une erreur technique est survenue lors de l\'enregistrement.</p></div>';
            break;
    }
}

/* --------------------------------------------------------------------------
   4. TABLEAU DE BORD (Mosaïque Hub d'Accueil)
   -------------------------------------------------------------------------- */
add_action('wp_dashboard_setup', 'intranet_info_dashboard_setup');
function intranet_info_dashboard_setup()
{
    if (current_user_can('info')) {
        remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
        remove_meta_box('dashboard_activity', 'dashboard', 'normal');
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
        remove_meta_box('dashboard_primary', 'dashboard', 'side');
        remove_meta_box('dashboard_site_health', 'dashboard', 'normal');

        wp_add_dashboard_widget('info_hub_widget', 'Espace Informatique - Gestion des Documents & Projets', 'intranet_render_info_hub_widget');
    }
}

function intranet_render_info_hub_widget()
{
    ?>
    <style>
        #info_hub_widget { width: 100% !important; margin-right: 0 !important; }
        #dashboard-widgets .postbox-container { width: 100% !important; }
        #dashboard-widgets-wrap #dashboard-widgets { display: block !important; }
        #info_hub_widget .postbox-header, #info_hub_widget .handle-actions { display: none !important; }
        #info_hub_widget .inside { padding: 0 !important; margin-top: 0 !important; }
        .info-grid-main { display: grid; grid-template-columns: 1fr; gap: 15px; padding: 15px 0; }
        @media (min-width: 600px) { .info-grid-main { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 1200px) { .info-grid-main { grid-template-columns: repeat(4, 1fr); } }
        .info-card-main { background: #fff; padding: 25px 20px; border-radius: 8px; border: 1px solid #c3c4c7; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04); text-decoration: none; display: flex; flex-direction: column; color: #333; transition: all 0.2s ease-in-out; margin: 5px; }
        .info-card-main:hover { transform: translateY(-3px); box-shadow: 0 12px 20px rgba(0, 0, 0, 0.08); border-color: #4f46e5; }
        .info-card-main h3 { margin: 0 0 12px 0; color: #4f46e5; font-size: 18px; font-weight: 600; }
        .info-card-main p { margin: 0; color: #646970; font-size: 13px; line-height: 1.5; }
    </style>

    <div class="info-grid-main">
        <a href="admin.php?page=cafe-numérique" class="info-card-main">
            <h3>☕ café numérique </h3>
            <p>Gérer les support des cafés numériques.</p>
        </a>
        <a href="admin.php?page=charte-informatique" class="info-card-main">
            <h3>Charte IT 🔒</h3>
            <p>Rédiger ou modifier la Charte Informatique et gérer les signatures des agents.</p>
        </a>
        <a href="admin.php?page=intranet-docs" class="info-card-main">
            <h3>📋 Tutoriels & Guides</h3>
            <p>Ajouter et administrer les fiches de Tutoriel et les guides vidéo.</p>
        </a>
        <a href="admin.php?page=intranet-roadmap" class="info-card-main">
            <h3>📈 Feuille de Route</h3>
            <p>Planifier et afficher les implémentations et évolutions techniques prévues sur l'intranet.</p>
        </a>
        <a href="admin.php?page=intranet-topbar-settings" class="info-card-main">
            <h3>📣Barre d'alerte</h3>
            <p>Activer ou désactiver la barre d'alerte changer ses paramètres.</p>
        </a>
    </div>
    <?php
}

add_filter('login_redirect', 'intranet_redirect_info_to_hub', 10, 3);
function intranet_redirect_info_to_hub($redirect_to, $request, $user)
{
    if (isset($user->roles) && is_array($user->roles) && in_array('info', $user->roles)) {
        return admin_url('index.php');
    }
    return $redirect_to;
}

/* --------------------------------------------------------------------------
   5. RENDU PAGE : TUTORIELS & GUIDES
   -------------------------------------------------------------------------- */
function intranet_render_docs_page()
{
    // FIX : Recherche par slugs exacts en minuscules
    $query = new WP_Query(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'categorie_fichier',
                'field' => 'slug',
                'terms' => array('tutoriel', 'guide'), 
                'operator' => 'IN'
            )
        ),
    ));
    ?>
    <div class="wrap">
        <h1>📋 Service Informatique — Tutoriels & Guides</h1>
        <?php intranet_display_admin_status_notices(); ?>
        
        <div class="card" style="max-width: 600px; margin-top: 20px; padding: 20px;">
            <h2>Ajouter des documents (Tutoriel ou Guide)</h2>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('doc_upload_action', 'doc_upload_nonce'); ?>
                <p>
                    <label><strong>Type des fichiers importés :</strong></label><br>
                    <select name="doc_category" required style="margin-top:5px; width:100%;">
                        <option value="tutoriel">Tutoriel</option>
                        <option value="guide">Guide</option>
                    </select>
                </p>
                <p>
                    <label for="doc_files"><strong>Sélectionnez un ou plusieurs fichiers :</strong></label><br>
                    <input type="file" name="doc_files[]" id="doc_files" multiple required style="margin-top:5px;" />
                </p>
                <p><input type="submit" name="submit_doc_file" class="button button-primary button-large"
                        value="Mettre en ligne les documents" /></p>
            </form>
        </div>

        <h2 style="margin-top: 40px;">Documents enregistrés</h2>

        <form method="post" id="bulk-delete-docs-form">
            <?php wp_nonce_field('bulk_docs_action', 'bulk_docs_nonce'); ?>
            
            <div class="tablenav top" style="margin-bottom: 10px; display: flex; align-items: center; gap: 5px;">
                <div class="alignleft actions bulkactions">
                    <select name="bulk_action" id="bulk-action-selector-top">
                        <option value="-1">Actions groupées</option>
                        <option value="delete">Supprimer définitivement</option>
                    </select>
                    <input type="submit" name="submit_bulk_docs" id="doaction" class="button action" value="Appliquer" 
                           onclick="return confirm('Supprimer définitivement tous les éléments cochés ?');">
                </div>
            </div>

            <table class="wp-list-table widefat fixed striped" style="max-width: 1000px;">
                <thead>
                    <tr>
                        <th scope="col" id="cb" class="manage-column column-cb check-column" style="width: 30px; padding: 8px 0 8px 10px;">
                            <input id="cb-select-all-main" type="checkbox">
                        </th>
                        <th style="width: 150px;">Catégorie</th>
                        <th style="width: 80px;">Format</th>
                        <th>Nom du document</th>
                        <th>Date d'ajout</th>
                        <th style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($query->have_posts()):
                        while ($query->have_posts()):
                            $query->the_post();
                            $fid = get_the_ID();
                            $is_video = wp_attachment_is('video', $fid);
                            $terms = wp_get_post_terms($fid, 'categorie_fichier');
                            $cat_name = !empty($terms) ? $terms[0]->name : 'Inconnu';
                            $del_url = wp_nonce_url(admin_url('admin.php?page=intranet-docs&action=delete_item&item_id=' . $fid), 'delete_item_' . $fid); ?>
                            <tr>
                                <td style="padding: 10px 0 10px 10px;">
                                    <input type="checkbox" name="bulk_delete_ids[]" value="<?php echo $fid; ?>" class="doc-checkbox">
                                </td>
                                <td><span class="badge"
                                        style="background:#f1f5f9; padding:3px 6px; border-radius:4px; font-size:11px;"><?php echo esc_html($cat_name); ?></span>
                                </td>
                                <td><span class="badge"
                                        style="background:#e2e8f0; padding:3px 6px; border-radius:4px; font-size:11px; font-weight:bold;"><?php echo $is_video ? '🎥 Vidéo' : '📄 Doc'; ?></span>
                                </td>
                                <td><strong><?php the_title(); ?></strong></td>
                                <td><?php echo get_the_date('d/m/Y à H:i'); ?></td>
                                <td>
                                    <a href="<?php echo wp_get_attachment_url($fid); ?>" target="_blank"
                                        class="button button-small">Ouvrir</a>
                                    <a href="<?php echo $del_url; ?>" class="button button-small"
                                        style="color: #b32d2e; border-color: #b32d2e;"
                                        onclick="return confirm('Supprimer définitivement ?');">Supprimer</a>
                                </td>
                            </tr>
                        <?php endwhile;
                        wp_reset_postdata();
                    else: ?>
                        <tr>
                            <td colspan="6">Aucun document disponible.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var selectAllCheckbox = document.getElementById('cb-select-all-main');
        var itemCheckboxes = document.querySelectorAll('.doc-checkbox');

        if(selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                itemCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = selectAllCheckbox.checked;
                });
            });
        }
    });
    </script>
    <?php
}

/* --------------------------------------------------------------------------
   7. RENDU PAGE : FEUILLE DE ROUTE
   -------------------------------------------------------------------------- */
function intranet_render_roadmap_page()
{
    $query = new WP_Query(array(
        'post_type' => 'intranet_roadmap',
        'posts_per_page' => -1,
        'meta_key' => '_roadmap_start_date',
        'orderby' => 'meta_value',
        'order' => 'ASC'
    ));

    $is_edit = false;
    $edit_id = 0;
    $edit_title = '';
    $edit_desc = '';
    $edit_start = '';
    $edit_end = '';
    $edit_status = 'auto';

    if (isset($_GET['action']) && $_GET['action'] === 'edit_item' && isset($_GET['item_id'])) {
        $edit_id = intval($_GET['item_id']);
        $edit_post = get_post($edit_id);

        if ($edit_post && $edit_post->post_type === 'intranet_roadmap') {
            $is_edit = true;
            $edit_title = $edit_post->post_title;
            $edit_desc = $edit_post->post_content;
            $edit_start = get_post_meta($edit_id, '_roadmap_start_date', true);
            $edit_end = get_post_meta($edit_id, '_roadmap_end_date', true);
            $edit_status = get_post_meta($edit_id, '_roadmap_status', true);
            if (empty($edit_status)) {
                $edit_status = 'auto';
            }
        }
    }
    ?>
    <div class="wrap">
        <h1>📈 Service Informatique — Feuille de Route & Évolutions</h1>
        <?php intranet_display_admin_status_notices(); ?>

        <div class="card" style="max-width: 600px; margin-top: 20px; padding: 20px;">
            <h2><?php echo $is_edit ? '⚡ Modifier l\'événement : ' . esc_html($edit_title) : 'Planifier un nouvel événement ou projet informatique'; ?></h2>

            <form method="post">
                <?php wp_nonce_field('roadmap_add_action', 'roadmap_add_nonce'); ?>

                <input type="hidden" name="roadmap_item_id" value="<?php echo esc_attr($edit_id); ?>" />

                <p>
                    <label><strong>Nom de la fonctionnalité / Projet :</strong></label><br>
                    <div class="roadmap-autocomplete-wrapper" style="position: relative;">
                        <input type="text" id="roadmap_title" name="roadmap_title" class="regular-text" required autocomplete="off"
                            value="<?php echo esc_attr($edit_title); ?>" style="width:100%; margin-top:5px;" />
                    </div>
                </p>

                <p style="display: flex; gap: 15px;">
                    <span style="flex: 1;">
                        <label><strong>Date de début :</strong></label><br>
                        <input type="date" name="roadmap_start_date" required value="<?php echo esc_attr($edit_start); ?>"
                            style="margin-top:5px; width: 100%;" />
                    </span>
                    <span style="flex: 1;">
                        <label><strong>Date de fin :</strong></label><br>
                        <input type="date" name="roadmap_end_date" required value="<?php echo esc_attr($edit_end); ?>"
                            style="margin-top:5px; width: 100%;" />
                    </span>
                </p>

                <p>
                    <label><strong>Statut de l'événement :</strong></label><br>
                    <select name="roadmap_status" style="width:100%; margin-top:5px; height: 32px;">
                        <option value="auto" <?php selected($edit_status, 'auto'); ?>>⚙️ Calcul automatique (via dates)</option>
                        <option value="current" <?php selected($edit_status, 'current'); ?>>🟠 En cours (Forcé)</option>
                        <option value="future" <?php selected($edit_status, 'future'); ?>>🔵 Planifié (Forcé)</option>
                        <option value="past" <?php selected($edit_status, 'past'); ?>>🟢 Déployé / Terminé (Forcé)</option>
                    </select>
                </p>

                <p>
                    <label><strong>Description / Notes techniques :</strong></label><br>
                    <textarea name="roadmap_desc" rows="4"
                        style="width:100%; margin-top:5px;"><?php echo esc_textarea($edit_desc); ?></textarea>
                </p>

                <p>
                    <input type="submit" name="submit_roadmap_item" class="button button-primary button-large"
                        value="<?php echo $is_edit ? 'Enregistrer les modifications' : 'Ajouter à la Feuille de Route'; ?>" />

                    <?php if ($is_edit): ?>
                        <a href="admin.php?page=intranet-roadmap" class="button button-large"
                            style="margin-left: 5px;">Annuler</a>
                    <?php endif; ?>
                </p>
            </form>
        </div>

        <h2 style="margin-top: 40px;">Calendrier des déploiements prévus</h2>
        <table class="wp-list-table widefat fixed striped" style="max-width: 1000px;">
            <thead>
                <tr>
                    <th style="width:160px;">Statut</th>
                    <th style="width:180px;">Période</th>
                    <th>Implémentation</th>
                    <th>Notes techniques</th>
                    <th style="width:110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query->have_posts()):
                    while ($query->have_posts()):
                        $query->the_post();
                        $rid = get_the_ID();
                        $start_date = get_post_meta($rid, '_roadmap_start_date', true);
                        $end_date = get_post_meta($rid, '_roadmap_end_date', true);
                        $manual_status = get_post_meta($rid, '_roadmap_status', true);

                        $start_ts = $start_date ? strtotime($start_date) : 0;
                        $end_ts = $end_date ? strtotime($end_date) : 0;
                        $today_ts = strtotime(current_time('Y-m-d'));

                        if (!empty($manual_status) && $manual_status !== 'auto') {
                            if ($manual_status === 'past') {
                                $status_style = 'background:#d1fae5; color:#065f46;';
                                $status_text = '✅ Déployé (M)';
                            } elseif ($manual_status === 'current') {
                                $status_style = 'background:#fef3c7; color:#92400e;';
                                $status_text = '⚡ En cours (M)';
                            } else {
                                $status_style = 'background:#dbeafe; color:#1e40af;';
                                $status_text = '⏳ Planifié (M)';
                            }
                        } else {
                            if ($today_ts > $end_ts) {
                                $status_style = 'background:#d1fae5; color:#065f46;';
                                $status_text = '✅ Déployé';
                            } elseif ($today_ts >= $start_ts && $today_ts <= $end_ts) {
                                $status_style = 'background:#fef3c7; color:#92400e;';
                                $status_text = '⚡ En cours';
                            } else {
                                $status_style = 'background:#dbeafe; color:#1e40af;';
                                $status_text = '⏳ Planifié';
                            }
                        }

                        $formatted_start = $start_date ? date_i18n('d/m/Y', $start_ts) : 'Non définie';
                        $formatted_end = $end_date ? date_i18n('d/m/Y', $end_ts) : 'Non définie';
                        $del_url = wp_nonce_url(admin_url('admin.php?page=intranet-roadmap&action=delete_item&item_id=' . $rid), 'delete_item_' . $rid); ?>
                        <tr>
                            <td>
                                <span
                                    style="padding:4px 8px; border-radius:12px; font-size:11px; font-weight:bold; <?php echo esc_attr($status_style); ?>">
                                    <?php echo esc_html($status_text); ?>
                                </span>
                            </td>
                            <td>
                                <div><strong>Du :</strong> <?php echo esc_html($formatted_start); ?></div>
                                <div><strong>Au :</strong> <?php echo esc_html($formatted_end); ?></div>
                            </td>
                            <td><img style="display:none;" src="" onerror="this.closest('tr').style.backgroundColor='#f8fafc'; this.remove();"/><strong style="color:#4f46e5;"><?php the_title(); ?></strong></td>
                            <td>
                                <span class="description">
                                    <?php echo get_the_content() ? nl2br(esc_html(get_the_content())) : '<em>Aucune note.</em>'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=intranet-roadmap&action=edit_item&item_id=' . $rid); ?>"
                                    class="button button-small button-primary"
                                    style="background:#2563eb; border-color:#2563eb; display:block; text-align:center; margin-bottom:5px;">Modifier</a>

                                <a href="<?php echo $del_url; ?>" class="button button-small"
                                    style="color: #b32d2e; border-color: #b32d2e; display:block; text-align:center;"
                                    onclick="return confirm('Retirer de la feuille de route ?');">Supprimer</a>
                            </td>
                        </tr>
                    <?php endwhile;
                    wp_reset_postdata();
                else: ?>
                    <tr>
                        <td colspan="5">Aucun projet planifié.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/* --------------------------------------------------------------------------
   8. AJOUT NOUVEAU : ENGIN D'AUTOCOMPLÉTION DES TITRES (AJAX & SCRIPTS JAVASCRIPT)
   -------------------------------------------------------------------------- */

/**
 * Route AJAX WordPress pour chercher les noms d'événements existants uniques
 */
add_action('wp_ajax_intranet_roadmap_title_search', 'intranet_roadmap_title_search_callback');
function intranet_roadmap_title_search_callback() {
    $search = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
    
    if ( strlen($search) < 2 ) {
        wp_send_json_success([]);
    }

    $query = new WP_Query(array(
        'post_type'      => 'intranet_roadmap',
        'posts_per_page' => 15,
        's'              => $search,
        'post_status'    => array('publish', 'draft', 'pending', 'future')
    ));

    $suggestions = [];
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $suggestions[] = trim(get_the_title());
        }
    }
    wp_reset_postdata();

    // Isolation des noms uniques pour éviter les redondances dans la liste déroulante
    $suggestions = array_unique($suggestions);
    
    wp_send_json_success(array_values($suggestions));
}

/**
 * Injection CSS et JS à la fin de la page d'administration Feuille de Route
 */
add_action('admin_footer', 'intranet_roadmap_autocomplete_footer_assets');
function intranet_roadmap_autocomplete_footer_assets() {
    // Exécution ciblée uniquement sur notre page d'administration sur-mesure
    if ( ! isset($_GET['page']) || $_GET['page'] !== 'intranet-roadmap' ) {
        return;
    }
    ?>
    <style>
        .roadmap-autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-top: none;
            border-radius: 0 0 6px 6px;
            max-height: 220px;
            overflow-y: auto;
            z-index: 9999;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            margin: 0;
            padding: 0;
        }
        .roadmap-suggestion-item {
            padding: 10px 14px;
            cursor: pointer;
            font-size: 13px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .roadmap-suggestion-item:last-child {
            border-bottom: none;
        }
        .roadmap-suggestion-item:hover {
            background: #f1f5f9;
            color: #4f46e5;
            font-weight: 600;
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const inputField = document.getElementById('roadmap_title');
        if (!inputField) return;

        const wrapper = inputField.closest('.roadmap-autocomplete-wrapper');
        
        // Création dynamique de la zone d'affichage des résultats sous l'input
        let suggestionBox = document.createElement('div');
        suggestionBox.className = 'roadmap-autocomplete-suggestions';
        suggestionBox.style.display = 'none';
        wrapper.appendChild(suggestionBox);

        let searchTimeout;

        inputField.addEventListener('input', function() {
            let value = inputField.value.trim();

            clearTimeout(searchTimeout);
            if (value.length < 2) {
                suggestionBox.style.display = 'none';
                return;
            }

            // Temporisation (Debounce) pour ménager les requêtes SQL du serveur
            searchTimeout = setTimeout(function() {
                let formData = new FormData();
                formData.append('action', 'intranet_roadmap_title_search');
                formData.append('term', value);

                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(res => {
                    if (res.success && res.data.length > 0) {
                        suggestionBox.innerHTML = '';
                        
                        res.data.forEach(function(title) {
                            let item = document.createElement('div');
                            item.className = 'roadmap-suggestion-item';
                            item.textContent = title;
                            
                            // Sélection de la suggestion au clic
                            item.addEventListener('click', function() {
                                inputField.value = title;
                                suggestionBox.style.display = 'none';
                            });
                            suggestionBox.appendChild(item);
                        });

                        suggestionBox.style.display = 'block';
                    } else {
                        suggestionBox.style.display = 'none';
                    }
                })
                .catch(() => {
                    suggestionBox.style.display = 'none';
                });
            }, 250);
        });

        // Fermeture automatique de la boîte de suggestion en cas de clic à l'extérieur
        document.addEventListener('click', function(e) {
            if (!wrapper.contains(e.target)) {
                suggestionBox.style.display = 'none';
            }
        });
    });
    </script>
    <?php
}