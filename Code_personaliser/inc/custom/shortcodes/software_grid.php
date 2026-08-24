<?php


// 2. LE SHORTCODE
function software_grid_shortcode()
{
    // 1. Récupérer l'utilisateur actuel
    $current_user = wp_get_current_user();
    if (!$current_user->ID) return ''; // Si pas connecté, on n'affiche rien

    // 2. RÉCUPÉRATION DES DROITS (Rôles WP + Groupes AD décodés)
    $user_roles = (array) $current_user->roles; 

    // Récupération de la chaîne JSON stockée par le SSO
    $ad_groups_json = get_user_meta($current_user->ID, 'ad_groups', true);
    $user_groups    = !empty($ad_groups_json) ? json_decode($ad_groups_json, true) : [];

    // Sécurité si le décodage renvoie autre chose qu'un tableau
    if (!is_array($user_groups)) {
        $user_groups = [];
    }

    // Fusion du rôle de base (subscriber) et des attributs AD (dsi, urbanisme...)
    $user_flags = array_merge($user_roles, $user_groups);

    // Passage en minuscules pour s'assurer que la casse corresponde
    $user_flags_lowercase = array_map('strtolower', $user_flags);

    // Log de contrôle (visible dans wp-content/debug.log)
    error_log('[GRID-DEBUG] Liste finale des droits décodés : ' . print_r($user_flags_lowercase, true));

    // 3. LA BASE DE DONNÉES DES LOGICIELS
    $all_softwares = [
        [
            'name'      => 'CIRIL',
            'url'       => 'http://192.168.7.5/',
            'img'       => content_url('/uploads/2026/06/LOGO_CIRIL.png'),
            'roles'     => [], // Vide = Commun (Toujours affiché)
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'E-ATAL',
            'url'       => 'https://aductis.berger-levrault.fr/Coulommiers/home/index.jsp',
            'img'       => content_url('/uploads/2026/06/LOGO_e-ATAL.png'),
            'roles'     => [], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'actes-OFFICE',
            'url'       => 'https://blauth.berger-levrault.com/auth/realms/saas/protocol/openid-connect/auth?response_type=code&amp;client_id=BL_ACTES_OFFICE&amp;scope=openid&amp;state=TiqUMioir5GQDuHUhwfO205TBwlI1z8r48ytLTd_n28%3D&amp;redirect_uri=https://actesoffice.berger-levrault.com/login/oauth2/code/BLAuth&amp;nonce=ZRgkBInhtTxbQNJZf_BJTF0d5kWHx46uakmwTaALPSk',
            'img'       => '',
            'roles'     => [], 
            'only_logo' => false,
            'is_text'   => true,
            'bg_color'  => 'rgba(255, 197, 15, 0.87)'
        ],
        [
            'name'      => '3CX',
            'url'       => 'https://coulommiers.my3cx.fr/',
            'img'       => content_url('/uploads/2026/06/LOGO_3CX_r.png'),
            'roles'     => [], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'CART@DS',
            'url'       => 'https://cacpb.geosphere.fr/adscs/Login?ReturnUrl=%2Fadscs%2F',
            'img'       => 'https://cacpb.geosphere.fr/adscs/App_Themes/Defaut/images/Brand/cartads-logo%20bleu.svg',
            'roles'     => ['urbanisme','service technique'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'RHAPSODIE',
            'url'       => 'https://coulommiers.rhapsodie.online',
            'img'       => content_url('/uploads/2026/06/apple-touch-icon-120x120-precomposed.png'),
            'roles'     => ['rh'], 
            'only_logo' => false,
            'is_text'   => true,
            'bg_color'  => '#1f2a7a'
        ],
        [
            'name'      => 'WEBMAIL',
            'url'       => 'https://outlook.office.com',
            'img'       => content_url('/uploads/2026/06/LOGO_M365_2-scaled.avif'),
            'roles'     => [], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'ARPEGE',
            'url'       => 'https://concerto.arpege.fr/coulommiers/ConcertoScolaire/#/login',
            'img'       => content_url('/uploads/2026/06/LOGO_ARPEGE.png'),
            'roles'     => ['Scolaire'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'YPOK',
            'url'       => 'https://coulommiers.ypok.pm',
            'img'       => content_url('/uploads/2026/06/LOGO_YPOK.png'),
            'roles'     => ['Police municipale'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'Fast',
            'url'       => 'https://www.fast-docaposte.fr/espace-clients/',
            'img'       => content_url('/uploads/2026/06/LOGO_Fast-scaled.png'),
            'roles'     => [], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'DECALOG',
            'url'       => 'http://sigb05.decalog.net',
            'img'       => 'https://www.decalog.net/wp-content/uploads/2023/01/cropped-LogDecalogCarre.jpg',
            'roles'     => ['BIB'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'rodrigue',
            'url'       => './tse/rodrigue.RDP',
            'img'       => 'https://www.rodrigue-solution.com/images/rodrigue_logo_full_color.svg',
            'roles'     => ['OFT'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'VCENTER',
            'url'       => 'https://REMPLACER_SERVEUR_VCENTER_FAUX',
            'img'       => 'https://p7.hiclipart.com/preview/896/165/228/vmware-vsphere-vmware-esxi-virtual-machine-host-high-definition.jpg',
            'roles'     => ['DSI'], 
            'only_logo' => false,
            'is_text'   => true,
            'bg_color'  => '#1f2a7a'
        ],
        [
            'name'      => 'HUAWEI',
            'url'       => 'https://weu.naas.huawei.com',
            'img'       => 'https://tse2.mm.bing.net/th/id/OIP.UBbKy3eEnFgTed7ozgDUsgHaFj?rs=1&pid=ImgDetMain&o=7&rm=3',
            'roles'     => ['DSI'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'WATCHGUARD CAD',
            'url'       => 'https://192.168.14.20:8080',
            'img'       => '',
            'roles'     => ['DSI'], 
            'only_logo' => false,
            'is_text'   => true,
            'bg_color'  => '#e03131'
        ],
        [
            'name'      => 'WATCHGUARD PAD',
            'url'       => 'https://192.168.14.28:8080',
            'img'       => '',
            'roles'     => ['DSI'], 
            'only_logo' => false,
            'is_text'   => true,
            'bg_color'  => '#e03131'
        ],
        [
            'name'      => 'HPE IMC',
            'url'       => 'http://REMPLACER_SERVEUR_IMC_FAUX:8080',
            'img'       => 'https://logos-world.net/wp-content/uploads/2025/08/Hewlett-Packard-Enterprise-Logo-New.png',
            'roles'     => ['DSI'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'ZABBIX',
            'url'       => 'http://srv-zabbix-01/zabbix/',
            'img'       => 'https://w7.pngwing.com/pngs/467/872/png-transparent-zabbix-hd-logo.png',
            'roles'     => ['DSI'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'WITHSECURE',
            'url'       => 'https://elements.withsecure.com',
            'img'       => 'https://vectorseek.com/wp-content/uploads/2023/12/WithSecure-Logo-Vector.svg-.png',
            'roles'     => ['DSI'], 
            'only_logo' => true,
            'is_text'   => false
        ],
        [
            'name'      => 'Hornet Security',
            'url'       => 'https://cp.hornetsecurity.com/login',
            'img'       => 'https://kt-edv.de/wp-content/uploads/2022/11/logo-hornetsecurity-1024x516.png',
            'roles'     => ['DSI'], 
            'only_logo' => true,
            'is_text'   => false
        ],
    ];

    // 4. SEPARATION : COMMUNS D'UN CÔTÉ, RESTREINTS DE L'AUTRE
    $common_softwares   = [];
    $restricted_softwares = [];

    foreach ( $all_softwares as $soft ) {
        // Sans rôle = accessible à tous
        if ( empty( $soft['roles'] ) ) {
            $common_softwares[] = $soft;
        } 
        // Si l'utilisateur est administrateur WP natif, il voit tout
        elseif ( in_array( 'administrator', $user_flags_lowercase ) ) {
            $restricted_softwares[] = $soft;
        } 
        // Vérification par intersection insensible à la casse
        else {
            $soft_roles_lowercase = array_map('strtolower', $soft['roles']);
            
            if ( ! empty( array_intersect( $user_flags_lowercase, $soft_roles_lowercase ) ) ) {
                $restricted_softwares[] = $soft;
            }
        }
    }

    // 5. DECOUPAGE DES LOGICIELS VISIBLES (6 premiers dans la grille, le reste au menu)
    $visible_softwares  = array_merge( $common_softwares, $restricted_softwares );
    
    $grid_softwares     = array_slice( $visible_softwares, 0, 6 );
    $dropdown_softwares = array_slice( $visible_softwares, 6 );

    ob_start();
    ?>
    <div class="software-container">
        <div class="software-grid" role="list">
            <?php foreach ( $grid_softwares as $soft ) : ?>
                <a href="<?php echo esc_url( $soft['url'] ); ?>" 
                   class="software-card <?php echo $soft['only_logo'] ? 'only-logo' : ''; ?>" 
                   target="_blank"
                   role="listitem" 
                   aria-label="<?php echo esc_attr( $soft['name'] ); ?>">
                    
                    <?php if ( $soft['is_text'] ) : ?>
                        <?php $bg = isset($soft['bg_color']) ? $soft['bg_color'] : '#333'; ?>
                        <span style="background-color: <?php echo esc_attr($bg); ?>; padding: 4px 8px; border-radius: 4px;">
                            <?php echo esc_html( $soft['name'] ); ?>
                        </span>
                    <?php else : ?>
                        <img src="<?php echo esc_url( $soft['img'] ); ?>" alt="<?php echo esc_attr( $soft['name'] ); ?>" loading="lazy">
                        <?php if ( ! $soft['only_logo'] ) : ?>
                            <span><?php echo esc_html( $soft['name'] ); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>

                </a>
            <?php endforeach; ?>
        </div>

        <?php if ( ! empty( $dropdown_softwares ) ) : ?>
            <div class="dropdown">
                <button class="dropdown-button">
                    <span>Vos Logiciels</span>
                    <svg class="dropdown-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#1f2a7a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>

                <ul class="dropdown-menu">
                    <?php foreach ( $dropdown_softwares as $soft ) : ?>
                        <li>
                            <a href="<?php echo esc_url( $soft['url'] ); ?>" target="_blank" class="<?php echo $soft['only_logo'] ? 'only-logo' : ''; ?>">
                                <?php if ( $soft['is_text'] ) : ?>
                                    <span><?php echo esc_html( $soft['name'] ); ?></span>
                                <?php else : ?>
                                    <img src="<?php echo esc_url( $soft['img'] ); ?>" alt="<?php echo esc_attr( $soft['name'] ); ?>">
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('software_grid', 'software_grid_shortcode');