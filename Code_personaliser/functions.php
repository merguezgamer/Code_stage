<?php
/**
 * Astra Child Theme functions and definitions
 * ===== VERSION DEBUG =====
 * Chaque bloc est isolé avec try/catch + error_log pour identifier
 * précisément quelle fonction casse le rendu du site.
 * Une fois le coupable trouvé, remets le fichier original et corrige
 * seulement cette partie — ne garde pas cette version en prod.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------
// Petit helper de log pour tracer chaque étape avec un timestamp précis
// ---------------------------------------------------------------------
function debug_step($label) {
    error_log('[DEBUG-STEP] ' . microtime(true) . ' | ' . $label . ' | URI=' . ($_SERVER['REQUEST_URI'] ?? 'n/a'));
}

debug_step('DEBUT functions.php');

// ---------------------------------------------------------------------
// 1. CSS thème enfant
// ---------------------------------------------------------------------
debug_step('AVANT astra_child_enqueue_styles');
function astra_child_enqueue_styles()
{
    wp_enqueue_style('astra-child-theme-css', get_stylesheet_directory_uri() . '/style.css', array('astra-theme-css'), '1.0.0');
}
add_action('wp_enqueue_scripts', 'astra_child_enqueue_styles', 15);
debug_step('APRES astra_child_enqueue_styles');

// ---------------------------------------------------------------------
// 3. Loader personnalisé — on vérifie que le fichier existe avant include
// ---------------------------------------------------------------------
debug_step('AVANT require loader.php');
$loader_path = get_stylesheet_directory() . '/inc/custom/loader.php';
if (file_exists($loader_path)) {
    require_once $loader_path;
    debug_step('APRES require loader.php - OK');
} else {
    error_log('[DEBUG-STEP] ❌ FICHIER MANQUANT : ' . $loader_path);
}

// ---------------------------------------------------------------------
// 4. Backoffice — idem, on vérifie l'existence des fichiers
// ---------------------------------------------------------------------
debug_step('AVANT require editeur.php');
$editeur_path = get_stylesheet_directory() . '/inc/custom/assets/backoffice/editeur.php';
if (file_exists($editeur_path)) {
    require_once $editeur_path;
    debug_step('APRES require editeur.php - OK');
} else {
    error_log('[DEBUG-STEP] ❌ FICHIER MANQUANT : ' . $editeur_path);
}

debug_step('AVANT require info.php');
$info_path = get_stylesheet_directory() . '/inc/custom/assets/backoffice/info.php';
if (file_exists($info_path)) {
    require_once $info_path;
    debug_step('APRES require info.php - OK');
} else {
    error_log('[DEBUG-STEP] ❌ FICHIER MANQUANT : ' . $info_path);
}

// ---------------------------------------------------------------------
// Skip link
// ---------------------------------------------------------------------
add_action('wp_body_open', 'ajouter_skip_link_plan_du_site', 1000);
function ajouter_skip_link_plan_du_site()
{
    echo '<a class="lien-evitement-plan" href="' . esc_url(home_url('/plan-site/')) . '">Aller au plan du site</a>';
}


/* ==========================================================================
   SSO TRANSPARENT — VERSION DEBUG AVEC ISOLATION COMPLETE
   ========================================================================== */

add_action('init', 'wamp_sso_auto_login_and_sync');

