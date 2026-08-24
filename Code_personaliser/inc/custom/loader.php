<?php
/**
 * Intranet Custom Features Loader
 * * This file loads all custom intranet modules in an organized way
 */

if (!defined('ABSPATH')) {
    exit;
}

// On utilise get_stylesheet_directory() pour cibler le dossier du thème ENFANT
$child_dir = get_stylesheet_directory() . '/';

// Include Helpers
require_once $child_dir . 'inc/custom/includes/class-intranet-helpers.php';
require_once $child_dir . 'inc/custom/includes/class-intranet-cron.php';
require_once $child_dir . 'inc/custom/includes/class-intranet-topbar.php';
require_once $child_dir . 'inc/custom/includes/class-custom-page-headers.php';
require_once $child_dir . 'inc/custom/includes/class-charte.php';
require_once $child_dir . 'inc/custom/includes/class-walthrought.php';

// Include all shortcodes
require_once $child_dir . 'inc/custom/shortcodes/greeting.php';
require_once $child_dir . 'inc/custom/shortcodes/carousel.php';
require_once $child_dir . 'inc/custom/shortcodes/horoscope.php';
require_once $child_dir . 'inc/custom/shortcodes/org-chart.php';
require_once $child_dir . 'inc/custom/shortcodes/ideas.php';
require_once $child_dir . 'inc/custom/shortcodes/announcements.php';
require_once $child_dir . 'inc/custom/shortcodes/rss-feed.php';
require_once $child_dir . 'inc/custom/shortcodes/grille_article.php';
require_once $child_dir . 'inc/custom/shortcodes/calendrier.php';
require_once $child_dir . 'inc/custom/shortcodes/news.php';
require_once $child_dir . 'inc/custom/shortcodes/side_menu.php';
require_once $child_dir . 'inc/custom/shortcodes/cantine.php';
require_once $child_dir . 'inc/custom/shortcodes/journal_interne.php';
require_once $child_dir . 'inc/custom/shortcodes/software_grid.php';
require_once $child_dir . 'inc/custom/shortcodes/mosaic_info.php';
require_once $child_dir . 'inc/custom/shortcodes/outlook.php';
require_once $child_dir . 'inc/custom/shortcodes/cafe-numerique.php';
require_once $child_dir . 'inc/custom/shortcodes/feuille_routes.php';
require_once $child_dir . 'inc/custom/shortcodes/charte.php';
require_once $child_dir . 'inc/custom/shortcodes/documents.php';
require_once $child_dir . 'inc/custom/shortcodes/Bandeau_contact.php';
require_once $child_dir . 'inc/custom/shortcodes/carroussel_info.php';
require_once $child_dir . 'inc/custom/shortcodes/organigramme.php';
require_once $child_dir . 'inc/custom/shortcodes/organigramme_vrai.php';



// Enqueue styles
add_action('wp_enqueue_scripts', 'intranet_enqueue_shared_styles');

function intranet_enqueue_shared_styles()
{
    // On utilise get_stylesheet_directory_uri() pour l'URL du CSS dans le thème ENFANT
    wp_enqueue_style('intranet-shared-css', get_stylesheet_directory_uri() . '/inc/custom/assets/css/shared.css');
}

// Disable Feedzy RSS author meta output
add_filter('feedzy_meta_author', '__return_empty_string', 10, 5);

// Flush rewrite rules on theme activation
add_action('after_switch_theme', 'intranet_flush_rewrite_rules');

function intranet_flush_rewrite_rules()
{
    flush_rewrite_rules(false);
}

/**
 * Désactive automatiquement l'en-tête principal d'Astra sur les actualités internes (news_interne)
 * et les articles classiques (post) en affichage individuel.
 */
add_filter('astra_main_header_display', 'intranet_disable_astra_header');

function intranet_disable_astra_header($display)
{
    if (is_singular('news_interne') || is_singular('post')) {
        return 'disabled';
    }
    return $display;
}

/**
 * Injection du widget d'accessibilité dans le pied de page (Footer) - Version Haute Accessibilité Universelle
 */
