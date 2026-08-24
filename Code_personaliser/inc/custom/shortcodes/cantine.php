<?php

// 1. CRÉATION DU MENU "CANTINE"
function intranet_register_cantine_pure() {
    register_post_type( 'cantine', [
        'labels' => [
            'name'          => 'Cantine',
            'singular_name' => 'Menu de la cantine',
            'add_new_item'  => 'Ajouter un nouveau menu',
            'edit_item'     => 'Modifier le menu',
        ],
        'public'             => true,
        'show_ui'            => true,
        'publicly_queryable' => false, 
        'show_in_rest'       => false, 
        'menu_position'      => 25,
        'menu_icon'          => 'dashicons-food',
        'supports'           => ['title'], 
    ]);
}
add_action( 'init', 'intranet_register_cantine_pure' );

// ========================================================================
// FORCER LA SUPPRESSION DES BLOCS ASTRA ET CHAMPS PERSONNALISÉS
// ========================================================================
function intranet_remove_unwanted_metaboxes_cantine() {
    // Supprime le bloc natif "Champs personnalisés" de WordPress
    remove_meta_box( 'postcustom', 'cantine', 'normal' );
    
    // Supprime les réglages du thème Astra
    remove_meta_box( 'astra_settings_meta_box', 'cantine', 'normal' );
    remove_meta_box( 'astra_settings_meta_box', 'cantine', 'side' );
    remove_meta_box( 'astra_settings_meta_box', 'cantine', 'advanced' );
}
// La priorité 999 assure que ce code s'exécute APRÈS Astra
add_action( 'add_meta_boxes', 'intranet_remove_unwanted_metaboxes_cantine', 999 );
// ========================================================================

// 2. UNIQUE ZONE POUR TÉLÉVERSER LE PDF
function intranet_cantine_add_meta_box() {
    add_meta_box(
        'cantine_pdf_box',
        'Document PDF du Menu',
        'intranet_cantine_pdf_box_html',
        'cantine',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'intranet_cantine_add_meta_box' );

function intranet_cantine_pdf_box_html( $post ) {
    $pdf_url = get_post_meta( $post->ID, '_cantine_pdf_url', true );
    wp_nonce_field( 'save_cantine_pdf', 'cantine_pdf_nonce' );
    ?>
    <div style="padding: 10px 0;">
        <input type="text" id="cantine_pdf_url" name="cantine_pdf_url" value="<?php echo esc_url( $pdf_url ); ?>" style="width: 75%; max-width: 500px; margin-right: 10px; background: #f0f0f1;" readonly />
        <input type="button" id="cantine_pdf_upload_btn" class="button button-primary" value="Choisir ou Charger le PDF" />
    </div>
    
    <script>
    jQuery(document).ready(function($){
        $('#cantine_pdf_upload_btn').click(function(e) {
            e.preventDefault();
            var file_frame = wp.media.frames.file_frame = wp.media({
                title: 'Sélectionner le PDF de la Cantine',
                button: { text: 'Valider ce fichier' },
                multiple: false,
                library: { type: 'application/pdf' }
            });
            file_frame.on('select', function() {
                var attachment = file_frame.state().get('selection').first().toJSON();
                $('#cantine_pdf_url').val(attachment.url);
            });
            file_frame.open();
        });
    });
    </script>
    <?php
}

// SAUVEGARDE DU PDF
function intranet_save_cantine_pdf( $post_id ) {
    if ( ! isset( $_POST['cantine_pdf_nonce'] ) || ! wp_verify_nonce( $_POST['cantine_pdf_nonce'], 'save_cantine_pdf' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( isset( $_POST['cantine_pdf_url'] ) ) {
        update_post_meta( $post_id, '_cantine_pdf_url', esc_url_raw( $_POST['cantine_pdf_url'] ) );
    }
}
add_action( 'save_post', 'intranet_save_cantine_pdf' );

// SCRIPTS MÉDIAS WP
function intranet_cantine_admin_scripts( $hook ) {
    global $post;
    if ( $hook == 'post-new.php' || $hook == 'post.php' ) {
        if ( isset($post->post_type) && 'cantine' === $post->post_type ) {
            wp_enqueue_media();
        }
    }
}
add_action( 'admin_enqueue_scripts', 'intranet_cantine_admin_scripts' );


// 3. AFFICHAGE SHORTCODE : [afficher_cantine] (Visionneuse Épurée avec Commandes)
function intranet_shortcode_affichage_cantine() {
    $query = new WP_Query([
        'post_type'      => 'cantine',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
    ]);

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $pdf_url = get_post_meta( get_the_ID(), '_cantine_pdf_url', true );
            
            if ( ! $pdf_url ) continue;

            // ON ACTIVE la barre (toolbar=1) pour le Zoom/Téléchargement, mais ON COUPE le panneau latéral (navpanes=0)
            $pdf_url_clean = esc_url( $pdf_url ) . '#toolbar=1&navpanes=0';

            ob_start();
            ?>
            <div class="intranet-cantine-container" style="margin: 20px 0; font-family: sans-serif; width: 100%;">
                
                <!-- Barre de titre et bouton de téléchargement rapide -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                    <h2 class="cantine-page-title" style="margin: 0; color: #1c1917; font-size: 24px; font-weight: 700;"><?php the_title(); ?></h2>
                    
                    <!-- Bouton Télécharger externe, très pratique sur mobile -->
                    <a href="<?php echo esc_url( $pdf_url ); ?>" download style="display: inline-flex; align-items: center; background-color: #3CAADD; color: #ffffff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 600; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                        <span style="margin-right: 6px;">📥</span> Télécharger le PDF
                    </a>
                </div>
                
                <!-- La Visionneuse -->
                <div class="cantine-pdf-viewer" style="position: relative; width: 100%; height: 750px; border-radius: 12px; overflow: hidden; border: 1px solid #e4e4e7; box-shadow: 0 4px 12px rgba(0,0,0,0.05); background: #f4f4f5;">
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
    return '<p style="color: #ef4444; font-weight: 600;">Aucun menu de cantine disponible pour le moment.</p>';
}
add_shortcode( 'afficher_cantine', 'intranet_shortcode_affichage_cantine' );