function wamp_sso_auto_login_and_sync() {
    debug_step('SSO: entree fonction');

    // Garde-fou n°1 : extension LDAP absente -> on sort proprement au lieu de fatal error
    if (!function_exists('ldap_connect')) {
        error_log('[SSO-DEBUG] ❌❌❌ EXTENSION LDAP NON CHARGEE - SSO desactive, on continue le rendu normal.');
        return;
    }

    if (
        is_user_logged_in() ||
        (defined('DOING_AJAX') && DOING_AJAX) ||
        (defined('DOING_CRON') && DOING_CRON) ||
        (defined('REST_REQUEST') && REST_REQUEST) ||
        $GLOBALS['pagenow'] === 'wp-login.php'
    ) {
        debug_step('SSO: sortie anticipee (deja connecte / ajax / cron / rest / login page)');
        return;
    }

    $windows_upn = '';
    if (!empty($_SERVER['REMOTE_USER'])) {
        $windows_upn = $_SERVER['REMOTE_USER'];
    } elseif (!empty($_SERVER['PHP_AUTH_USER'])) {
        $windows_upn = $_SERVER['PHP_AUTH_USER'];
    } elseif (!empty($_SERVER['REDIRECT_REMOTE_USER'])) {
        $windows_upn = $_SERVER['REDIRECT_REMOTE_USER'];
    }

    error_log('[SSO-DEBUG] Valeur brute reçue : ' . ($windows_upn ?: 'VIDE'));

    // Garde-fou n°2 : si vide, on sort. C'est le cas normal pour 99% des visiteurs
    // publics d'un intranet sans header Apache REMOTE_USER (visiteur externe, bot, etc.)
    if (empty($windows_upn) || substr($windows_upn, -1) === '$') {
        debug_step('SSO: pas de REMOTE_USER exploitable, sortie normale');
        return;
    }

    if (strpos($windows_upn, '\\') !== false) {
        $parts       = explode('\\', $windows_upn);
        $windows_upn = end($parts);
    }

    $parts_email = explode('@', $windows_upn);
    $sam_account = strtolower(trim($parts_email[0]));

    if (strpos($windows_upn, '@') === false) {
        $windows_upn = $sam_account . '@EXEMPLE.LOCAL';
        error_log('[SSO-DEBUG] UPN reconstruit : ' . $windows_upn);
    }

    error_log('[SSO-DEBUG] sAMAccountName : ' . $sam_account . ' | UPN : ' . $windows_upn);

    $user = get_user_by('email', $windows_upn);

    if (!$user) {
        error_log("======= [SSO-UPN] Premier accès pour : $windows_upn. Tentative de création... =======");
        debug_step('SSO: AVANT intranet_create_user_from_ad_upn');
        $user = intranet_create_user_from_ad_upn($sam_account, $windows_upn);
        debug_step('SSO: APRES intranet_create_user_from_ad_upn - resultat=' . ($user ? 'user_obj' : 'false'));
    } else {
        error_log("[SSO-DEBUG] Compte existant trouvé, tentative de sync pour : $windows_upn");
        debug_step('SSO: AVANT intranet_sync_existing_user_from_ad_upn');
        intranet_sync_existing_user_from_ad_upn($user, $sam_account);
        debug_step('SSO: APRES intranet_sync_existing_user_from_ad_upn');
    }

    if ($user && !is_wp_error($user)) {
        // Garde-fou n°3 anti-boucle : si on est déjà en train de traiter une
        // redirection SSO sur cette même requête, on ne reredirige pas indéfiniment.
        if (!empty($_COOKIE['sso_redirect_guard'])) {
            error_log('[SSO-DEBUG] ⚠️ Boucle de redirection detectee et stoppee.');
            debug_step('SSO: BOUCLE STOPPEE');
            setcookie('sso_redirect_guard', '', time() - 3600, '/');
            return;
        }
        setcookie('sso_redirect_guard', '1', time() + 10, '/');

        debug_step('SSO: AVANT wp_set_auth_cookie + redirect');
        wp_clear_auth_cookie();
        wp_set_current_user($user->ID, $user->user_login);
        wp_set_auth_cookie($user->ID, true);
        do_action('wp_login', $user->user_login, $user);
        wp_safe_redirect($_SERVER['REQUEST_URI']);
        exit;
    }

    debug_step('SSO: fin de fonction sans redirection (user invalide ou wp_error)');
}

