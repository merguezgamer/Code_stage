<?php
/**
 * Custom Post Type et Shortcode : Journal Interne (PDF Viewer)
 *
 * Enregistre le CPT "journal_interne", gère la metabox personnalisée pour téléverser
 * un fichier PDF unique et fournit le shortcode d'affichage sous forme de liseuse épurée.
 *
 * @package child-astra
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Sortir si le fichier est appelé directement
}

/* ==========================================================================
   1. ENREGISTREMENT DU CUSTOM POST TYPE "journal_interne"
   ========================================================================== */

add_action( 'init', 'intranet_register_journal_interne_pure' );

/**
 * Enregistre le CPT "journal_interne" dans l'écosystème WordPress.
 */
function intranet_register_journal_interne_pure() {
    register_post_type( 'journal_interne', [
        'labels' => [
            'name'               => __( 'Journaux internes', 'astra' ),
            'singular_name'      => __( 'Journal interne', 'astra' ),
            'add_new_item'       => __( 'Ajouter un nouveau journal', 'astra' ),
            'edit_item'          => __( 'Modifier le journal interne', 'astra' ),
            'all_items'          => __( 'Tous les journaux', 'astra' ),
            'view_item'          => __( 'Voir le journal', 'astra' ),
            'search_items'       => __( 'Rechercher un journal', 'astra' ),
            'not_found'          => __( 'Aucun journal trouvé', 'astra' ),
            'not_found_in_trash' => __( 'Aucun journal trouvé dans la corbeille', 'astra' ),
        ],
        'public'             => true,
        'show_ui'            => true,
        'publicly_queryable' => false,
        'show_in_rest'       => false,
        'menu_position'      => 25,
        'menu_icon'          => 'dashicons-media-document',
        'supports'           => [ 'title' ],
    ] );
}

/* ==========================================================================
   2. SUPPRESSION DES BLOCS ASTRA ET CHAMPS PERSONNALISÉS HÉRITÉS
   ========================================================================== */

add_action( 'add_meta_boxes', 'intranet_remove_unwanted_metaboxes_journal_interne', 999 );

/**
 * Retire les blocs inutiles pour nettoyer l'éditeur du journal interne.
 */
function intranet_remove_unwanted_metaboxes_journal_interne() {
    // Supprime le bloc natif "Champs personnalisés" de WordPress
    remove_meta_box( 'postcustom', 'journal_interne', 'normal' );

    // Supprime les réglages du thème parent Astra
    remove_meta_box( 'astra_settings_meta_box', 'journal_interne', 'normal' );
    remove_meta_box( 'astra_settings_meta_box', 'journal_interne', 'side' );
    remove_meta_box( 'astra_settings_meta_box', 'journal_interne', 'advanced' );
}

/* ==========================================================================
   3. ZONE UNIQUE POUR TÉLÉVERSER LE FICHIER PDF
   ========================================================================== */

add_action( 'add_meta_boxes', 'intranet_journal_interne_add_meta_box' );

/**
 * Déclare la Meta Box dédiée au PDF.
 */
function intranet_journal_interne_add_meta_box() {
    add_meta_box(
        'journal_interne_pdf_box',
        __( 'Document PDF du Journal Interne', 'astra' ),
        'intranet_journal_interne_pdf_box_html',
        'journal_interne',
        'normal',
        'high'
    );
}

/**
 * Rendu HTML de la Meta Box avec le script d'appel de la bibliothèque de médias.
 */
function intranet_journal_interne_pdf_box_html( $post ) {
    $pdf_url = get_post_meta( $post->ID, '_journal_interne_pdf_url', true );
    wp_nonce_field( 'save_journal_interne_pdf', 'journal_interne_pdf_nonce' );
    ?>
    <div style="padding: 10px 0;">
        <input type="text" id="journal_interne_pdf_url" name="journal_interne_pdf_url"
            value="<?php echo esc_url( $pdf_url ); ?>"
            style="width: 75%; max-width: 500px; margin-right: 10px; background: #f0f0f1;" readonly />
        <input type="button" id="journal_interne_pdf_upload_btn" class="button button-primary"
            value="<?php esc_attr_e( 'Choisir ou Charger le PDF', 'astra' ); ?>" />
    </div>

    <script>
        jQuery(document).ready(function ($) {
            $('#journal_interne_pdf_upload_btn').on('click', function (e) {
                e.preventDefault();
                var file_frame = wp.media.frames.file_frame = wp.media({
                    title: '<?php echo esc_js( __( "Sélectionner le PDF du journal interne", "astra" ) ); ?>',
                    button: { text: '<?php echo esc_js( __( "Valider ce fichier", "astra" ) ); ?>' },
                    multiple: false,
                    library: { type: 'application/pdf' }
                });
                file_frame.on('select', function () {
                    var attachment = file_frame.state().get('selection').first().toJSON();
                    $('#journal_interne_pdf_url').val(attachment.url);
                });
                file_frame.open();
            });
        });
    </script>
    <?php
}

