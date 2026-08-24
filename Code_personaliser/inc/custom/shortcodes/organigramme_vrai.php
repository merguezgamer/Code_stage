<?php
// Sécurité : Bloquer l'accès direct au fichier
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. CRÉATION DU CUSTOM POST TYPE "ORGANIGRAMME"
function intranet_register_organigramme_pure() {
    register_post_type( 'organigramme', [
        'labels' => [
            'name'          => 'Organigramme',
            'singular_name' => 'Organigramme',
            'add_new_item'  => 'Ajouter un nouvel Organigramme',
            'edit_item'     => 'Modifier l\'organigramme',
        ],
        'public'             => true,
        'show_ui'            => true,
        'publicly_queryable' => false, 
        'show_in_rest'       => false, 
        'menu_position'      => 25,
        'menu_icon'          => 'dashicons-groups', // Icône modifiée pour l'organigramme (au lieu de food)
        'supports'           => ['title'], 
    ]);
}
add_action( 'init', 'intranet_register_organigramme_pure' );

// 2. SUPPRESSION DES METABOXES ASTRA ET CHAMPS PERSONNALISÉS
function intranet_remove_unwanted_metaboxes_organigramme() {
    remove_meta_box( 'postcustom', 'organigramme', 'normal' );
    remove_meta_box( 'astra_settings_meta_box', 'organigramme', 'normal' );
    remove_meta_box( 'astra_settings_meta_box', 'organigramme', 'side' );
    remove_meta_box( 'astra_settings_meta_box', 'organigramme', 'advanced' );
}
add_action( 'add_meta_boxes', 'intranet_remove_unwanted_metaboxes_organigramme', 999 );

// 3. ZONE DE TÉLÉVERSEMENT DU PDF DANS L'ADMINISTRATION
function intranet_organigramme_add_meta_box() {
    add_meta_box(
        'organigramme_pdf_box',
        'Document PDF de l\'Organigramme',
        'intranet_organigramme_pdf_box_html',
        'organigramme',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'intranet_organigramme_add_meta_box' );

function intranet_organigramme_pdf_box_html( $post ) {
    $pdf_url = get_post_meta( $post->ID, '_organigramme_pdf_url', true );
    wp_nonce_field( 'save_organigramme_pdf', 'organigramme_pdf_nonce' );
    ?>
    <div style="padding: 10px 0;">
        <input type="text" id="organigramme_pdf_url" name="organigramme_pdf_url" value="<?php echo esc_url( $pdf_url ); ?>" style="width: 75%; max-width: 500px; margin-right: 10px; background: #f0f0f1;" readonly />
        <input type="button" id="organigramme_pdf_upload_btn" class="button button-primary" value="Choisir ou Charger le PDF" />
    </div>
    
    <script>
    jQuery(document).ready(function($){
        $('#organigramme_pdf_upload_btn').click(function(e) {
            e.preventDefault();
            var file_frame = wp.media.frames.file_frame = wp.media({
                title: 'Sélectionner le PDF de l\'organigramme',
                button: { text: 'Valider ce fichier' },
                multiple: false,
                library: { type: 'application/pdf' }
            });
            file_frame.on('select', function() {
                var attachment = file_frame.state().get('selection').first().toJSON();
                $('#organigramme_pdf_url').val(attachment.url);
            });
            file_frame.open();
        });
    });
    </script>
    <?php
}

// 4. SAUVEGARDE DU PDF
function intranet_save_organigramme_pdf( $post_id ) {
    if ( ! isset( $_POST['organigramme_pdf_nonce'] ) || ! wp_verify_nonce( $_POST['organigramme_pdf_nonce'], 'save_organigramme_pdf' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( isset( $_POST['organigramme_pdf_url'] ) ) {
        update_post_meta( $post_id, '_organigramme_pdf_url', esc_url_raw( $_POST['organigramme_pdf_url'] ) );
    }
}
add_action( 'save_post', 'intranet_save_organigramme_pdf' );

// 5. CHARGEMENT DES SCRIPTS MÉDIAS DANS L'ADMIN
function intranet_organigramme_admin_scripts( $hook ) {
    global $post;
    if ( $hook == 'post-new.php' || $hook == 'post.php' ) {
        if ( isset($post->post_type) && 'organigramme' === $post->post_type ) {
            wp_enqueue_media();
        }
    }
}
add_action( 'admin_enqueue_scripts', 'intranet_organigramme_admin_scripts' );

// 6. SHORTCODE D'AFFICHAGE : [afficher_organigramme]
function intranet_shortcode_affichage_organigramme() {
    $query = new WP_Query([
        'post_type'      => 'organigramme',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
    ]);

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $pdf_url = get_post_meta( get_the_ID(), '_organigramme_pdf_url', true );
            
            if ( ! $pdf_url ) continue;

            $pdf_url_clean = esc_url( $pdf_url ) . '#toolbar=1&navpanes=0';

            ob_start();
            ?>
            <div class="intranet-organigramme-container" style="margin: 20px 0; font-family: sans-serif; width: 100%;">
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h2 class="organigramme-page-title" style="margin: 0; color: #1c1917; font-size: 24px; font-weight: 700;"><?php the_title(); ?></h2>
                    
                    <a href="<?php echo esc_url( $pdf_url ); ?>" download style="display: inline-flex; align-items: center; background-color: #3CAADD; color: #ffffff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                        <span style="margin-right: 6px;">📥</span> Télécharger le PDF
                    </a>
                </div>
                
                <div class="organigramme-pdf-viewer" style="position: relative; width: 100%; height: 750px; border-radius: 12px; overflow: hidden; border: 1px solid #e4e4e7; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #f4f4f5;">
                    <iframe src="<?php echo $pdf_url_clean; ?>" width="100%" height="100%" style="border: none;">
                        <p>Votre navigateur ne peut pas afficher ce PDF. <a href="<?php echo esc_url( $pdf_url ); ?>">Cliquez ici pour le télécharger</a>.</p>
                    </iframe>
                </div>
                
            </div>
            <?php
            wp_reset_postdata();
            return ob_get_clean();
        }
    }
    return '<p style="color: #ef4444; font-weight: 600;">Aucun organigramme disponible pour le moment.</p>';
}
add_shortcode( 'afficher_organigramme', 'intranet_shortcode_affichage_organigramme' );