function intranet_extract_groups_from_memberof($memberof_array) {
    if (empty($memberof_array)) return [];

    $mapping = [
//Groupe ad remplacer 
        'AGENTS' => 'agents',
        'ADMIN' => 'administrateurs',
        'RH' => 'ressources_humaines',
        'COMPTA' => 'comptabilite',
        'COMMUNICATION' => 'communication',
        'DIRECTION' => 'direction',
        'TECHNIQUE' => 'technique',
        'CULTUREL' => 'culturel',
        'SPORTIF' => 'sportif',
    ];

    $found = [];

    if (!is_array($memberof_array)) {
        $memberof_array = [$memberof_array];
    }

    foreach ($memberof_array as $group_dn) {
        if (preg_match('/^(CN=[^,]+)/i', trim($group_dn), $matches)) {
            $cn = strtoupper($matches[1]);
            foreach ($mapping as $keyword => $label) {
                $keyword_upper = strtoupper($keyword);
                if (strpos($cn, $keyword_upper) !== false) {
                    if (!in_array($label, $found)) {
                        $found[] = $label;
                    }
                }
            }
        }
    }

    return $found;
}

function intranet_parse_memberof($entry) {
    $memberof = [];
    $entry_lowercase = array_change_key_case($entry, CASE_LOWER);

    if (!empty($entry_lowercase['memberof'])) {
        $mo_field = $entry_lowercase['memberof'];
        if (is_array($mo_field) && isset($mo_field['count'])) {
            for ($i = 0; $i < $mo_field['count']; $i++) {
                $memberof[] = $mo_field[$i];
            }
        } elseif (is_array($mo_field)) {
            $memberof = array_filter($mo_field);
        } else {
            $memberof[] = $mo_field;
        }
    }
    return $memberof;
}

function intranet_create_user_from_ad_upn($sam_account, $full_upn) {
    debug_step('LDAP-CREATE: entree');
    $base_dn         = 'DC=EXEMPLE,DC=LOCAL';
    $ldap_admin_user = 'COMPTE_DE_SERVICE_FAUX@EXEMPLE.LOCAL';
    $ldap_admin_pass = 'MOT_DE_PASSE_DU_COMPTE_DE_SERVICE_FAUX';

    try {
        $ldap_conn = @ldap_connect('ldap://REMPLACER_PAR_SERVEUR_LDAP_FAUX');
        if (!$ldap_conn) {
            error_log('[LDAP-DEBUG] ❌ Échec de connexion physique au serveur AD.');
            debug_step('LDAP-CREATE: echec connect');
            return false;
        }

        ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap_conn, LDAP_OPT_NETWORK_TIMEOUT, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_TIMELIMIT, 3);

        if (!@ldap_bind($ldap_conn, $ldap_admin_user, $ldap_admin_pass)) {
            error_log('[LDAP-DEBUG] ❌ Échec du BIND. Code erreur AD : ' . ldap_error($ldap_conn));
            debug_step('LDAP-CREATE: echec bind');
            @ldap_unbind($ldap_conn);
            return false;
        }

        $filter     = '(sAMAccountName=' . $sam_account . ')';
        $attributes = ['givenname', 'sn', 'mail', 'title', 'telephonenumber', 'mobile', 'thumbnailphoto', 'memberof'];

        $search = @ldap_search($ldap_conn, $base_dn, $filter, $attributes);
        if (!$search) {
            error_log('[LDAP-DEBUG] ❌ Erreur de recherche : ' . ldap_error($ldap_conn));
            debug_step('LDAP-CREATE: echec search');
            @ldap_unbind($ldap_conn);
            return false;
        }

        $entries = ldap_get_entries($ldap_conn, $search);
        if (!isset($entries['count']) || $entries['count'] === 0) {
            error_log('[LDAP-DEBUG] ❌ Aucun utilisateur trouvé pour : ' . $sam_account);
            debug_step('LDAP-CREATE: aucun resultat');
            @ldap_unbind($ldap_conn);
            return false;
        }

        $e        = $entries[0];
        $prenom   = isset($e['givenname'][0]) ? ucwords(strtolower($e['givenname'][0])) : '';
        $nom      = isset($e['sn'][0]) ? strtoupper($e['sn'][0]) : '';
        $email    = isset($e['mail'][0]) ? $e['mail'][0] : $full_upn;
        $memberof = intranet_parse_memberof($e);
        $groups   = intranet_extract_groups_from_memberof($memberof);

        $user_id = wp_insert_user([
            'user_login'   => $full_upn,
            'user_pass'    => wp_generate_password(12, false),
            'user_email'   => $email,
            'first_name'   => $prenom,
            'last_name'    => $nom,
            'display_name' => $prenom . ' ' . $nom,
            'role'         => 'subscriber'
        ]);

        if (is_wp_error($user_id)) {
            error_log('[LDAP-DEBUG] ❌ Erreur création WordPress : ' . $user_id->get_error_message());
            debug_step('LDAP-CREATE: echec wp_insert_user');
            @ldap_unbind($ldap_conn);
            return false;
        }

        update_user_meta($user_id, 'ad_groups',   json_encode($groups));
        update_user_meta($user_id, 'ad_memberof', json_encode($memberof));
        update_user_meta($user_id, 'ad_title',    $e['title'][0] ?? '');
        update_user_meta($user_id, 'ad_phone',    $e['telephonenumber'][0] ?? '');
        update_user_meta($user_id, 'ad_mobile',   $e['mobile'][0] ?? '');
        if (!empty($e['thumbnailphoto'][0])) {
            update_user_meta($user_id, 'ad_photo', base64_encode($e['thumbnailphoto'][0]));
        }

        error_log('======= [LDAP-UPN] Succès ! Compte créé pour : ' . $prenom . ' ' . $nom . ' =======');
        debug_step('LDAP-CREATE: succes');
        @ldap_unbind($ldap_conn);
        return get_user_by('id', $user_id);

    } catch (\Throwable $e) {
        error_log('[LDAP-DEBUG] 🔥 EXCEPTION ATTRAPEE dans intranet_create_user_from_ad_upn : ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
        debug_step('LDAP-CREATE: EXCEPTION - ' . $e->getMessage());
        return false;
    }
}

