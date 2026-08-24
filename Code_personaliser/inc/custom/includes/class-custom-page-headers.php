<?php
/**
 * Custom Page Headers
 * Gère les couleurs de fond du header personnalisées par page (100% CSS, sans images)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Intranet_Custom_Page_Headers
{

    /**
     * Configuration des COULEURS DE FOND du header par page
     * Format: 'page-slug' => 'couleur-hex'
     * '' (clé vide) = couleur par défaut pour tout le site
     */
    private $page_header_colors = array(
        '' => '#3caadd',         // Couleur par défaut (bleu)
        'sport' => '#FAB600',    // Jaune vif
        'scolaire' => '#E02E89', // Magenta/Rose
        'finances' => '#a0b5c5', // Gris-Bleu
        'affaires-generales' => '#00AECB', // Bleu Cyan
        'cabinet-du-maire' => '#64B979', // Vert
    );

    /**
     * Configuration des couleurs de boutons du menu par page
     * Format: 'page-slug' => 'couleur-hex'
     */
    private $page_button_colors = array(
        '' => '#3caadd',         // Couleur par défaut (bleu)
        'sport' => '#FAB600',    // Jaune vif
        'scolaire' => '#E02E89', // Magenta/Rose
        'finances' => '#a0b5c5', // Gris-Bleu
        'affaires-generales' => '#00AECB', // Bleu Cyan
        'cabinet-du-maire' => '#64B979', // Vert
    );

    public function __construct()
    {
        add_action('wp_enqueue_scripts', array($this, 'add_header_background_styles'), 99);
    }

    /**
     * Récupère la couleur de fond du header pour la page actuelle
     */
    private function get_current_header_color()
    {
        if (is_page()) {
            $page = get_queried_object();
            if ($page && isset($this->page_header_colors[$page->post_name])) {
                return $this->page_header_colors[$page->post_name];
            }
        }

        if (isset($this->page_header_colors[''])) {
            return $this->page_header_colors[''];
        }

        return '#f4f6f9'; // Secours
    }

    /**
     * Récupère la couleur des boutons du menu pour la page actuelle
     */
    private function get_current_button_color()
    {
        if (is_page()) {
            $page = get_queried_object();
            if ($page && isset($this->page_button_colors[$page->post_name])) {
                return $this->page_button_colors[$page->post_name];
            }
        }

        if (isset($this->page_button_colors[''])) {
            return $this->page_button_colors[''];
        }

        return '#1e3c72'; // Secours
    }
/**
     * Ajoute les styles CSS pour le fond du header
     */
/**
     * Ajoute les styles CSS pour le fond du header
     */
    public function add_header_background_styles()
    {
        $header_color = esc_attr($this->get_current_header_color());
        $button_color = esc_attr($this->get_current_button_color());

        echo '<style>

    /* ==========================================
       1. COULEURS DES MENUS ET BOUTONS
       ========================================== */
    .main-header-menu > .menu-item > .menu-link,
    .ast-builder-menu-1 > .menu-item > .menu-link {
        background-color: ' . $button_color . ' !important;
    }

    .dropdown-menu-toggle,
    .ast-menu-toggle,
    .main-header-menu-toggle {
        background-color: ' . $button_color . ' !important;
    }

    /* ==========================================
       2. COULEUR DYNAMIQUE POUR L\'ÉTAGE DU DESSUS (LOGO + MENU)
       ========================================== */
    /* On applique la couleur de la page uniquement à la barre supérieure d\'Astra */
    .ast-above-header-bar,
    .ast-above-header-bar .site-above-header-wrap,
    .ast-above-header-bar .ast-builder-grid-row {
        background-color: ' . $header_color . ' !important;
        background-image: none !important; /* Supprime l\'image si présente */
    }

    /* ==========================================
       3. PROTECTION DU HERO DU DESSOUS (MÉTÉO, LOGICIELS, COLOMBE)
       ========================================== */
    /* Cet étage reste blanc et propre, sans subir le fond dynamique */
    .ast-primary-header-bar,
    .ast-primary-header-bar .ast-builder-grid-row-container,
    .ast-primary-header-bar .ast-builder-grid-row {
        background-color: #A8D9F0 !important;
        background-image: none !important;
    }

    /* Nettoyage global de la structure pour éviter les fuites de couleur */
    .site-header,
    .site-header-wrapper,
    #ast-desktop-header,
    #ast-mobile-header {
        background-color: transparent !important;
        background-image: none !important;
    }

    /* ==========================================
       4. DÉSACTIVATION DES ANIMATIONS
       ========================================== */
    .site-header {
        animation: none !important;
    }

</style>';
    }
}

// Initialiser la classe
new Intranet_Custom_Page_Headers();