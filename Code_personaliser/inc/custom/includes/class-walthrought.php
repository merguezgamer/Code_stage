<?php
/**
 * Intranet Walkthrough (Visite Guidée)
 * 
 * Ce fichier gère l'intégration de Driver.js pour proposer une visite guidée
 * aux nouveaux utilisateurs de l'intranet de manière non-intrusive.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Intranet_Walkthrough {

    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'render_walkthrough_ui'));
    }

    /**
     * Charge les scripts et styles nécessaires (Driver.js)
     */
    public function enqueue_scripts() {
        // Enqueue Driver.js Library
        wp_enqueue_style(
            'driver-js-css', 
            get_stylesheet_directory_uri() . '/inc/custom/assets/libs/driver.css', 
            array(), 
            '1.3.1'
        );

        wp_enqueue_script(
            'driver-js', 
            get_stylesheet_directory_uri() . '/inc/custom/assets/libs/driver.js.iife.js', 
            array(), 
            '1.3.1', 
            true
        );

        // Enqueue our custom walkthrough logic
        wp_enqueue_script(
            'intranet-walkthrough-js', 
            get_stylesheet_directory_uri() . '/inc/custom/assets/js/walkthrough.js', 
            array('driver-js'), 
            filemtime(get_stylesheet_directory() . '/inc/custom/assets/js/walkthrough.js'), 
            true
        );

        // Pass some localized data to our JS script
        wp_localize_script('intranet-walkthrough-js', 'intranetWalkthroughData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'home_url' => home_url(),
            'is_home'  => is_home() || is_front_page(),
        ));
    }

    /**
     * Affiche l'UI non-intrusive pour proposer la visite guidée 
     * et le bouton flottant d'aide.
     */
    public function render_walkthrough_ui() {
        ?>
        <!-- Popover de proposition de visite guidée (caché par défaut) -->
        <div id="walkthrough-proposal" class="walkthrough-proposal-toast" aria-hidden="true" style="display: none;">
            <div class="walkthrough-proposal-content">
                <div class="walkthrough-proposal-icon">👋</div>
                <div class="walkthrough-proposal-text">
                    <h4>Bienvenue sur votre Intranet !</h4>
                    <p>Souhaitez-vous une rapide visite guidée pour découvrir les fonctionnalités ?</p>
                </div>
            </div>
            <div class="walkthrough-proposal-actions">
                <button id="btn-start-walkthrough" class="btn-walkthrough-primary">Oui, avec plaisir</button>
                <button id="btn-dismiss-walkthrough" class="btn-walkthrough-secondary">Plus tard</button>
            </div>
        </div>

        <!-- Bouton flottant permanent pour relancer la visite guidée -->
        <button id="btn-trigger-walkthrough" class="walkthrough-trigger-btn" aria-label="Lancer la visite guidée" title="Visite guidée">
            <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
        </button>

        <style>
            /* Bouton flottant pour relancer la visite */
            .walkthrough-trigger-btn {
                position: fixed;
                bottom: 85px; /* Juste au dessus du bouton accessibilité (qui est à 25px) */
                right: 25px;
                z-index: 999990;
                background-color: #3caadd; /* Couleur secondaire typique d'un intranet */
                color: #ffffff;
                border: 2px solid #ffffff;
                width: 50px;
                height: 50px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
                transition: all 0.2s ease-in-out;
            }

            .walkthrough-trigger-btn:hover {
                transform: scale(1.05);
                background-color: #2b8cb8;
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            }

            /* Forcer la taille de l'icône SVG pour éviter que le thème (Astra) ne l'écrase */
            .walkthrough-trigger-btn svg {
                width: 30px !important;
                height: 30px !important;
                flex-shrink: 0;
            }

            /* Popover de proposition (Toast non-intrusif) */
            .walkthrough-proposal-toast {
                position: fixed;
                bottom: 25px;
                left: 25px;
                z-index: 999999;
                background: #ffffff;
                border-radius: 12px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                border: 2px solid #1f2a7a;
                padding: 20px;
                width: 350px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                animation: slideUpFade 0.5s ease-out;
            }

            @keyframes slideUpFade {
                from { transform: translateY(20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }

            .walkthrough-proposal-content {
                display: flex;
                gap: 15px;
                margin-bottom: 15px;
            }

            .walkthrough-proposal-icon {
                font-size: 32px;
                line-height: 1;
            }

            .walkthrough-proposal-text h4 {
                margin: 0 0 8px 0;
                color: #1f2a7a;
                font-size: 18px;
                font-weight: 700;
            }

            .walkthrough-proposal-text p {
                margin: 0;
                color: #4b5563;
                font-size: 14px;
                line-height: 1.5;
            }

            .walkthrough-proposal-actions {
                display: flex;
                gap: 10px;
            }

            .btn-walkthrough-primary {
                flex: 1;
                background: #1f2a7a;
                color: #ffffff;
                border: none;
                padding: 10px 15px;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.2s;
            }

            .btn-walkthrough-primary:hover {
                background: #111c4e;
            }

            .btn-walkthrough-secondary {
                flex: 1;
                background: #f3f4f6;
                color: #374151;
                border: 1px solid #d1d5db;
                padding: 10px 15px;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s;
            }

            .btn-walkthrough-secondary:hover {
                background: #e5e7eb;
                color: #111827;
            }

        </style>
        <?php
    }
}

// Initialisation
new Intranet_Walkthrough();
