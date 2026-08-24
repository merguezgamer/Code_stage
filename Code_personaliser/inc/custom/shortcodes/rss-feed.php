<?php
/**
 * Shortcode et parseur de flux RSS (rss-feed)
 *
 * Télécharge un flux RSS distant, extrait l'image principale (enclos, media thumbnail ou contenu HTML),
 * formate les titres, dates et résumés des actualités et applique une mise en cache transitoire.
 *
 * @package child-astra
 */

if (!defined('ABSPATH')) {
    exit; // Sortir si le fichier est appelé directement
}

add_shortcode('rss_flux', 'intranet_rss_flux_shortcode');

/* ==========================================================================
   1. EXTRACTEUR D'IMAGE RSS
   ========================================================================== */

function intranet_rss_get_image($item, $default)
{
    // 1. Analyse du contenu HTML à la recherche d'une balise <img>
    $html = $item->get_content();
    if ($html) {
        if (preg_match('/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $html, $matches)) {
            return esc_url($matches[1]);
        }
        if (preg_match('/<img[^>]+data-src=[\'"]([^\'"]+)[\'"]/i', $html, $matches)) {
            return esc_url($matches[1]);
        }
    }

    // 2. Recherche d'un nœud Media RSS officiel (<media:thumbnail>)
    $media = $item->get_item_tags('http://search.yahoo.com/mrss/', 'thumbnail');
    if (!empty($media[0]['attribs']['']['url'])) {
        return esc_url($media[0]['attribs']['']['url']);
    }

    // 3. Parcours des enclosures de fichiers joints
    $enclosures = $item->get_enclosures();
    if (!empty($enclosures)) {
        foreach ($enclosures as $enc) {
            if ($enc->get_type() && strpos($enc->get_type(), 'image/') === 0) {
                return esc_url($enc->get_link());
            }
        }
    }
    return esc_url($default);
}

/* ==========================================================================
   1B. MISE EN CACHE LOCALE DES IMAGES DISTANTES (Nouveau)
   ========================================================================== */

function intranet_localiser_image_rss($url_distante)
{
    // Si l'URL est vide ou pointe déjà vers le serveur local, on la renvoie directement
    if (empty($url_distante) || strpos($url_distante, 'localhost') !== false || strpos($url_distante, '127.0.0.1') !== false) {
        return $url_distante;
    }

    $upload_dir = wp_upload_dir();

    // On extrait l'extension d'origine (.png, .jpg...) pour rester propre
    $ext = pathinfo(parse_url($url_distante, PHP_URL_PATH), PATHINFO_EXTENSION);
    if (empty($ext)) {
        $ext = 'jpg';
    }

    // Nom unique basé sur l'URL de l'image
    $nom_fichier = md5($url_distante) . '.' . $ext;
    $chemin_local = $upload_dir['basedir'] . '/cache_rss/' . $nom_fichier;
    $url_locale = $upload_dir['baseurl'] . '/cache_rss/' . $nom_fichier;

    // Création du sous-dossier s'il n'existe pas encore
    if (!file_exists($upload_dir['basedir'] . '/cache_rss/')) {
        wp_mkdir_p($upload_dir['basedir'] . '/cache_rss/');
    }

    // Si l'image n'est pas encore sur ton PC, on va la chercher
    if (!file_exists($chemin_local)) {
        require_once ABSPATH . 'wp-admin/includes/file.php';

        // 💡 ASTUCE LOCALHOST : On désactive temporairement la vérification SSL 
        // pour forcer le téléchargement même si le serveur local n'est pas configuré pour le HTTPS externe
        add_filter('https_ssl_verify', '__return_false');
        add_filter('https_local_ssl_verify', '__return_false');

        $fichier_temp = download_url($url_distante);

        // On réactive immédiatement la sécurité SSL pour le reste de WordPress
        remove_filter('https_ssl_verify', '__return_false');
        remove_filter('https_local_ssl_verify', '__return_false');

        if (!is_wp_error($fichier_temp)) {
            copy($fichier_temp, $chemin_local);
            @unlink($fichier_temp); // Nettoyage du fichier temporaire système
        } else {
            // En cas de vrai problème réseau, on loggue l'erreur et on utilise le fallback
            error_log('Erreur de téléchargement RSS Image: ' . $fichier_temp->get_error_message());
            return $url_distante;
        }
    }

    return $url_locale;
}

/* ==========================================================================
   2. RENDU DU SHORTCODE [rss_flux]
   ========================================================================== */

function intranet_rss_flux_shortcode($atts)
{
    $atts = shortcode_atts(
        [
            'url' => '',
            'items' => 3,
            'title' => '',
            'show_date' => 'yes',
            'excerpt' => 'yes',
            'target' => '_blank',
            'default_image' => 'https://placehold.co/300x300',
            'cache_time' => 1440, // 1440 minutes = 24 heures par défaut
        ],
        $atts,
        'rss_flux'
    );

    $url = esc_url_raw(trim($atts['url']));
    if (empty($url)) {
        return '<div class="rss-error">' . esc_html__('URL de flux RSS manquante.', 'astra') . '</div>';
    }

    // Clé de cache unique basée sur l'URL et les paramètres du shortcode
    $cache_key = 'rss_ui_v2_' . md5($url . $atts['items'] . $atts['title']);

    // Enqueue du CSS (intercepté automatiquement par le hook inline de ton loader.php)
    wp_enqueue_style(
        'intranet-rss-css',
        get_stylesheet_directory_uri() . '/inc/custom/assets/css/rss-feed.css',
        [],
        filemtime(get_stylesheet_directory() . '/inc/custom/assets/css/rss-feed.css')
    );

    // 1. VÉRIFICATION DU CACHE GLOBAL (HTML déjà généré)
    if ($atts['cache_time'] > 0) {
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached; // On renvoie directement le HTML stocké, zéro calcul !
        }
    }

    if (!function_exists('fetch_feed')) {
        require_once ABSPATH . WPINC . '/feed.php';
    }

    // 2. ALIGNEMENT DU CACHE INTERNE DE WORDPRESS
    $custom_lifetime = sprintf('%d', absint($atts['cache_time']) * MINUTE_IN_SECONDS);
    $set_lifetime = function () use ($custom_lifetime) {
        return $custom_lifetime;
    };
    add_filter('wp_feed_cache_transient_lifetime', $set_lifetime);

    $feed = fetch_feed($url);

    // On retire le filtre immédiatement après pour ne pas impacter d'autres flux du site
    remove_filter('wp_feed_cache_transient_lifetime', $set_lifetime);

    if (is_wp_error($feed) || !$feed) {
        return '<div class="rss-error">' . esc_html__('Impossible de charger le flux RSS distant.', 'astra') . '</div>';
    }

    $items = $feed->get_items(0, min(10, absint($atts['items'])));

    if (empty($items)) {
        return '<div class="rss-empty">' . esc_html__('Aucun article trouvé dans ce flux.', 'astra') . '</div>';
    }

    $title = !empty($atts['title']) ? $atts['title'] : $feed->get_title();

    ob_start();
    ?>
    <div class="rss-ui">
        <?php if ($title): ?>
            <div class="rss-ui__header">
                <h2><?php echo esc_html($title); ?></h2>
                <button class="obc-btn obc-btn-primary"
                    onclick="window.open('https://www.coulommiers.fr/sujets/actualites/', '_blank')">
                    accéder à la page des actualités
                </button>
            </div>
        <?php endif; ?>

        <div class="rss-ui__list">
            <?php foreach ($items as $item): ?>
                <?php
                $t = $item->get_title();
                $l = $item->get_permalink();
                $d = $item->get_date('d/m/Y');
                $content = $item->get_description();

                if (empty($content)) {
                    $content = $item->get_content();
                }

                $excerpt = '';
                if ('yes' === $atts['excerpt']) {
                    $excerpt = wp_trim_words(wp_strip_all_tags($content), 22);
                }

                // Extraction de l'image distante puis conversion en copie locale mise en cache
                $image_distante = intranet_rss_get_image($item, esc_url_raw($atts['default_image']));
                $image = intranet_localiser_image_rss($image_distante);
                ?>
                <article class="rss-ui__item">
                    <a href="<?php echo esc_url($l); ?>" target="<?php echo esc_attr($atts['target']); ?>"
                        rel="noopener noreferrer" class="rss-ui__link">

                        <div class="rss-ui__img">
                            <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($t); ?>" loading="lazy">
                        </div>

                        <div class="rss-ui__content">
                            <div class="rss-ui__title">
                                <?php echo esc_html($t); ?>
                            </div>

                            <?php if ('yes' === $atts['show_date']): ?>
                                <div class="rss-ui__date">
                                    📅 <?php echo esc_html($d); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($excerpt)): ?>
                                <div class="rss-ui__excerpt">
                                    <?php echo esc_html($excerpt); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    $output = ob_get_clean();

    // 3. SAUVEGARDE DU HTML DANS LE TRANSIENT GLOBAL
    if ($atts['cache_time'] > 0) {
        set_transient($cache_key, $output, MINUTE_IN_SECONDS * absint($atts['cache_time']));
    }

    return $output;
}