add_action('wp_footer', 'intranet_inject_accessibility_widget');
function intranet_inject_accessibility_widget()
{
    ?>
    <div class="a11y-screen-overlay"></div>

    <div id="accessibility-widget" class="a11y-widget">
        <button id="a11y-toggle-btn" class="a11y-btn-main" aria-label="Ouvrir les options d'accessibilité"
            aria-expanded="false">
            <span class="a11y-icon"></span>
            <span class="a11y-text">Accessibilité</span>
        </button>

        <div id="a11y-panel" class="a11y-panel" aria-hidden="true">
            <h3>Confort Visuel</h3>

            <div class="a11y-section">
                <p>Taille du texte :</p>
                <div class="a11y-buttons-row">
                    <button class="btn-a11y-scale" data-size="normal">Standard</button>
                    <button class="btn-a11y-scale" data-size="large">Grand +</button>
                    <button class="btn-a11y-scale" data-size="xlarge">Très Grand ++</button>
                </div>
            </div>

            <div class="a11y-section">
                <p>Profil de couleur :</p>
                <button class="btn-a11y-profile active" data-profile="normal">Standard (Défaut)</button>
                <button class="btn-a11y-profile" data-profile="malvoyance">Malvoyance (Contraste Noir / Jaune)</button>
                <button class="btn-a11y-profile" data-profile="photophobie">Photophobie (Mode Sombre)</button>
                <button class="btn-a11y-profile" data-profile="daltonisme">Daltonisme (Couleurs Accentuées)</button>
            </div>
        </div>
    </div>

    <style>
        /* --- Conteneur et Bouton Principal --- */
        .a11y-widget {
            position: fixed;
            bottom: 25px;
            right: 25px;
            z-index: 999999;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .a11y-btn-main {
            background: #1f2a7a;
            color: #ffffff;
            border: 2px solid #ffffff;
            padding: 12px 20px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s ease-in-out;
        }

        .a11y-btn-main:hover,
        .a11y-btn-main:focus {
            background: #111c4e;
            transform: scale(1.03);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
            outline: 3px solid #3caadd;
        }

        .a11y-btn-main .a11y-icon {
            font-size: 20px;
        }

        /* --- Panneau d'options --- */
        .a11y-panel {
            display: none;
            position: absolute;
            bottom: 65px;
            right: 0;
            background: #ffffff;
            width: 340px;
            /* Plus large pour éviter l'effet tassé */
            padding: 24px;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            border: 2px solid #1f2a7a;
        }

        .a11y-panel.open {
            display: block;
        }

        .a11y-panel h3 {
            margin-top: 0;
            font-size: 19px;
            font-weight: 800;
            border-bottom: 3px solid #1f2a7a;
            padding-bottom: 8px;
            color: #1f2a7a;
            margin-bottom: 18px;
        }

        .a11y-section {
            margin-bottom: 20px;
        }

        .a11y-section p {
            font-weight: 700;
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #111827;
        }

        /* --- Boutons de sélection internes --- */
        .a11y-buttons-row {
            display: flex;
            gap: 8px;
        }

        .a11y-section button {
            width: 100%;
            background: #f3f4f6;
            border: 2px solid #d1d5db;
            padding: 12px 14px;
            /* Plus grands pour faciliter le clic (Loi de Fitts) */
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            text-align: left;
            margin-top: 6px;
            transition: all 0.15s ease;
            color: #1f2a7a;
        }

        .a11y-section button:hover {
            background: #e5e7eb;
            border-color: #1f2a7a;
        }

        /* État actif ultra-visible (Texte blanc sur fond bleu foncé) */
        .a11y-section button.active {
            background: #1f2a7a;
            color: #ffffff;
            border-color: #111c4e;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        /* ==========================================================================
                                                                                                                                               TAILLES DE POLICE GLOBALES & ADAPTATIONS CALENDRIER
                                                                                                                                               ========================================================================== */

        /* --------------------------------------------------------------------------
                                                                                                                                               1. MODE "GRAND +" (+25%)
                                                                                                                                               -------------------------------------------------------------------------- */
        /* Éléments natifs du site */
        body.a11y-size-large #page p,
        body.a11y-size-large #page span,
        body.a11y-size-large #page a,
        body.a11y-size-large #page li,
        body.a11y-size-large #page h1,
        body.a11y-size-large #page h2,
        body.a11y-size-large #page h3,
        body.a11y-size-large #page h4,
        body.a11y-size-large #page h5,
        body.a11y-size-large #page h6,
        body.a11y-size-large #page td,
        body.a11y-size-large #page th,
        body.a11y-size-large #page label,
        body.a11y-size-large #page input,
        body.a11y-size-large #page button {
            font-size: 125% !important;
            line-height: 1.6 !important;
        }

        /* Module Greeting & Météo */
        body.a11y-size-large .greeting-name {
            font-size: 1.85rem !important;
        }

        body.a11y-size-large .greeting-date,
        body.a11y-size-large .greeting-weather {
            font-size: 19px !important;
        }

        body.a11y-size-large .greeting-saint {
            font-size: 18px !important;
        }

        body.a11y-size-large .weather-temp {
            font-size: 23px !important;
        }

        body.a11y-size-large .forecast-hour {
            font-size: 13px !important;
        }

        body.a11y-size-large .forecast-temp {
            font-size: 14px !important;
        }

        /* Module RSS Feed */
        body.a11y-size-large .rss-ui__header h2 {
            font-size: 35px !important;
        }

        body.a11y-size-large .rss-ui__title {
            font-size: 23px !important;
        }

        body.a11y-size-large .rss-ui__date {
            font-size: 16px !important;
        }

        body.a11y-size-large .rss-ui__excerpt {
            font-size: 18px !important;
        }

        /* MODULE CALENDRIER - Ajustements de taille */
        body.a11y-size-large .calendar-header h2 {
            font-size: 34px !important;
        }

        body.a11y-size-large .day-name {
            font-size: 18px !important;
        }

        body.a11y-size-large .day-number {
            width: 36px !important;
            height: 36px !important;
            font-size: 18px !important;
        }

        body.a11y-size-large .event-bar {
            height: 9px !important;
        }

        body.a11y-size-large .sidebar-header h2 {
            font-size: 24px !important;
        }

        body.a11y-size-large .event-card h3 {
            font-size: 17px !important;
        }

        body.a11y-size-large .event-date {
            font-size: 16px !important;
        }


        /* --------------------------------------------------------------------------
                                                                                                                                               2. MODE "TRÈS GRAND ++" (+45%)
                                                                                                                                               -------------------------------------------------------------------------- */
        /* Éléments natifs du site */
        body.a11y-size-xlarge #page p,
        body.a11y-size-xlarge #page span,
        body.a11y-size-xlarge #page a,
        body.a11y-size-xlarge #page li,
        body.a11y-size-xlarge #page h1,
        body.a11y-size-xlarge #page h2,
        body.a11y-size-xlarge #page h3,
        body.a11y-size-xlarge #page h4,
        body.a11y-size-xlarge #page h5,
        body.a11y-size-xlarge #page h6,
        body.a11y-size-xlarge #page td,
        body.a11y-size-xlarge #page th,
        body.a11y-size-xlarge #page label,
        body.a11y-size-xlarge #page input,
        body.a11y-size-xlarge #page button {
            font-size: 145% !important;
            line-height: 1.7 !important;
        }

        /* Module Greeting & Météo */
        body.a11y-size-xlarge .greeting-name {
            font-size: 2.15rem !important;
        }

        body.a11y-size-xlarge .greeting-date,
        body.a11y-size-xlarge .greeting-weather {
            font-size: 22px !important;
        }

        body.a11y-size-xlarge .greeting-saint {
            font-size: 20px !important;
        }

        body.a11y-size-xlarge .weather-temp {
            font-size: 26px !important;
        }

        body.a11y-size-xlarge .forecast-hour {
            font-size: 15px !important;
        }

        body.a11y-size-xlarge .forecast-temp {
            font-size: 16px !important;
        }

        /* Module RSS Feed */
        body.a11y-size-xlarge .rss-ui__header h2 {
            font-size: 41px !important;
        }

        body.a11y-size-xlarge .rss-ui__title {
            font-size: 26px !important;
        }

        body.a11y-size-xlarge .rss-ui__date {
            font-size: 19px !important;
        }

        body.a11y-size-xlarge .rss-ui__excerpt {
            font-size: 20px !important;
        }

        /* MODULE CALENDRIER - Ajustements de taille */
        body.a11y-size-xlarge .calendar-header h2 {
            font-size: 38px !important;
        }

        body.a11y-size-xlarge .day-name {
            font-size: 20px !important;
        }

        body.a11y-size-xlarge .day-number {
            width: 42px !important;
            height: 42px !important;
            font-size: 21px !important;
        }

        body.a11y-size-xlarge .event-bar {
            height: 11px !important;
        }

        body.a11y-size-xlarge .sidebar-header h2 {
            font-size: 28px !important;
        }

        body.a11y-size-xlarge .event-card h3 {
            font-size: 19px !important;
        }

        body.a11y-size-xlarge .event-date {
            font-size: 18px !important;
        }


        /* --------------------------------------------------------------------------
                                                                                                                                       3. PROFILS DE COULEUR (AVEC SAUVEGARDE DU CALENDRIER & DES IMAGES)
                                                                                                                                       -------------------------------------------------------------------------- */

        /* --- PROFIL A : MALVOYANCE (Contraste Noir / Jaune) --- */
        /* On applique le fond noir à tout le monde SAUF à l'image du tooltip */
        body.a11y-prof-malvoyance #page,
        body.a11y-prof-malvoyance #page *:not(.event-tooltip-image) {
            background-color: #000000 !important;
            background-image: none !important;
        }

        body.a11y-prof-malvoyance #page * {
            color: #FFFF00 !important;
            border-color: #FFFF00 !important;
            box-shadow: none !important;
            text-shadow: none !important;
        }

        body.a11y-prof-malvoyance #page a {
            text-decoration: underline !important;
            font-weight: bold !important;
        }

        /* Exceptions Calendrier pour Malvoyance */
        body.a11y-prof-malvoyance #page .event-bar {
            background-color: var(--event-accent-color) !important;
            outline: 1.5px solid #FFFF00 !important;
        }

        body.a11y-prof-malvoyance #page .event-bar.event-dashed {
            background-image: repeating-linear-gradient(90deg, transparent, transparent 4px, #FFFF00 4px, #FFFF00 8px) !important;
        }

        body.a11y-prof-malvoyance #page .event-card {
            background-color: #111111 !important;
            border-left: 5px solid var(--event-accent-color) !important;
        }

        body.a11y-prof-malvoyance #page .day.selected-day {
            box-shadow: inset 0 0 0 3px #FFFF00 !important;
        }


        /* --- PROFIL B : PHOTOPHOBIE (Mode Sombre) --- */
        /* On applique le mode sombre à tout le monde SAUF à l'image du tooltip */
        body.a11y-prof-photophobie #page,
        body.a11y-prof-photophobie #page *:not(.event-tooltip-image) {
            background-color: #1a1a1a !important;
            background-image: none !important;
        }

        body.a11y-prof-photophobie #page * {
            color: #e2e8f0 !important;
            border-color: #4a5568 !important;
            box-shadow: none !important;
        }

        body.a11y-prof-photophobie #page a {
            color: #63b3ed !important;
        }

        /* Exceptions Calendrier pour Photophobie */
        body.a11y-prof-photophobie #page .event-bar {
            background-color: var(--event-accent-color) !important;
        }

        body.a11y-prof-photophobie #page .event-bar.event-dashed {
            background-image: repeating-linear-gradient(90deg, transparent, transparent 4px, #ffffff 4px, #ffffff 8px) !important;
        }

        body.a11y-prof-photophobie #page .event-card {
            background-color: #2d3748 !important;
            border-left: 4px solid var(--event-accent-color) !important;
        }

        body.a11y-prof-photophobie #page .event-card h3 {
            color: #ffffff !important;
        }


        /* --- PROFIL C : DALTONISME --- */
        .a11y-screen-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            pointer-events: none;
            z-index: 999998;
        }

        body.a11y-prof-daltonisme .a11y-screen-overlay {
            display: block;
            backdrop-filter: contrast(140%) saturate(130%) !important;
        }

        /* Compensations pour empêcher le filtre de "lessiver" les tons clairs */
        body.a11y-prof-daltonisme #page .event-card {
            /* On force le fond à 22% de couleur (au lieu de 7%) pour qu'il reste visible après le boost de contraste */
            background-color: color-mix(in srgb, var(--event-accent-color) 22%, #ffffff) !important;
            /* On ajoute une fine bordure grise pour bien délimiter la carte si le fond devient trop clair */
            border: 1px solid #cbd5e1 !important;
            border-left: 4px solid var(--event-accent-color) !important;
        }

        /* On force les cases du calendrier à rester bien distinctes */
        body.a11y-prof-daltonisme #page .today {
            background-color: #e2e8f0 !important;
            /* Plus prononcé que le gris d'origine */
        }

        body.a11y-prof-daltonisme #page .other-month {
            background-color: #f1f5f9 !important;
            /* Plus prononcé pour ne pas devenir blanc pur */
        }

        body.a11y-prof-daltonisme #page .day {
            box-shadow: inset -1px 0 0 #cbd5e1, inset 0 -1px 0 #cbd5e1 !important;
            /* Grille plus visible */
        }
    </style>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const toggleBtn = document.getElementById("a11y-toggle-btn");
            const panel = document.getElementById("a11y-panel");
            const body = document.body;

            toggleBtn.addEventListener("click", function () {
                const isOpen = panel.classList.toggle("open");
                toggleBtn.setAttribute("aria-expanded", isOpen);
                panel.setAttribute("aria-hidden", !isOpen);
            });

            const sizeButtons = document.querySelectorAll(".btn-a11y-scale");
            sizeButtons.forEach(btn => {
                btn.addEventListener("click", function () {
                    sizeButtons.forEach(b => b.classList.remove("active"));
                    this.classList.add("active");
                    body.classList.remove("a11y-size-large", "a11y-size-xlarge");
                    const size = this.dataset.size;
                    if (size === "large") body.classList.add("a11y-size-large");
                    if (size === "xlarge") body.classList.add("a11y-size-xlarge");
                    localStorage.setItem("a11y-text-size", size);
                });
            });

            const profileButtons = document.querySelectorAll(".btn-a11y-profile");
            profileButtons.forEach(btn => {
                btn.addEventListener("click", function () {
                    profileButtons.forEach(b => b.classList.remove("active"));
                    this.classList.add("active");
                    body.classList.remove("a11y-prof-malvoyance", "a11y-prof-photophobie", "a11y-prof-daltonisme");
                    const profile = this.dataset.profile;
                    if (profile !== "normal") body.classList.add("a11y-prof-" + profile);
                    localStorage.setItem("a11y-color-profile", profile);
                });
            });

            const savedSize = localStorage.getItem("a11y-text-size");
            if (savedSize) {
                const targetBtn = document.querySelector(`.btn-a11y-scale[data-size="${savedSize}"]`);
                if (targetBtn) targetBtn.click();
            }

            const savedProfile = localStorage.getItem("a11y-color-profile");
            if (savedProfile) {
                const targetBtn = document.querySelector(`.btn-a11y-profile[data-profile="${savedProfile}"]`);
                if (targetBtn) targetBtn.click();
            }
        });
    </script>
    <?php
}