function intranet_sync_existing_user_from_ad_upn($user, $sam_account) {
    debug_step('LDAP-SYNC: entree');
    $base_dn         = 'DC=EXEMPLE,DC=LOCAL';
    $ldap_admin_user = 'COMPTE_DE_SERVICE_FAUX@EXEMPLE.LOCAL';
    $ldap_admin_pass = 'MOT_DE_PASSE_DU_COMPTE_DE_SERVICE_FAUX';

    try {
        $ldap_conn = @ldap_connect('ldap://REMPLACER_PAR_SERVEUR_LDAP_FAUX');
        if (!$ldap_conn) {
            debug_step('LDAP-SYNC: echec connect');
            return;
        }

        ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap_conn, LDAP_OPT_NETWORK_TIMEOUT, 2);
        ldap_set_option($ldap_conn, LDAP_OPT_TIMELIMIT, 2);

        if (!@ldap_bind($ldap_conn, $ldap_admin_user, $ldap_admin_pass)) {
            error_log('[SSO-DEBUG] ❌ Échec BIND sync : ' . ldap_error($ldap_conn));
            debug_step('LDAP-SYNC: echec bind');
            @ldap_unbind($ldap_conn);
            return;
        }

        $filter     = '(sAMAccountName=' . $sam_account . ')';
        $attributes = ['givenname', 'sn', 'title', 'telephonenumber', 'mobile', 'thumbnailphoto', 'memberof'];

        $search = @ldap_search($ldap_conn, $base_dn, $filter, $attributes);

        if ($search) {
            $entries = ldap_get_entries($ldap_conn, $search);
            if (isset($entries['count']) && $entries['count'] > 0) {
                $e        = $entries[0];
                $prenom   = isset($e['givenname'][0]) ? ucwords(strtolower($e['givenname'][0])) : '';
                $nom      = isset($e['sn'][0]) ? strtoupper($e['sn'][0]) : '';
                $memberof = intranet_parse_memberof($e);
                $groups   = intranet_extract_groups_from_memberof($memberof);

                wp_update_user([
                    'ID'           => $user->ID,
                    'first_name'   => $prenom,
                    'last_name'    => $nom,
                    'display_name' => $prenom . ' ' . $nom
                ]);

                update_user_meta($user->ID, 'ad_groups',   json_encode($groups));
                update_user_meta($user->ID, 'ad_memberof', json_encode($memberof));
                update_user_meta($user->ID, 'ad_title',    $e['title'][0] ?? '');
                update_user_meta($user->ID, 'ad_phone',    $e['telephonenumber'][0] ?? '');
                update_user_meta($user->ID, 'ad_mobile',   $e['mobile'][0] ?? '');
                if (!empty($e['thumbnailphoto'][0])) {
                    update_user_meta($user->ID, 'ad_photo', base64_encode($e['thumbnailphoto'][0]));
                }
                debug_step('LDAP-SYNC: succes');
            }
        }

        @ldap_unbind($ldap_conn);

    } catch (\Throwable $e) {
        error_log('[SSO-DEBUG] 🔥 EXCEPTION ATTRAPEE dans intranet_sync_existing_user_from_ad_upn : ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
        debug_step('LDAP-SYNC: EXCEPTION - ' . $e->getMessage());
    }
}


