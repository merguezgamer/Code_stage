<?php
/**
 * Enregistre et charge le CSS dédié à la mosaïque de ressources.
 */
function intranet_enqueue_mosaic_assets()
{
    $css_relative_path = '/inc/custom/assets/css/mosaic.css';
    $css_file_path = get_stylesheet_directory() . $css_relative_path;
    $css_uri = get_stylesheet_directory_uri() . $css_relative_path;

    // On vérifie si le fichier existe pour éviter une erreur PHP avec filemtime
    $version = file_exists($css_file_path) ? filemtime($css_file_path) : '1.1.0';

    wp_enqueue_style(
        'resource-mosaic-css',
        $css_uri,
        [],
        $version
    );
}
add_action('wp_enqueue_scripts', 'intranet_enqueue_mosaic_assets');


/**
 * Shortcode [intranet_mosaic_info] pour afficher la mosaïque de ressources compacte avec sous-menus.
 */
function intranet_mosaic_shortcode()
{
    ob_start();
    ?>

    <div class="resource-mosaic-container">
        <h2 class="mosaic-title">Vos Ressources</h2>

        <div class="resource-mosaic-body">
            <div class="resource-mosaic-grid">

                <a href="/tutoriels" class="resource-card resource-card-clickable">
                    <div class="resource-card-header no-border">
                        <div class="resource-card-icon" style="background-color: #ffeef0; color: #ff4d6d;">🗂️</div>
                        <h3 class="resource-card-title">Tutoriels & Guides</h3>
                    </div>
                    <p class="resource-card-desc">Retrouvez tous les tutoriels et guides pour vous aider à utiliser les outils informatiques.</p>
                    <span class="resource-card-action">Y accéder directement →</span>
                </a>

                <a href="/cafe-numerique" class="resource-card resource-card-clickable">
                    <div class="resource-card-header no-border">
                        <div class="resource-card-icon" style="background-color: #ffeef0; color: #ff4d6d;">☕</div>
                        <h3 class="resource-card-title">Café Numérique</h3>
                    </div>
                    <p class="resource-card-desc">Retrouvez tous les supports, présentations et documents partagés lors des sessions du Café Numérique.</p>
                    <span class="resource-card-action">Y accéder directement →</span>
                </a>

                <div class="resource-card">
                    <div class="resource-card-header">
                        <div class="resource-card-icon" style="background-color: #f8fafc; color: #475569;">📦</div>
                        <h3 class="resource-card-title">Formulaires & Demandes</h3>
                    </div>
                    <div class="alert">
                        ⚠️ Les formulaires ne remplacent pas vos demandes d'intervention sur <strong>E-ATAL</strong>
                    </div>
                    <ul class="mosaic-submenu">
                        <li><a href="/formulaire-materiel">💻 Besoins d'équipement ?</a></li>
                        <li><a href="/formulaire-personne">👥 Nouvel  arrivant ?  </a></li>
                    </ul>
                </div>

                <a href="/charte" class="resource-card resource-card-clickable">
                    <div class="resource-card-header no-border">
                        <div class="resource-card-icon" style="background-color: #ffeef0; color: #ff4d6d;">🔒</div>
                        <h3 class="resource-card-title">Charte Informatique</h3>
                    </div>
                    <p class="resource-card-desc">Consultez la charte informatique de la ville de Coulommiers.</p>
                    <span class="resource-card-action">Y accéder directement →</span>
                </a>

                <a href="/feuille-de-route" class="resource-card resource-card-clickable">
                    <div class="resource-card-header no-border">
                        <div class="resource-card-icon" style="background-color: #ffeef0; color: #ff4d6d;">📋</div>
                        <h3 class="resource-card-title">Vos projets</h3>
                    </div>
                    <p class="resource-card-desc">Retrouvez ici les projets informatiques en cours.</p>
                    <span class="resource-card-action">Y accéder directement →</span>
                </a>

            </div>
        </div>
    </div>

    <?php
    return ob_get_clean();
}
add_shortcode('intranet_mosaic_info', 'intranet_mosaic_shortcode');