/**
 * CONSOLIDATION DES OPTIMISATIONS DE PERFORMANCE (Intranet)
 * * Ce fichier rassemble, nettoie et sécurise les règles d'inlining CSS,
 * de chargement non bloquant des scripts (JS) et d'autorisations de fichiers.
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sécurité : Sortir si le fichier est appelé directement
}


/* ==========================================================================
   1. OPTIMISATION DES SCRIPTS JAVASCRIPT (ZÉRO BLOCAGE)
   ========================================================================== */

/**
 * Unification du chargement des scripts.
 * Ajoute l'attribut 'defer' pour briser la "chaîne de requêtes critiques" de Lighthouse
 * tout en préservant l'ordre d'exécution pour éviter les bugs.
 */
add_filter('script_loader_tag', 'intranet_optimiser_et_deferer_scripts', 10, 3);

function intranet_optimiser_et_deferer_scripts($tag, $handle, $src)
{
    // RÈGLE 1 : On ne touche JAMAIS aux scripts dans l'administration WordPress
    if (is_admin()) {
        return $tag;
    }

    // RÈGLE 2 : Si le script a déjà été traité (contient déjà defer ou async), on passe
    if (false !== strpos($tag, 'defer') || false !== strpos($tag, 'async')) {
        return $tag;
    }

    // RÈGLE 3 : Application globale du mode 'defer'
    // On l'applique à TOUS les scripts (Astra, tes widgets, Swiper, ET jQuery).
    // Vu que TOUT le monde passe en 'defer', le navigateur les téléchargera en tâche de fond
    // sans bloquer l'affichage, et les exécutera dans l'ordre exact prévu par WordPress.
    return str_replace(' src', ' defer src', $tag);
}