/* ==========================================================================
   GESTION DES ACCÈS — VERSION DEBUG
   ========================================================================== */

add_action('after_setup_theme', function() {
    debug_step('AVANT admin bar hide check');
    if (current_user_can('subscriber')) {
        show_admin_bar(false);
    }
    debug_step('APRES admin bar hide check');
});

add_filter('wp_authenticate_user', 'intranet_restreindre_formulaire_aux_comptes_local', 10, 2);

function intranet_restreindre_formulaire_aux_comptes_local($user, $password) {
    if (is_wp_error($user) || empty($user)) {
        return $user;
    }

    $username_tappe = $user->user_login;

    if (strpos($username_tappe, '@') !== false) {
        return new WP_Error(
            'acces_refuse_agent',
            __('<strong>Accès refusé</strong> : Les comptes agents doivent utiliser la connexion automatique (SSO). Ce formulaire est réservé aux administrateurs.')
        );
    }

    return $user;
}

add_action('admin_init', 'intranet_renvoyer_agent_vers_connexion', 1);

function intranet_renvoyer_agent_vers_connexion() {
    debug_step('AVANT intranet_renvoyer_agent_vers_connexion');

    if (defined('DOING_AJAX') && DOING_AJAX) {
        return;
    }

    $current_user = wp_get_current_user();

    if ($current_user->ID !== 0 && strpos($current_user->user_login, '@') !== false) {

        // Garde-fou anti-boucle : si on vient déjà de rediriger, on ne le refait pas
        if (!empty($_COOKIE['admin_redirect_guard'])) {
            error_log('[ADMIN-REDIRECT] ⚠️ Boucle detectee et stoppee.');
            debug_step('ADMIN-REDIRECT: boucle stoppee');
            return;
        }
        setcookie('admin_redirect_guard', '1', time() + 10, '/');

        require_once(ABSPATH . 'wp-includes/pluggable.php');
        wp_destroy_current_session();
        wp_clear_auth_cookie();

        $url_connexion = wp_login_url() . '?sso_bypass=1';
        debug_step('ADMIN-REDIRECT: redirection vers ' . $url_connexion);
        wp_redirect($url_connexion);
        exit;
    }

    debug_step('APRES intranet_renvoyer_agent_vers_connexion (pas de redirection)');
}

add_filter('login_redirect', 'intranet_redirection_apres_connexion', 10, 3);

function intranet_redirection_apres_connexion($redirect_to, $request, $user) {
    if (isset($user->user_login) && strpos($user->user_login, '@') !== false) {
        return wp_login_url();
    }
    return $redirect_to;
}

add_action('wp_logout', 'intranet_redirection_apres_deconnexion');

