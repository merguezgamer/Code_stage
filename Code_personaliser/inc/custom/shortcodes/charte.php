<?php
// 5. SHORTCODE SIMPLE POUR LE FRONT-END : [charte_informatique]
add_shortcode('charte_informatique', 'intranet_charte_shortcode_rendu');

function intranet_charte_shortcode_rendu() {
    $texte_charte = get_option('intranet_charte_texte', 'Aucune charte rédigée pour le moment.');
    
    // Rendu épuré dans un conteneur blanc élégant
    return '<div class="charte-lecture-front" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 30px; max-width: 850px; margin: 20px auto; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; color: #334155; line-height: 1.6; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);">' . wpautop($texte_charte) . '</div>';
}
