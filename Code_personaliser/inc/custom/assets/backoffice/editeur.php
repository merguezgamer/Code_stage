<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================================
 * GESTION DE L'ESPACE ÉDITEUR (RESTRICTIONS, HUB ET PANNEAU DE MODÉRATION)
 * ==========================================================================
 */

/* --------------------------------------------------------------------------
   1. RETIRER LES CAPACITÉS D'ÉDITION DE PAGES AUX ÉDITEURS
   -------------------------------------------------------------------------- */
add_action('admin_init', 'intranet_remove_page_capabilities');
function intranet_remove_page_capabilities()
{
    $role = get_role('editor');
    if ($role) {
        $caps = ['edit_pages', 'edit_others_pages', 'publish_pages', 'read_private_pages', 'edit_private_pages', 'delete_pages'];
        foreach ($caps as $cap) {
            $role->remove_cap($cap);
        }
    }
}

/* --------------------------------------------------------------------------
   2. NETTOYAGE DU MENU LATÉRAL POUR LES ÉDITEURS
   -------------------------------------------------------------------------- */
add_action('admin_menu', 'intranet_restrict_editor_access', 999);
function intranet_restrict_editor_access()
{
    if (!current_user_can('administrator') && current_user_can('editor')) {
        remove_menu_page('edit.php?post_type=page');    // Pages
        remove_menu_page('edit-comments.php');          // Commentaires
        remove_menu_page('tools.php');                  // Outils
        remove_menu_page('options-general.php');        // Réglages
        remove_menu_page('themes.php');                 // Apparence
        remove_menu_page('plugins.php');                // Extensions
        remove_menu_page('users.php');                  // Utilisateurs
        remove_menu_page('edit.php');                   // Articles natifs

        // Nettoyage des anciens sous-menus d'annonces devenus obsolètes
        remove_submenu_page('edit.php?post_type=annonce', 'edit.php?post_status=pending&post_type=annonce');
        remove_submenu_page('edit.php?post_type=annonce', 'edit.php?post_status=publish&post_type=annonce');
        remove_submenu_page('edit.php?post_type=annonce', 'edit.php?post_status=archive&post_type=annonce');
    }
}

/* --------------------------------------------------------------------------
   3. BULLES DE NOTIFICATION SUR LES MENUS PRINCIPAUX (IDÉES & ANNONCES)
   -------------------------------------------------------------------------- */
add_action('admin_menu', 'intranet_add_menu_pending_badges', 9999);
function intranet_add_menu_pending_badges()
{
    global $menu;

    // 1. Bulle pour les Idées en attente
    $ideas_count = wp_count_posts('idee')->pending;
    if ($ideas_count > 0) {
        foreach ($menu as $key => $item) {
            if ($item[2] === 'edit.php?post_type=idee') {
                $menu[$key][0] .= sprintf(' <span class="update-plugins count-%1$d"><span class="pending-count">%1$d</span></span>', $ideas_count);
                break;
            }
        }
    }

    // 2. Bulle pour les Annonces en attente
    $annonces_count = wp_count_posts('annonce')->pending;
    if ($annonces_count > 0) {
        foreach ($menu as $key => $item) {
            if ($item[2] === 'edit.php?post_type=annonce') {
                $menu[$key][0] .= sprintf(' <span class="update-plugins count-%1$d"><span class="pending-count">%1$d</span></span>', $annonces_count);
                break;
            }
        }
    }
}

/* --------------------------------------------------------------------------
   4. MODÉRATION DES IDÉES (IDEE) : COLONNES, ACTIONS & TIR GROUPÉ
   -------------------------------------------------------------------------- */

// Personnalisation des colonnes
add_filter('manage_idee_posts_columns', 'intranet_set_custom_idee_columns');
function intranet_set_custom_idee_columns($columns)
{
    $new_columns = [];
    foreach ($columns as $key => $value) {
        if ($key === 'date') {
            $new_columns['idee_status_action'] = __('Statut & Actions', 'astra');
        }
        $new_columns[$key] = $value;
    }
    return $new_columns;
}

