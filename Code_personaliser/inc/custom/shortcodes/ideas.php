<?php
/**
 * Custom Post Type, Shortcode et Ajax : Boîte à Idées (ideas)
 * Adapté spécifiquement pour le thème Astra
 *
 * @package child-astra
 */

if (!defined('ABSPATH'))
    exit;

/* ==========================================================================
   1. ENREGISTREMENT DU CPT ET STATUTS
   ========================================================================== */
add_action('init', 'intranet_register_idea_post_type');
function intranet_register_idea_post_type()
{
    register_post_type('idee', [
        'labels' => [
            'name' => __('Idées', 'astra'),
            'singular_name' => __('Idée', 'astra'),
            'menu_name' => __('Boîte à idées', 'astra'),
            'add_new_item' => __('Ajouter une idée', 'astra'),
        ],
        'public' => true,
        'has_archive' => false,
        'show_in_rest' => true,
        'supports' => ['title', 'editor', 'author'],
        'menu_icon' => 'dashicons-lightbulb',
    ]);

    register_post_status('archive', [
        'label' => __('Archivé', 'astra'),
        'public' => false,
        'internal' => true,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Archivé <span class="count">(%s)</span>', 'Archivés <span class="count">(%s)</span>', 'astra'),
    ]);
}

/* ==========================================================================
   2. SHORTCODE [boite_idees] : LA GRILLE (FRONT-END AVEC SÉCURITÉ ADMIN)
   ========================================================================== */
add_shortcode('boite_idees', 'intranet_boite_idees_shortcode');
function intranet_boite_idees_shortcode()
{
    wp_enqueue_style('intranet-ideas-css', get_stylesheet_directory_uri() . '/inc/custom/assets/css/ideas.css', [], '1.0');
    wp_enqueue_script('intranet-ideas-js', get_stylesheet_directory_uri() . '/inc/custom/assets/js/ideas.js', [], '1.0', true);
    wp_localize_script('intranet-ideas-js', 'intranetIdeas', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('vote_idee_nonce')
    ]);

    ob_start();
    ?>
    <div class="boite-idees-wrapper">
        <div class="idees-header-actions">
            <h2>✨ <?php esc_html_e('Idées approuvées', 'astra'); ?></h2>
        </div>

        <div class="idees-list-card">
            <?php
            $idees = get_posts([
                'post_type' => 'idee',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'meta_key' => '_idee_score',
                'orderby' => 'meta_value_num',
                'order' => 'DESC',
            ]);
            $current_user_id = get_current_user_id();

            if (!empty($idees)) {
                echo '<div class="idees-grid">';
                foreach ($idees as $idee) {

                    $author = get_the_author_meta('display_name', $idee->post_author);
                    $date = get_the_date('d M Y', $idee->ID);
                    $score = (int) get_post_meta($idee->ID, '_idee_score', true);
                    $upvoters = get_post_meta($idee->ID, '_idee_upvoters', true) ?: [];
                    $downvoters = get_post_meta($idee->ID, '_idee_downvoters', true) ?: [];

                    $has_upvoted = in_array($current_user_id, $upvoters);
                    $has_downvoted = in_array($current_user_id, $downvoters);
                    ?>
                    <div class="idee-item">
                        <div class="idee-vote-container" data-post-id="<?php echo esc_attr($idee->ID); ?>">
                            <button class="vote-btn upvote <?php echo $has_upvoted ? 'active' : ''; ?>">▲</button>
                            <span class="vote-score"><?php echo esc_html($score); ?></span>
                            <button class="vote-btn downvote <?php echo $has_downvoted ? 'active' : ''; ?>">▼</button>
                        </div>
                        <div class="idee-content-wrapper">
                            <div class="idee-header">
                                <h3><?php echo esc_html($idee->post_title); ?></h3>
                                <span class="idee-date"><?php echo esc_html($date); ?></span>
                            </div>
                            <div class="idee-content">
                                <?php echo wp_kses_post(wp_trim_words($idee->post_content, 30)); ?>
                            </div>

                            <div class="idee-footer"
                                style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px solid #f0f0f0; padding-top: 10px;">
                                <span class="idee-author" style="font-size: 13px; color: #64748b;">
                                    <?php echo esc_html__('Par ', 'astra') . esc_html($author); ?>
                                </span>

                                <?php
                                // STRICT SÉCURITÉ : Seuls les utilisateurs ayant accès aux réglages (Admins / Super-Admins) voient le bouton
                                if (current_user_can('manage_options')):
                                    $archive_url = wp_nonce_url(
                                        admin_url('admin-post.php?action=intranet_change_idee_status&post_id=' . $idee->ID . '&status=archive'),
                                        'change_status_nonce_' . $idee->ID
                                    );
                                    ?>
                                    <a href="<?php echo esc_url($archive_url); ?>" class="btn-archive-inline"
                                        style="background: #ef4444; color: #ffffff !important; padding: 4px 10px; border-radius: 4px; text-decoration: none !important; font-size: 11px; font-weight: bold; transition: background 0.2s;"
                                        onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'"
                                        onclick="return confirm('Voulez-vous vraiment archiver cette idée depuis la liste front-end ?');">
                                        📁 Archiver
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php
                }
                echo '</div>';
            } else {
                echo '<p class="no-idees">' . esc_html__('Aucune idée publiée pour le moment.', 'astra') . '</p>';
            }
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ==========================================================================
   3. INJECTION DE LA MODALE DANS LE FOOTER
   ========================================================================== */
