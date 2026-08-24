<?php
/**
 * Shortcode : Menu Vertical Coloré et Cartes Promotionnelles (side_menu)
 *
 * Génère un menu vertical stylisé avec un sous-menu déroulant pour l'intranet,
 * ainsi que deux cartes promotionnelles en bas de structure.
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sortir si le fichier est appelé directement
}

add_shortcode('side_menu', 'intranet_side_menu_shortcode');

function intranet_side_menu_shortcode()
{
    // Assets du menu
    wp_enqueue_style('side_menu-css', get_stylesheet_directory_uri() . '/inc/custom/assets/css/side_menu.css', [], '1.0');
    wp_enqueue_script('side_menu-js', get_stylesheet_directory_uri() . '/inc/custom/assets/js/side_menu.js', ['jquery'], '1.0', true);

    // Assets de la boîte à idées (nécessaires pour que la modale s'ouvre depuis la sidebar)
    wp_enqueue_style('intranet-ideas-css', get_stylesheet_directory_uri() . '/inc/custom/assets/css/ideas.css', [], '1.0');
    wp_enqueue_script('intranet-ideas-js', get_stylesheet_directory_uri() . '/inc/custom/assets/js/ideas.js', [], '1.0', true);
    wp_localize_script('intranet-ideas-js', 'intranetIdeas', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('vote_idee_nonce')
    ]);

    ob_start();
    ?>
    <div class="side-menu-wrapper">

        <div class="intranet-menu-vertical-colored">
            <a href="<?php echo esc_url(site_url('/Organigramme')); ?>"
                class="menu-item-vertical-colored" style="--menu-color: #DDA0DD;">
                <span class="menu-icon-vertical-colored">👥</span>
                <span class="menu-text-container">
                    <span class="menu-text-vertical-colored"><?php esc_html_e('Organigramme', 'astra'); ?></span>
                    <span class="menu_description"><?php esc_html_e('→ Consultez l\'organigramme', 'astra'); ?></span>
                </span>
            </a>

            <a href="<?php echo esc_url(site_url('/Annuaire')); ?>" class="menu-item-vertical-colored"
                style="--menu-color: #FF6B6B;">
                <span class="menu-icon-vertical-colored">👥</span>
                <span class="menu-text-container">
                    <span class="menu-text-vertical-colored"><?php esc_html_e('Annuaire', 'astra'); ?></span>
                    <span class="menu_description"><?php esc_html_e("→ Mail ? Téléphonne ?  c'est ici ", 'astra'); ?> </span>
                </span>
            </a>

            <a href="<?php echo esc_url(site_url('/cantine')); ?>" class="menu-item-vertical-colored"
                style="--menu-color: #4ECDC4;">
                <span class="menu-icon-vertical-colored">🍴</span>
                <span class="menu-text-container">
                    <span class="menu-text-vertical-colored"><?php esc_html_e('Cantine', 'astra'); ?></span>
                    <span class="menu_description"><?php esc_html_e("→ Qu'est-ce qu'on mange ?", 'astra'); ?></span>
                </span>
            </a>

            <div class="menu-item-container">
                <a href="javascript:void(0);" class="menu-item-vertical-colored" id="vehiculesMenuToggle"
                    style="--menu-color: #45B7D1;">
                    <span class="menu-icon-vertical-colored">🚗</span>
                    <span class="menu-text-container">
                        <span class="menu-text-vertical-colored"><?php esc_html_e('Véhicules', 'astra'); ?></span>
                        <span class="menu_description"><?php esc_html_e('→ Réserver', 'astra'); ?></span>
                    </span>
                    <span class="menu-arrow-vertical-colored">▼</span>
                </a>

                <div class="submenu-vertical-colored" id="vehiculesSubmenu">
                    <a href="/vehicule1/" class="submenu-item-vertical-colored">
                        <span>•</span> <?php esc_html_e('MiniBus 1', 'astra'); ?>
                    </a>
                    <a href="/bus2/" class="submenu-item-vertical-colored">
                        <span>•</span> <?php esc_html_e('MiniBus 2', 'astra'); ?>
                    </a>
                    <a href="/clio/" class="submenu-item-vertical-colored">
                        <span>•</span> <?php esc_html_e('Clio de formation', 'astra'); ?>
                    </a>
                </div>
            </div>

            <a href="<?php echo esc_url(site_url('/journal_interne')); ?>" class="menu-item-vertical-colored"
                style="--menu-color: #FFA07A;">
                <span class="menu-icon-vertical-colored">📰</span>
                <span class="menu-text-container">
                    <span class="menu-text-vertical-colored"><?php esc_html_e('Journal Interne', 'astra'); ?></span>
                    <span class="menu_description"><?php esc_html_e('→ Retrouver les derniers numéros', 'astra'); ?></span>
                </span>
            </a>

            <a href="https://www.coulommiers.fr/votre-ville/les-deliberations/" target="_blank" rel="noopener"
                class="menu-item-vertical-colored" style="--menu-color: #DDA0DD;">
                <span class="menu-icon-vertical-colored">✉️</span>
                <span class="menu-text-container">
                    <span class="menu-text-vertical-colored"><?php esc_html_e('Conseil Municipal', 'astra'); ?></span>
                    <span class="menu_description"><?php esc_html_e('→ Les derniers compte-rendus', 'astra'); ?></span>
                </span>
            </a>
        </div>

        <div class="bottom-cards-wrapper">
            <?php
            $columerien_url = class_exists('Intranet_Cron')
                ? Intranet_Cron::get_latest_columerien_url()
                : 'https://www.coulommiers.fr/publications/';
            ?>
            <a href="<?php echo esc_url($columerien_url); ?>" target="_blank" rel="noopener"
                class="promo-card magazine-card">
                <h3><?php esc_html_e('Le dernier magazine municipal', 'astra'); ?></h3>
                <div class="magazine-inner">
                    <div class="promo-content">
                        <p><?php esc_html_e('Consultez la dernière édition disponible', 'astra'); ?></p>
                        <span class="promo-btn magazine-btn"><?php esc_html_e('Lire le magazine', 'astra'); ?></span>
                    </div>
                    <div class="magazine-image">
                        <img src="<?php echo esc_url(content_url('/uploads/2026/05/width_150.webp')); ?>"
                            alt="<?php esc_attr_e('Magazine municipal', 'astra'); ?>" fetchpriority="high" width="150"
                            height="150">
                    </div>
                </div>
            </a>

            <a href="<?php echo esc_url(site_url('/boite-a-idees')); ?>" class="promo-card idea-card">
                <h3><?php esc_html_e('Boîte à idées', 'astra'); ?></h3>
                <p><?php esc_html_e('Partagez vos idées, réflexions et observations !', 'astra'); ?></p>
                <div class="idea-icon">💡</div>
                <!-- ID AJOUTÉ ICI POUR OUVRIR LA MODALE -->
                <span class="promo-btn idea-button"
                    id="openIdeeModalBtn"><?php esc_html_e('J’ai une idée', 'astra'); ?>
                </span>
                <span class="promo-btn idea-button">
                    voir les idées<?php esc_url(site_url('/boite-a-idees')); ?>
                </span>
                
            </a>

        </div>

    </div>
    <?php
    return ob_get_clean();
}