// Rendu des boutons et badges
add_action('manage_idee_posts_custom_column', 'intranet_custom_idee_column_content', 10, 2);
function intranet_custom_idee_column_content($column, $post_id)
{
    if ('idee_status_action' !== $column)
        return;

    $status = get_post_status($post_id);

    switch ($status) {
        case 'pending':
            echo '<span class="badge-intranet badge-pending">⏳ En attente</span>';
            break;
        case 'publish':
            echo '<span class="badge-intranet badge-active">✅ Active</span>';
            break;
        case 'archive':
            echo '<span class="badge-intranet badge-archive">🗄️ Archivée</span>';
            break;
        default:
            echo '<span class="badge-intranet">' . esc_html($status) . '</span>';
            break;
    }

    echo '<div class="intranet-actions-inline-wrapper" style="margin-top: 8px;">';
    if (current_user_can('edit_post', $post_id)) {
        if (in_array($status, ['pending', 'archive'])) {
            $pub_url = wp_nonce_url(admin_url('admin-post.php?action=intranet_change_idee_status&post_id=' . $post_id . '&status=publish'), 'change_status_nonce_' . $post_id);
            echo '<a href="' . esc_url($pub_url) . '" class="button button-small button-primary" style="background:#2271b1; border-color:#2271b1; margin-right:5px;">🚀 Approuver</a>';
        }
        if (in_array($status, ['publish', 'pending'])) {
            $arc_url = wp_nonce_url(admin_url('admin-post.php?action=intranet_change_idee_status&post_id=' . $post_id . '&status=archive'), 'change_status_nonce_' . $post_id);
            echo '<a href="' . esc_url($arc_url) . '" class="button button-small" style="color:#bc0b0b; border-color:#bc0b0b;">🗄️ Archiver</a>';
        }
    }
    echo '</div>';
}

// Traitement du changement de statut unitaire
add_action('admin_post_intranet_change_idee_status', 'intranet_handle_change_idee_status');
function intranet_handle_change_idee_status()
{
    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
    $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';

    if (!$post_id || !in_array($status, ['archive', 'publish'])) {
        wp_die(__('Données invalides.', 'astra'));
    }
    if (!current_user_can('edit_post', $post_id) || !isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'change_status_nonce_' . $post_id)) {
        wp_die(__('Échec de la vérification de sécurité.', 'astra'));
    }

    wp_update_post(['ID' => $post_id, 'post_status' => $status]);
    wp_redirect(wp_get_referer() ? wp_get_referer() : admin_url('edit.php?post_type=idee'));
    exit;
}

// Déclaration des actions groupées
add_filter('bulk_actions-edit-idee', 'intranet_register_idee_bulk_actions');
function intranet_register_idee_bulk_actions($bulk_actions)
{
    $bulk_actions['intranet_bulk_publish'] = __('🚀 Approuver & Publier', 'astra');
    $bulk_actions['intranet_bulk_archive'] = __('🗄️ Archiver', 'astra');
    return $bulk_actions;
}

// Exécution du traitement groupé
add_filter('handle_bulk_actions-edit-idee', 'intranet_handle_idee_bulk_actions', 10, 3);
function intranet_handle_idee_bulk_actions($redirect_to, $action, $post_ids)
{
    if (!in_array($action, ['intranet_bulk_publish', 'intranet_bulk_archive'])) {
        return $redirect_to;
    }

    $new_status = ($action === 'intranet_bulk_publish') ? 'publish' : 'archive';
    foreach ($post_ids as $post_id) {
        if (current_user_can('edit_post', $post_id)) {
            wp_update_post(['ID' => $post_id, 'post_status' => $new_status]);
        }
    }
    return add_query_arg('processed_ideasCount', count($post_ids), $redirect_to);
}

/* --------------------------------------------------------------------------
   5. MODÉRATION DES ANNONCES (ANNONCE) : COLONNES, ACTIONS & TIR GROUPÉ
   -------------------------------------------------------------------------- */

// Personnalisation des colonnes
add_filter('manage_annonce_posts_columns', 'intranet_set_custom_annonce_columns');
function intranet_set_custom_annonce_columns($columns)
{
    $new_columns = [];
    foreach ($columns as $key => $value) {
        if ($key === 'date') {
            $new_columns['annonce_status_action'] = __('Statut & Actions', 'astra');
        }
        $new_columns[$key] = $value;
    }
    return $new_columns;
}