/* * NOTE TECHNIQUE : Pourquoi avoir supprimé "deplacer_jquery_dans_le_footer" ?
 * --------------------------------------------------------------------------
 * Grâce à l'attribut 'defer' appliqué uniformément ci-dessus, jQuery ne bloque plus du tout 
 * le chargement de la page, même s'il reste dans le <head>. 
 * Le laisser à sa place naturelle garantit qu'il se chargera TOUJOURS avant tes scripts de composants,
 * éliminant ainsi à 100% les risques de bugs "jQuery is not defined".
 */


/* ==========================================================================
   2. INJECTION EN LIGNE (INLINE) ULTRA-PRÉCISE (ZÉRO ÉCHAPPE)
   ========================================================================== */
add_filter('style_loader_tag', 'intranet_force_inline_css_tags', 10, 4);

function intranet_force_inline_css_tags($tag, $handle, $src, $media)
{
    if (is_admin()) {
        return $tag;
    }

    // 1. On isole le chemin pur de l'URL (ex: /wp-content/themes/astra/...)
    $url_path = parse_url($src, PHP_URL_PATH);

    if ($url_path && strpos($url_path, '/wp-content/') !== false) {

        // 2. On reconstruit le chemin physique absolu sur ton ordinateur
        $relative_wp_content = substr($url_path, strpos($url_path, 'wp-content/'));
        $local_path = ABSPATH . $relative_wp_content;

        // 3. On vérifie si le fichier existe sur le disque
        if (file_exists($local_path)) {
            $file_size = filesize($local_path);

            // CONDITION : Composant custom OR fichier poids plume (< 2.5 Ko)
            if (strpos($src, '/inc/custom/') !== false || $file_size < 2560) {
                $css_content = file_get_contents($local_path);

                // Transformation en style inline direct
                return "<style id='" . esc_attr($handle) . "-inline-css' media='" . esc_attr($media) . "'>" . $css_content . "</style>";
            }
        }
    }

    return $tag;
}