// SAUVEGARDE DU LIEN DU PDF
add_action( 'save_post', 'intranet_save_journal_interne_pdf' );

function intranet_save_journal_interne_pdf( $post_id ) {
    if ( ! isset( $_POST['journal_interne_pdf_nonce'] ) || ! wp_verify_nonce( $_POST['journal_interne_pdf_nonce'], 'save_journal_interne_pdf' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( isset( $_POST['journal_interne_pdf_url'] ) ) {
        update_post_meta( $post_id, '_journal_interne_pdf_url', esc_url_raw( $_POST['journal_interne_pdf_url'] ) );
    }
}

// CHARGEMENT DES MEDIAS WP SÉCURISÉ SUR L'ADMIN
add_action( 'admin_enqueue_scripts', 'intranet_journal_interne_admin_scripts' );

function intranet_journal_interne_admin_scripts( $hook ) {
    global $post;
    if ( 'post-new.php' === $hook || 'post.php' === $hook ) {
        if ( isset( $post->post_type ) && 'journal_interne' === $post->post_type ) {
            wp_enqueue_media();
        }
    }
}

/* ==========================================================================
   4. RENDU DU SHORTCODE D'AFFICHAGE : [afficher_journal_interne]
   ========================================================================== */

add_shortcode( 'afficher_journal_interne', 'intranet_shortcode_affichage_journal_interne' );

/**
 * Génère la visionneuse épurée pour afficher le dernier journal interne publié.
 */
function intranet_shortcode_affichage_journal_interne() {
    $query = new WP_Query([
        'post_type'      => 'journal_interne',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
    ]);

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $pdf_url = get_post_meta( get_the_ID(), '_journal_interne_pdf_url', true );

            if ( ! $pdf_url ) {
                continue;
            }

            // Paramètres de l'iframe : toolbar activée, volet de navigation masqué
            $pdf_url_clean = esc_url( $pdf_url ) . '#toolbar=1&navpanes=0';

            ob_start();
            ?>
            <div class="intranet-journal_interne-container" style="margin: 20px 0; font-family: sans-serif; width: 100%;">

                <!-- Barre de titre et bouton de téléchargement rapide -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h2 class="journal_interne-page-title" style="margin: 0; color: #1c1917; font-size: 24px; font-weight: 700;">
                        <?php echo esc_html( get_the_title() ); ?>
                    </h2>

                    <!-- Bouton Télécharger (idéal pour le responsive et les mobiles) -->
                    <a href="<?php echo esc_url( $pdf_url ); ?>" download
                        style="display: inline-flex; align-items: center; background-color: #3CAADD; color: #ffffff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600; transition: opacity 0.2s;"
                        onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                        <span style="margin-right: 6px;">📥</span> <?php esc_html_e( 'Télécharger le PDF', 'astra' ); ?>
                    </a>
                </div>

                <!-- La Visionneuse Iframe -->
                <div class="journal_interne-pdf-viewer"
                    style="position: relative; width: 100%; height: 750px; border-radius: 12px; overflow: hidden; border: 1px solid #e4e4e7; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #f4f4f5;">
                    <iframe src="<?php echo esc_url( $pdf_url_clean ); ?>" width="100%" height="100%" style="border: none;">
                        <p><?php esc_html_e( 'Votre navigateur ne peut pas afficher ce PDF.', 'astra' ); ?> 
                            <a href="<?php echo esc_url( $pdf_url ); ?>"><?php esc_html_e( 'Cliquez ici pour le télécharger', 'astra' ); ?></a>.
                        </p>
                    </iframe>
                </div>

            </div>
            <?php
            wp_reset_postdata();
            return ob_get_clean();
        }
    }
    return '<p style="color: #ef4444; font-weight: 600;">' . esc_html__( 'Aucun journal interne disponible pour le moment.', 'astra' ) . '</p>';
}