// Rendu des boutons et badges
add_action('manage_annonce_posts_custom_column', 'intranet_custom_annonce_column_content', 10, 2);
function intranet_custom_annonce_column_content($column, $post_id)
{
    if ('annonce_status_action' !== $column)
        return;

    $status = get_post_status($post_id);

    switch ($status) {
        case 'pending':
            echo '<span class="badge-intranet badge-pending">⏳ En attente</span>';
            break;
        case 'publish':
            echo '<span class="badge-intranet badge-active">🟢 En cours</span>';
            break;
        case 'archive':
            echo '<span class="badge-intranet badge-archive">🗄️ Archivée</span>';
            break;
        default:
            echo '<span class="badge-intranet">' . esc_html($status) . '</span>';
            break;
    }

    echo '<div class="intranet-actions-inline-wrapper" style="margin-top: 8px;">';
    if (current_user_can('edit_post', $post_id)) {
        if (in_array($status, ['pending', 'archive'])) {
            $pub_url = wp_nonce_url(admin_url('admin-post.php?action=intranet_change_annonce_status&post_id=' . $post_id . '&status=publish'), 'change_status_nonce_' . $post_id);
            echo '<a href="' . esc_url($pub_url) . '" class="button button-small button-primary" style="background:#2271b1; border-color:#2271b1; margin-right:5px;">🚀 Approuver</a>';
        }
        if (in_array($status, ['publish', 'pending'])) {
            $arc_url = wp_nonce_url(admin_url('admin-post.php?action=intranet_change_annonce_status&post_id=' . $post_id . '&status=archive'), 'change_status_nonce_' . $post_id);
            echo '<a href="' . esc_url($arc_url) . '" class="button button-small" style="color:#bc0b0b; border-color:#bc0b0b;">🗄️ Archiver</a>';
        }
    }
    echo '</div>';
}

// Traitement du changement de statut unitaire
add_action('admin_post_intranet_change_annonce_status', 'intranet_handle_change_annonce_status');
function intranet_handle_change_annonce_status()
{
    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
    $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';

    if (!$post_id || !in_array($status, ['archive', 'publish'])) {
        wp_die(__('Données invalides.', 'astra'));
    }
    if (!current_user_can('edit_post', $post_id) || !isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'change_status_nonce_' . $post_id)) {
        wp_die(__('Échec de la vérification de sécurité.', 'astra'));
    }

    wp_update_post(['ID' => $post_id, 'post_status' => $status]);
    wp_redirect(wp_get_referer() ? wp_get_referer() : admin_url('edit.php?post_type=annonce'));
    exit;
}

// Déclaration des actions groupées
add_filter('bulk_actions-edit-annonce', 'intranet_register_annonce_bulk_actions');
function intranet_register_annonce_bulk_actions($bulk_actions)
{
    $bulk_actions['intranet_bulk_annonce_publish'] = __('🚀 Approuver & Publier', 'astra');
    $bulk_actions['intranet_bulk_annonce_archive'] = __('🗄️ Archiver', 'astra');
    return $bulk_actions;
}

// Exécution du traitement groupé
add_filter('handle_bulk_actions-edit-annonce', 'intranet_handle_annonce_bulk_actions', 10, 3);
function intranet_handle_annonce_bulk_actions($redirect_to, $action, $post_ids)
{
    if (!in_array($action, ['intranet_bulk_annonce_publish', 'intranet_bulk_annonce_archive'])) {
        return $redirect_to;
    }

    $new_status = ($action === 'intranet_bulk_annonce_publish') ? 'publish' : 'archive';
    foreach ($post_ids as $post_id) {
        if (current_user_can('edit_post', $post_id)) {
            wp_update_post(['ID' => $post_id, 'post_status' => $new_status]);
        }
    }
    return add_query_arg('processed_annoncesCount', count($post_ids), $redirect_to);
}

/* --------------------------------------------------------------------------
   6. TABLEAU DE BORD (SUPPRESSION DES DEFAUTS + HUB ÉDITEUR)
   -------------------------------------------------------------------------- */
add_action('wp_dashboard_setup', 'intranet_custom_dashboard_setup');
function intranet_custom_dashboard_setup()
{
    if (!current_user_can('administrator') && current_user_can('editor')) {
        remove_meta_box('dashboard_right_now', 'dashboard', 'normal');
        remove_meta_box('dashboard_activity', 'dashboard', 'normal');
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
        remove_meta_box('dashboard_primary', 'dashboard', 'side');
        remove_meta_box('dashboard_site_health', 'dashboard', 'normal');

        wp_add_dashboard_widget('custom_hub_widget', 'Espace Éditeur - Gestion du contenu', 'intranet_render_custom_hub_widget');
    }
}

