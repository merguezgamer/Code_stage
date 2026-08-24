<?php
/**
 * Shortcode Avancé Optimisé V2.1 : [intranet_documents]
 * Mode Grille, Paramètres dynamiques, Aperçus HD, Lightbox PDF & Cache intelligent.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('intranet_documents', 'intranet_shortcode_advanced_documents');

// Nettoyage global du cache via versioning automatique
add_action('add_attachment', 'intranet_clear_docs_transient_v2');
add_action('edit_attachment', 'intranet_clear_docs_transient_v2');
add_action('delete_attachment', 'intranet_clear_docs_transient_v2');
function intranet_clear_docs_transient_v2() {
    $version = (int) get_option('intranet_docs_cache_version', 1);
    update_option('intranet_docs_cache_version', $version + 1);
}

function intranet_shortcode_advanced_documents($atts)
{
    // Récupération et nettoyage des attributs du shortcode
    $atts = shortcode_atts(array(
        'categories' => 'tutoriel,guide', // Valeurs par défaut si le paramètre est absent
    ), $atts, 'intranet_documents');

    // Sécurisation et découpage des slugs
    $slugs = array_map('sanitize_title', explode(',', $atts['categories']));
    $slugs = array_filter($slugs);

    if (empty($slugs)) {
        return '<div class="intranet-doc-empty"><p>⚠️ Aucune catégorie valide spécifiée.</p></div>';
    }

    // Génération d'une clé de cache unique basée sur la version globale et les catégories demandées
    $cache_version = get_option('intranet_docs_cache_version', 1);
    $cache_key = 'intra_docs_v2_' . $cache_version . '_' . md5(implode('_', $slugs));
    $cached_data = get_transient($cache_key);

    if (false === $cached_data) {
        
        // Récupération des vrais noms des catégories pour les onglets
        $terms_objects = get_terms(array(
            'taxonomy'   => 'categorie_fichier',
            'slug'       => $slugs,
            'hide_empty' => false,
        ));

        $tabs_data = array();
        if (!is_wp_error($terms_objects) && !empty($terms_objects)) {
            foreach ($terms_objects as $term) {
                $tabs_data[$term->slug] = $term->name;
            }
        } else {
            // Repli si la taxonomie ou les termes n'existent pas encore
            foreach ($slugs as $slug) {
                $tabs_data[$slug] = ucfirst($slug);
            }
        }

        // Requête WP_Query dynamique
        $query = new WP_Query(array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => -1,
            'tax_query'      => array(
                array(
                    'taxonomy' => 'categorie_fichier',
                    'field'    => 'slug',
                    'terms'    => $slugs,
                    'operator' => 'IN'
                ),
            ),
        ));

        $cards_data = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $file_id = get_the_ID();
                $file_path = get_attached_file($file_id);
                
                $preview_img = wp_get_attachment_image_src($file_id, 'large');
                $terms = wp_get_post_terms($file_id, 'categorie_fichier');
                
                $cards_data[] = array(
                    'url'         => wp_get_attachment_url($file_id),
                    'title'       => get_the_title(),
                    'date'        => get_the_date('d/m/Y'),
                    'ext'         => strtoupper(pathinfo($file_path, PATHINFO_EXTENSION)),
                    'size'        => file_exists($file_path) ? size_format(filesize($file_path)) : '',
                    'is_video'    => wp_attachment_is('video', $file_id),
                    'cat_slug'    => !empty($terms) ? $terms[0]->slug : 'inconnu',
                    'cat_name'    => !empty($terms) ? $terms[0]->name : 'Inconnu',
                    'preview_src' => $preview_img ? $preview_img[0] : false
                );
            }
            wp_reset_postdata();
        }

        $cached_data = array(
            'tabs'  => $tabs_data,
            'cards' => $cards_data
        );

        set_transient($cache_key, $cached_data, 12 * HOUR_IN_SECONDS);
    }

    $tabs_data  = $cached_data['tabs'];
    $cards_data = $cached_data['cards'];

    if (empty($cards_data)) {
        return '<div class="intranet-doc-empty"><p>ℹ️ Aucun document ou vidéo n\'est disponible pour cette sélection.</p></div>';
    }

    ob_start();
    ?>

    <style>
        .intranet-docs-container {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            contain: content;
        }

        /* En-tête : Onglets et Recherche */
        .intranet-docs-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .intranet-docs-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .intranet-doc-tab {
            background: transparent;
            border: none;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border-radius: 8px;
            transition: background 0.2s, color 0.2s;
        }

        .intranet-doc-tab:hover {
            background: #e2e8f0;
            color: #334155;
        }

        .intranet-doc-tab.active {
            background: #4f46e5;
            color: white;
            box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        }

        .intranet-docs-search {
            position: relative;
            min-width: 250px;
        }

        .intranet-docs-search input {
            width: 100%;
            padding: 10px 15px 10px 40px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .intranet-docs-search input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .intranet-docs-search svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        /* Grille de cartes */
        .intranet-docs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .intranet-doc-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            position: relative;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            backface-visibility: hidden;
            transform: translateZ(0);
            will-change: transform, box-shadow;
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s, box-shadow 0.25s;
        }

        .intranet-doc-card:hover {
            transform: translateY(-4px);
            border-color: #cbd5e1;
            box-shadow: 0 12px 20px -5px rgba(0,0,0,0.08);
        }

        .intranet-doc-preview {
            position: relative;
            width: 100%;
            height: 180px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-bottom: 1px solid #e2e8f0;
        }

        .intranet-doc-preview.is-loading::after {
            content: "";
            position: absolute;
            top: 0; right: 0; bottom: 0; left: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.6), transparent);
            animation: intranetShimmer 1.6s infinite;
        }

        @keyframes intranetShimmer {
            100% { transform: translateX(100%); }
        }

        .intranet-doc-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top;
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
        }

        .intranet-doc-preview img.is-loaded {
            opacity: 1;
        }

        .intranet-doc-placeholder-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9; /* Sécurité : Couleur de fond par défaut */
            color: #64748b;      /* Sécurité : Couleur d'icône par défaut */
        }
        
        /* Couleurs personnalisées pour les catégories connues */
        .intranet-doc-card[data-category="tutoriel"] .intranet-doc-placeholder-icon {
            background: #eff6ff;
            color: #3b82f6;
        }
        .intranet-doc-card[data-category="guide"] .intranet-doc-placeholder-icon {
            background: #fdf4ff;
            color: #c026d3;
        }

        .intranet-doc-body {
            padding: 15px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .intranet-doc-title {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 42px;
        }

        .intranet-doc-meta {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 12px;
            color: #64748b;
        }

        .intranet-doc-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .intranet-doc-badge {
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            color: #475569;
        }

        .intranet-viewer-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            width: 100% !important;
            height: 100% !important;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 9999999999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            will-change: opacity;
            transition: opacity 0.25s ease;
        }

        .intranet-viewer-overlay.is-active {
            opacity: 1;
            pointer-events: auto;
        }

        .intranet-viewer-container {
            position: relative;
            width: 90%;
            max-width: 1000px;
            height: 85vh;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            transform: scale(0.95);
            will-change: transform;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .intranet-viewer-overlay.is-active .intranet-viewer-container {
            transform: scale(1);
        }

        button.intranet-viewer-close {
            position: absolute !important;
            top: 15px !important;
            right: 15px !important;
            width: 38px !important;
            height: 38px !important;
            min-width: 38px !important;
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15) !important;
            color: #1e293b !important;
            padding: 0 !important;
            z-index: 9999999 !important;
            transition: background 0.2s, color 0.2s, transform 0.2s !important;
        }

        button.intranet-viewer-close:hover {
            background: #f1f5f9 !important;
            color: #ef4444 !important;
            transform: scale(1.05);
        }

        button.intranet-viewer-close svg {
            width: 20px !important;
            height: 20px !important;
            display: block !important;
            pointer-events: none;
        }

        .intranet-viewer-frame {
            width: 100%;
            height: 100%;
            border: none;
            background: #f8fafc;
        }

        body.intranet-viewer-open {
            overflow: hidden;
        }

        @media (max-width: 640px) {
            .intranet-docs-header {
                flex-direction: column;
                align-items: stretch;
            }
            .intranet-viewer-container {
                width: 95%;
                height: 90vh;
            }
        }
    </style>

    <div class="intranet-docs-container">
        <div class="intranet-docs-header">
            <div class="intranet-docs-tabs">
                <button class="intranet-doc-tab active" data-filter="all">Toutes les ressources</button>
                <?php foreach ($tabs_data as $tab_slug => $tab_name): ?>
                    <button class="intranet-doc-tab" data-filter="<?php echo esc_attr($tab_slug); ?>">
                        <?php echo esc_html($tab_name); ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="intranet-docs-search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="intranetDocsSearch" placeholder="Rechercher un document..." autocomplete="off" />
            </div>
        </div>

        <div class="intranet-docs-grid" id="intranetDocsGrid">
            <?php foreach ($cards_data as $card): ?>
                <div class="intranet-doc-card" data-category="<?php echo esc_attr($card['cat_slug']); ?>" data-src="<?php echo esc_url($card['url']); ?>">
                    
                    <div class="intranet-doc-preview <?php echo $card['preview_src'] ? 'is-loading' : ''; ?>">
                        <?php if ($card['preview_src']) : ?>
                            <img data-src="<?php echo esc_url($card['preview_src']); ?>" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 10'%3E%3C/svg%3E" alt="<?php echo esc_attr($card['title']); ?>" class="intranet-lazy-img" />
                        <?php else : ?>
                            <div class="intranet-doc-placeholder-icon">
                                <?php if ($card['is_video']): ?>
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
                                <?php else: ?>
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="intranet-doc-body">
                        <div class="intranet-doc-title" title="<?php echo esc_attr($card['title']); ?>">
                            <?php echo esc_html($card['title']); ?>
                        </div>
                        <div class="intranet-doc-meta">
                            <div class="intranet-doc-meta-row">
                                <span class="intranet-doc-badge"><?php echo esc_html($card['ext']); ?></span>
                                <?php if ($card['size']): ?>
                                    <span><?php echo esc_html($card['size']); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="intranet-doc-meta-row" style="border-top: 1px solid #f1f5f9; padding-top: 6px; margin-top: 4px;">
                                <span><?php echo esc_html($card['cat_name']); ?></span>
                                <span><?php echo esc_html($card['date']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div id="intranetDocsNoResult" style="display: none; text-align: center; padding: 40px; color: #64748b; background: #f8fafc; border-radius: 12px; margin-top: 20px;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 15px; opacity: 0.5;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <p style="margin: 0; font-size: 16px;">Aucun document ne correspond à votre recherche.</p>
        </div>
    </div>

    <div class="intranet-viewer-overlay" id="intranetViewerOverlay">
        <div class="intranet-viewer-container">
            <button class="intranet-viewer-close" id="intranetViewerClose" title="Fermer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
            <iframe class="intranet-viewer-frame" id="intranetViewerFrame" src="" allow="autoplay"></iframe>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.intranet-doc-tab');
            const cards = document.querySelectorAll('.intranet-doc-card');
            const searchInput = document.getElementById('intranetDocsSearch');
            const noResultMsg = document.getElementById('intranetDocsNoResult');
            
            const overlay = document.getElementById('intranetViewerOverlay');
            const viewerFrame = document.getElementById('intranetViewerFrame');
            const viewerClose = document.getElementById('intranetViewerClose');

            if (overlay) {
                document.body.appendChild(overlay);
            }

            function debounce(func, wait) {
                let timeout;
                return function(...args) {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, args), wait);
                };
            }
            
            function filterDocuments() {
                const activeFilter = document.querySelector('.intranet-doc-tab.active').getAttribute('data-filter');
                const searchQuery = searchInput.value.toLowerCase().trim();
                let visibleCount = 0;

                cards.forEach(card => {
                    const category = card.getAttribute('data-category');
                    const title = card.querySelector('.intranet-doc-title').textContent.toLowerCase();
                    
                    const matchesCategory = (activeFilter === 'all' || category === activeFilter);
                    const matchesSearch = title.includes(searchQuery);

                    if (matchesCategory && matchesSearch) {
                        card.style.display = 'flex';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                noResultMsg.style.display = (visibleCount === 0) ? 'block' : 'none';
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    tabs.forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    filterDocuments();
                });
            });

            searchInput.addEventListener('input', debounce(filterDocuments, 150));

            const lazyImages = document.querySelectorAll('.intranet-lazy-img');
            
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            const previewContainer = img.closest('.intranet-doc-preview');
                            img.src = img.getAttribute('data-src');
                            
                            img.addEventListener('load', function() {
                                img.classList.add('is-loaded');
                                if (previewContainer) {
                                    previewContainer.classList.remove('is-loading');
                                }
                            });
                            observer.unobserve(img);
                        }
                    });
                }, {
                    rootMargin: '100px 0px'
                });

                lazyImages.forEach(img => imageObserver.observe(img));
            } else {
                lazyImages.forEach(img => {
                    img.src = img.getAttribute('data-src');
                    img.classList.add('is-loaded');
                    const container = img.closest('.intranet-doc-preview');
                    if (container) container.classList.remove('is-loading');
                });
            }

            cards.forEach(card => {
                card.addEventListener('click', function() {
                    const fileUrl = this.getAttribute('data-src');
                    if (fileUrl) {
                        viewerFrame.setAttribute('src', fileUrl);
                        overlay.classList.add('is-active');
                        document.body.classList.add('intranet-viewer-open');
                    }
                });
            });

            function closeViewer() {
                overlay.classList.remove('is-active');
                document.body.classList.remove('intranet-viewer-open');
                viewerFrame.setAttribute('src', '');
            }

            viewerClose.addEventListener('click', closeViewer);
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) closeViewer();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && overlay.classList.contains('is-active')) closeViewer();
            });
        });
    </script>
    <?php
    return ob_get_clean();
}