/* ==========================================================================
   3. AUTORISATIONS DE TÉLÉVERSEMENT (MÉDIATHÈQUE)
   ========================================================================== */

/**
 * Lève la sécurité de WordPress pour te permettre d'ajouter tes polices
 * ultra-compressées (.woff2) directement depuis l'onglet Médias de ton admin.
 */
add_filter('upload_mimes', 'intranet_autoriser_woff2_medias');

function intranet_autoriser_woff2_medias($mimes)
{
    $mimes['woff2'] = 'font/woff2';
    return $mimes;
}

/* ==========================================================================
   4. NETTOYAGE DES STYLES INUTILES (DASHICONS)
   ========================================================================== */
/**
 * Désactive le chargement de dashicons.min.css sur le front-end pour les visiteurs.
 * Élimine instantanément 35 Ko de CSS inutile identifié par Lighthouse.
 */
add_action('wp_enqueue_scripts', 'intranet_retirer_dashicons_front', 100);

function intranet_retirer_dashicons_front()
{
    // Si l'utilisateur est connecté et voit la barre d'administration supérieure, 
    // ou si on est dans le back-office, on garde Dashicons.
    if (is_admin() || is_admin_bar_showing()) {
        return;
    }

    // Sinon, on supprime la feuille de style pour les utilisateurs standards
    wp_dequeue_style('dashicons');
    wp_deregister_style('dashicons');
}