function intranet_render_custom_hub_widget()
{
    ?>
    <style>
        #custom_hub_widget {
            width: 100% !important;
            margin-right: 0 !important;
        }

        #dashboard-widgets .postbox-container {
            width: 100% !important;
        }

        #dashboard-widgets-wrap #dashboard-widgets {
            display: block !important;
        }

        #custom_hub_widget .postbox-header,
        #custom_hub_widget .handle-actions {
            display: none !important;
        }

        #custom_hub_widget .inside {
            padding: 0 !important;
            margin-top: 0 !important;
        }

        .hub-grid-main {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            padding: 15px 0;
        }

        @media (min-width: 600px) {
            .hub-grid-main {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1100px) {
            .hub-grid-main {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .hub-card-main {
            background: #fff;
            padding: 30px 25px;
            border-radius: 8px;
            border: 1px solid #c3c4c7;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            text-decoration: none;
            display: flex;
            flex-direction: column;
            color: #333;
            transition: all 0.2s ease-in-out;
            margin: 5px;
        }

        .hub-card-main:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.08);
            border-color: #2271b1;
        }

        .hub-card-main h3 {
            margin: 0 0 12px 0;
            color: #2271b1;
            font-size: 20px;
            font-weight: 600;
        }

        .hub-card-main p {
            margin: 0;
            color: #646970;
            font-size: 14px;
            line-height: 1.5;
        }
    </style>

    <div class="hub-grid-main">
        <a href="edit.php?post_type=news_interne" class="hub-card-main">
            <h3>📢 News Internes</h3>
            <p>Ajouter ou modifier les actualités de la commune.</p>
        </a>
        <a href="edit.php?post_type=annonce" class="hub-card-main">
            <h3>💬 Petites Annonces</h3>
            <p>Valider, en cours, ou archiver les annonces de l'intranet.</p>
        </a>
        <a href="edit.php?post_type=idee" class="hub-card-main">
            <h3>💡 Boîte à idées</h3>
            <p>Consulter ou gérer les suggestions des utilisateurs.</p>
        </a>
        <a href="upload.php" class="hub-card-main">
            <h3>🖼️ Bibliothèque</h3>
            <p>Gérer les images, PDF et documents du site.</p>
        </a>
        <a href="edit.php?post_type=cantine" class="hub-card-main">
            <h3>🍴 Cantine</h3>
            <p>Gérer le menu de la cantine.</p>
        </a>
        <a href="edit.php?post_type=journal_interne" class="hub-card-main">
            <h3>📰 Journal Interne</h3>
            <p>Gérer le journal interne.</p>
        </a>
    </div>
    <?php
}

/* --------------------------------------------------------------------------
   7. REDIRECTION AUTOMATIQUE À LA CONNEXION VERS LE HUB
   -------------------------------------------------------------------------- */
add_filter('login_redirect', 'intranet_redirect_editor_to_hub', 10, 3);
function intranet_redirect_editor_to_hub($redirect_to, $request, $user)
{
    if (isset($user->roles) && is_array($user->roles) && in_array('editor', $user->roles)) {
        return admin_url('index.php');
    }
    return $redirect_to;
}

/* --------------------------------------------------------------------------
   8. HOOK GLOBAL DE CENTRALISATION DES STYLES CSS DU BACKOFFICE
   -------------------------------------------------------------------------- */
add_action('admin_head', 'intranet_global_moderation_styles');
function intranet_global_moderation_styles()
{
    global $post_type;
    if (!in_array($post_type, ['idee', 'annonce'])) {
        return;
    }
    ?>
    <style>
        .badge-intranet {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 11px;
            text-align: center;
        }

        .badge-pending {
            background-color: #fef3c7;
            color: #d97706;
            border: 1px solid #fcd34d;
        }

        .badge-active {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .badge-archive {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        /* Masque proprement les anciens liens d'action natifs textuels au survol */
        .row-actions {
            display: none !important;
        }
    </style>
    <?php
}