add_action('wp_footer', 'intranet_render_idea_modal');
function intranet_render_idea_modal()
{
    global $post;

    if (!$post || !has_shortcode($post->post_content, 'side_menu')) {
        return;
    }
    ?>
    <div id="ideeModal" class="idee-modal-overlay">
    <div class="idee-modal-content idee-form-card">

        <span id="closeIdeeModalBtn" class="idee-modal-close" aria-label="<?php esc_attr_e('Fermer la boîte de dialogue', 'astra'); ?>">&times;</span>

        <div class="idee-form-layout">

            <!-- BLOC CHARTE / RÈGLEMENT (À gauche sur PC) -->
            <aside class="idee-rules-sidebar">
                <h3>💡 <?php esc_html_e('Charte des idées', 'astra'); ?></h3>
                <ul class="rules-list">
                    <li>
                        <strong><?php esc_html_e('Intérêt collectif :', 'astra'); ?></strong>
                        <?php esc_html_e('Proposez des idées bénéfiques à la collectivité ou à l\'amélioration du travail au quotidien.', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Démarche constructive :', 'astra'); ?></strong>
                        <?php esc_html_e('Privilégiez les suggestions réalistes et orientées vers des solutions concrètes.', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Respect & Courtoisie :', 'astra'); ?></strong>
                        <?php esc_html_e('Les remarques individuelles ou les griefs ne seront pas publiés via ce canal.', 'astra'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('Validation :', 'astra'); ?></strong>
                        <?php esc_html_e('Chaque proposition est relue par l\'équipe avant sa mise en ligne.', 'astra'); ?>
                    </li>
                </ul>
            </aside>

            <!-- BLOC FORMULAIRE (À droite sur PC) -->
            <div class="idee-form-main">
                <h2><?php esc_html_e('Proposez une idée', 'astra'); ?></h2>

                <p class="idee-form-description">
                    <?php esc_html_e('Votre idée sera soumise à validation avant publication.', 'astra'); ?>
                </p>

                <form id="boiteIdeesForm">
                    <?php wp_nonce_field('boite_idees_nonce', 'nonce_form'); ?>
                    <input type="hidden" name="action" value="create_idee">

                    <div class="form-group">
                        <label for="ideeTitle">
                            <?php esc_html_e('Titre de votre idée *', 'astra'); ?>
                        </label>
                        <input type="text" id="ideeTitle" name="titre" required maxlength="100"
                            placeholder="<?php esc_attr_e('Ex: Améliorer la communication interne', 'astra'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="ideeDescription">
                            <?php esc_html_e('Description *', 'astra'); ?>
                        </label>
                        <textarea id="ideeDescription" name="description" rows="5" required maxlength="1000"
                            placeholder="<?php esc_attr_e('Décrivez votre idée en détail...', 'astra'); ?>"></textarea>
                    </div>

                    <button type="submit" class="idee-submit-btn">
                        <?php esc_html_e('Envoyer mon idée', 'astra'); ?>
                    </button>
                </form>

                <div class="form-message" id="formMessage-ideas"></div>
            </div>

        </div>

    </div>
</div>
    <?php
}

/* ==========================================================================
   4. GESTIONNAIRES AJAX (Création & Vote Front-end)
   ========================================================================== */

// --- HOOKS DE CRÉATION D'IDÉE ---
add_action('wp_ajax_create_idee', 'intranet_handle_create_idee');
add_action('wp_ajax_nopriv_create_idee', 'intranet_handle_create_idee'); // AJOUTÉ : Règle l'erreur 400 pour les déconnectés

function intranet_handle_create_idee()
{
    if (!isset($_POST['nonce_form']) || !wp_verify_nonce($_POST['nonce_form'], 'boite_idees_nonce')) {
        wp_send_json_error(['message' => __('Erreur de sécurité.', 'astra')]);
    }

    $titre = isset($_POST['titre']) ? sanitize_text_field($_POST['titre']) : '';
    $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';

    if (empty($titre) || empty($description)) {
        wp_send_json_error(['message' => __('Tous les champs sont obligatoires.', 'astra')]);
    }

    $post_id = wp_insert_post([
        'post_type' => 'idee',
        'post_title' => $titre,
        'post_content' => $description,
        'post_status' => 'pending',
        'post_author' => get_current_user_id() ?: 1, // Si déconnecté, attribue à l'admin ID 1
    ]);

    if (is_wp_error($post_id))
        wp_send_json_error(['message' => __('Erreur lors de la création.', 'astra')]);

    update_post_meta($post_id, '_idee_score', 0);
    wp_send_json_success(__('Idée envoyée ! Elle sera publiée après validation.', 'astra'));
}

// --- HOOKS DE VOTE D'IDÉE ---
add_action('wp_ajax_vote_idee', 'intranet_handle_vote_idee');
add_action('wp_ajax_nopriv_vote_idee', 'intranet_handle_vote_idee');

function intranet_handle_vote_idee()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'vote_idee_nonce')) {
        wp_send_json_error('Erreur de sécurité.');
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $vote_type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
    $user_id = get_current_user_id();
    $client_id = isset($_POST['client_id']) ? sanitize_text_field($_POST['client_id']) : '';

    // Détermine l'identifiant unique du votant (ID user ou ID anonyme basé sur le client_id)
    $voter_id = $user_id ? $user_id : ($client_id ? 'anon_' . $client_id : null);

    if (!$post_id || !$voter_id || !in_array($vote_type, ['up', 'down'])) {
        wp_send_json_error('Données invalides.');
    }

    $upvoters = get_post_meta($post_id, '_idee_upvoters', true) ?: [];
    $downvoters = get_post_meta($post_id, '_idee_downvoters', true) ?: [];

    // CORRIGÉ : Utilisation cohérente de $voter_id à la place de $user_id pour les tableaux
    if ($vote_type === 'up') {
        if (in_array($voter_id, $upvoters)) {
            $upvoters = array_diff($upvoters, [$voter_id]);
        } else {
            $upvoters[] = $voter_id;
            $downvoters = array_diff($downvoters, [$voter_id]);
        }
    } else {
        if (in_array($voter_id, $downvoters)) {
            $downvoters = array_diff($downvoters, [$voter_id]);
        } else {
            $downvoters[] = $voter_id;
            $upvoters = array_diff($upvoters, [$voter_id]);
        }
    }

    update_post_meta($post_id, '_idee_upvoters', $upvoters);
    update_post_meta($post_id, '_idee_downvoters', $downvoters);

    $new_score = count($upvoters) - count($downvoters);
    update_post_meta($post_id, '_idee_score', $new_score);

    wp_send_json_success(['new_score' => $new_score]);
}