function intranet_redirection_apres_deconnexion() {
    wp_safe_redirect(home_url());
    exit;
}


/* ==========================================================================
   PERSONNALISATION LOGIN — inchangé, non suspect (pas de logique conditionnelle lourde)
   ========================================================================== */

function intranet_custom_login_styles() {
    ?>
    <style type="text/css">
        body.login {
            background-color: #f1f5f9 !important;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        #login {
            width: 100% !important;
            max-width: 440px !important;
            padding: 2% 0 0 !important;
            margin: 0 auto !important;
        }
        .login h1 a {
            background-image: url('<?php echo content_url("/uploads/2026/05/coulommiers_logo_-sans-fond_CMJN-1.png"); ?>') !important;
            background-size: contain !important;
            background-position: center !important;
            width: 100% !important;
            height: 90px !important;
            margin-bottom: 15px !important;
        }
        .login form {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.02) !important;
            padding: 30px 24px !important;
        }
        .login label {
            color: #475569 !important;
            font-weight: 500 !important;
            font-size: 14px !important;
        }
        .login input[type="text"],
        .login input[type="password"] {
            background: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            padding: 8px 12px !important;
            font-size: 15px !important;
            color: #1e293b !important;
            box-shadow: none !important;
            transition: all 0.2s ease !important;
        }
        .login input[type="text"]:focus,
        .login input[type="password"]:focus {
            border-color: #1f2a7a !important;
            background: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1) !important;
        }
        .wp-core-ui .button-primary {
            background: #3caadd !important;
            border-color: #3caadd !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            text-shadow: none !important;
            padding: 10px 16px !important;
            height: auto !important;
            font-weight: 600 !important;
            font-size: 14px !important;
            transition: all 0.2s ease !important;
            width: 100% !important;
            margin-top: 10px !important;
            float: none !important;
        }
        .wp-core-ui .button-primary:hover {
            background: #1f2a7a !important;
        }
        .login #nav, .login #backtoblog {
            display: none !important;
        }
        .language-switcher {
            display: none !important;
        }
        .intranet-login-help-top {
            background-color: #eff6ff !important;
            border: 1px solid #bfdbfe !important;
            border-radius: 12px !important;
            padding: 20px !important;
            text-align: center !important;
            margin-bottom: 20px !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02) !important;
        }
        .intranet-login-help-top p {
            margin: 0 0 14px 0 !important;
            font-size: 13px !important;
            color: #1f2a7a !important;
            line-height: 1.6 !important;
            font-weight: 500 !important;
        }
        .intranet-login-help-top .btn-return {
            display: inline-block !important;
            background-color: #3Caadd !important;
            color: #ffffff !important;
            text-decoration: none !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            padding: 10px 20px !important;
            border-radius: 6px !important;
            transition: background-color 0.2s ease !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        .intranet-login-help-top .btn-return:hover {
            background-color: #1f2a7a !important;
        }
    </style>
    <?php
}
add_action('login_enqueue_scripts', 'intranet_custom_login_styles');

function intranet_login_top_message($message) {
    $custom_message = '
    <div class="intranet-login-help-top">
        <p>👥 <strong>Accès réservé</strong><br><br>
        Cette page est réservée aux personnes disposant d\'un compte de connexion spécifique pour l\'administration de l\'Intranet.<br><br>
        Si vous n\'avez pas d\'identifiants dédiés, nous vous invitons à retourner sur le site :</p>
        <a href="' . esc_url(home_url('/')) . '" class="btn-return">
            🏠 Retourner sur l’Intranet
        </a>
    </div>';

    return $custom_message . $message;
}
add_filter('login_message', 'intranet_login_top_message');

function intranet_login_logo_url() {
    return home_url('/');
}
add_filter('login_headerurl', 'intranet_login_logo_url');

function intranet_login_logo_title() {
    return 'Intranet - Mairie de Coulommiers';
}
add_filter('login_headertext', 'intranet_login_logo_title');

debug_step('FIN functions.php');