/* ==========================================================================
   5. PRÉCHARGEMENT DES POLICES CRITIQUES (CORRIGÉ ET SANS REDIRECTION)
   ========================================================================== */
add_action('wp_head', 'intranet_precharger_polices_critiques', 1);

function intranet_precharger_polices_critiques()
{
    if (is_admin()) {
        return;
    }

    // On récupère dynamiquement l'URL de base du site (ex: http://localhost:10004)
    // pour éviter les redirections 301 de protocole.
    $site_url = stop_slash(site_url());

    // 💡 Définition des chemins avec les VRAIS noms complets trouvés dans ta console
    // (Ajuste le sous-dossier '/wp-content/uploads/.../' selon l'URL exacte que tu as copiée)
    $path_brandon = '/wp-content/uploads/2026/06/Brandon-Grotesque-light.woff2';
    $path_gill = '/wp-content/uploads/2026/06/Gill-Sans.woff2';

    $url_brandon = $site_url . $path_brandon;
    $url_gill = $site_url . $path_gill;

    // Injection des balises de preload parfaites
    echo '<link rel="preload" href="' . esc_url($url_brandon) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<link rel="preload" href="' . esc_url($url_gill) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}

// Petite fonction de sécurité pour éviter les doubles slashes au cas où
if (!function_exists('stop_slash')) {
    function stop_slash($url)
    {
        return rtrim($url, '/');
    }
}

/**
 * Désactiver jQuery Migrate en front-end pour nettoyer la console
 */
add_action('wp_default_scripts', function ($scripts) {
    if (!is_admin() && !empty($scripts->registered['jquery'])) {
        $scripts->registered['jquery']->deps = array_diff(
            $scripts->registered['jquery']->deps, 
            array('jquery-migrate')
        );
    }
});


