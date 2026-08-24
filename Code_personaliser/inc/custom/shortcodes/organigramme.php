<?php
/**
 * COMPOSANT DE TEST ET DE SPRINT : ORGANIGRAMME DYNAMIQUE AD (CORRIGÉ CONTEXTE LOCAL)
 * Ajoute un menu "Organigramme Test" dans l'administration WordPress avec gestion d'exclusion.
 */

if (!defined('ABSPATH')) exit;

// =====================================================================
// 1. ANCRAGE DANS LE BACK-OFFICE
// =====================================================================
add_action('admin_menu', 'intranet_organigramme_test_menu');
function intranet_organigramme_test_menu() {
    add_menu_page(
        'Organigramme Test', 
        'Organigramme Test', 
        'manage_options', 
        'organigramme-test', 
        'intranet_render_organigramme_test_page', 
        'dashicons-groups', 
        80
    );
}

// =====================================================================
// 2. TES FONCTIONS DE TRAITEMENT LDAP PARFAITEMENT INTÉGRÉES
// =====================================================================
function intranet_test_extract_groups_from_memberof($memberof_array) {
    if (empty($memberof_array)) return [];

    $mapping = [
        'GS.U.DSI'   => 'Informatique',
        'GS.U.URBA'  => 'Services Techniques',
        'GS.U.EDM'   => 'École de Musique',
        'GS.U.STE'   => 'Services Techniques', 
        'GS.U.BIB'   => 'Bibliothèque',
        'GS.U.OFT'   => 'Office de Tourisme',
        'GS.U.SCO'   => 'Scolaire',
        'GS.U.POL'   => 'Police Municipale',
        'GS.U.SUC'   => 'Sucrerie',
        'GS.U.ENF'   => 'Scolaire',
        'GS.U.MIF'   => 'Micro-folie',
        'GS.U.MUS'   => 'Musée',
        'GS.U.REP'   => 'Reprographie',
        'GS.U.SEP'   => 'Commande Publique',
        'GS.U.SPM'   => 'Services Placier Marché',
        'GS.U.SPO'   => 'Sport',
        'GS.U.AFG'   => 'Affaire Générales',
        'GS.U.AMI'   => 'Amicale',
        'GS.U.CAB'   => 'Cabinet du Maire',
        'GS.U.CCAS'  => 'CCAS',
        'GS.U.COM'   => 'Communication',
        'GS.U.CTM'   => 'Services Techniques',
        'GS.U.CULT'  => 'Culturel',
        'GS.U.DGC'   => 'Direction',
        'GS.U.DRH'   => 'Ressource Humaine',
        'GS.U.FIN'   => 'Finances'
    ];

    $found = [];
    if (!is_array($memberof_array)) {
        $memberof_array = [$memberof_array];
    }

    foreach ($memberof_array as $group_dn) {
        if (preg_match('/^(CN=[^,]+)/i', trim($group_dn), $matches)) {
            $cn = strtoupper($matches[1]);
            foreach ($mapping as $keyword => $label) {
                if (strpos($cn, strtoupper($keyword)) !== false) {
                    if (!in_array($label, $found)) {
                        $found[] = $label;
                    }
                }
            }
        }
    }
    return $found; 
}

function intranet_test_parse_memberof($entry) {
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

// =====================================================================
// 3. LOGIQUE TECHNIQUE DE SYNCHRONISATION (AVEC FILTRE EMAIL BACK-OFFICE)
// =====================================================================
function intranet_run_organigramme_sync() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'intranet_organigramme';

    // A. Gestion automatique de la table SQL
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table_name (
        id INT(11) NOT NULL AUTO_INCREMENT,
        nom VARCHAR(255) NOT NULL,
        prenom VARCHAR(255) NOT NULL,
        email VARCHAR(191) NOT NULL,
        service VARCHAR(100) NOT NULL,
        telephone VARCHAR(50) DEFAULT NULL,
        mis_a_jour_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY email (email)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Récupération et nettoyage de la liste noire des emails configurée en Back-office
    $blacklist_raw = get_option('intranet_organigramme_blacklist', '');
    $excluded_emails = array_map('trim', explode("\n", strtolower($blacklist_raw)));
    $excluded_emails = array_filter($excluded_emails); // Supprime les lignes vides

    // B. Connexion Active Directory
    $base_dn         = 'DC=EXEMPLE,DC=LOCAL';
    $ldap_admin_user = 'COMPTE_DE_SERVICE_FAUX@EXEMPLE.LOCAL';
    $ldap_admin_pass = 'MOT_DE_PASSE_DU_COMPTE_DE_SERVICE_FAUX';

    $ldap_connection = ldap_connect('ldap://REMPLACER_PAR_SERVEUR_LDAP_FAUX');
    if (!$ldap_connection) {
        return ['status' => 'error', 'message' => 'Lien initial LDAP échoué.'];
    }

    ldap_set_option($ldap_connection, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap_connection, LDAP_OPT_REFERRALS, 0);
    ldap_set_option($ldap_connection, LDAP_OPT_NETWORK_TIMEOUT, 5);
    ldap_set_option($ldap_connection, LDAP_OPT_TIMELIMIT, 10);

    if (!@ldap_bind($ldap_connection, $ldap_admin_user, $ldap_admin_pass)) {
        $error = ldap_error($ldap_connection);
        @ldap_unbind($ldap_connection);
        return ['status' => 'error', 'message' => 'Échec de l\'authentification AD (Bind) : ' . $error];
    }

    // C. Requête globale
    $filter = "(&(objectCategory=person)(objectClass=user)(mail=*))";
    $attributes = ['sn', 'givenname', 'mail', 'memberof', 'telephonenumber'];

    $search = @ldap_search($ldap_connection, $base_dn, $filter, $attributes);
    if (!$search) {
        $error = ldap_error($ldap_connection);
        @ldap_unbind($ldap_connection);
        return ['status' => 'error', 'message' => 'Erreur lors de la recherche des agents : ' . $error];
    }

    $entries = ldap_get_entries($ldap_connection, $search);
    $all_agents = [];

    // D. Extraction, filtrage des groupes et filtrage e-mail de sécurité
    for ($i = 0; $i < $entries['count']; $i++) {
        $memberof_raw = intranet_test_parse_memberof($entries[$i]);
        $services_detectes = intranet_test_extract_groups_from_memberof($memberof_raw);

        if (!empty($services_detectes)) {
            $email = isset($entries[$i]['mail'][0]) ? strtolower($entries[$i]['mail'][0]) : '';

            // ⛔ FILTRE HARDCODÉ / ALIMENTÉ : Si le mail est dans la liste d'exclusion, on passe à l'agent suivant
            if (in_array($email, $excluded_emails)) {
                continue; 
            }

            $nom = isset($entries[$i]['sn'][0]) ? strtoupper($entries[$i]['sn'][0]) : '';
            $prenom = isset($entries[$i]['givenname'][0]) ? ucwords(strtolower($entries[$i]['givenname'][0])) : '';
            $telephone = $entries[$i]['telephonenumber'][0] ?? null;

            if (!empty($email)) {
                $all_agents[$email] = [
                    'nom'       => $nom,
                    'prenom'    => $prenom,
                    'email'     => $email,
                    'service'   => $services_detectes[0],
                    'telephone' => $telephone
                ];
            }
        }
    }

    @ldap_unbind($ldap_connection);

    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log("=== DÉBUT SYNCHRO AD : AGENTS EXTRACTS ===");
        error_log(print_r($all_agents, true));
        error_log("=== FIN SYNCHRO AD ===");
    }

    // E. Vidage inconditionnel et reconstruction
    $wpdb->query("TRUNCATE TABLE $table_name");

    if (!empty($all_agents)) {
        foreach ($all_agents as $agent) {
            $wpdb->insert($table_name, $agent);
        }
        return ['status' => 'success', 'message' => count($all_agents) . ' agents de la mairie synchronisés avec succès !'];
    }

    return ['status' => 'warning', 'message' => 'La table a été entièrement vidée. Aucun agent valide trouvé ou tous exclus.'];
}

// =====================================================================
// 4. INTERFACE DU PANEL DE RENDU (VUE ADMINISTRATION)
// =====================================================================
function intranet_render_organigramme_test_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'intranet_organigramme';

    // Interception de la sauvegarde de la liste d'exclusion
    if (isset($_POST['action']) && $_POST['action'] === 'save_exclusions') {
        check_admin_referer('intranet_exclusions_nonce');
        $blacklist_data = isset($_POST['excluded_emails']) ? sanitize_textarea_field($_POST['excluded_emails']) : '';
        update_option('intranet_organigramme_blacklist', $blacklist_data);
        echo '<div class="notice notice-success is-dismissible"><p><strong>Liste des e-mails exclus mise à jour avec succès !</strong></p></div>';
    }

    // Interception de l'action de synchronisation
    if (isset($_POST['action']) && $_POST['action'] === 'sync_now') {
        check_admin_referer('intranet_sync_nonce');
        $result = intranet_run_organigramme_sync();
        echo '<div class="notice notice-' . esc_attr($result['status']) . ' is-dismissible"><p><strong>' . esc_html($result['message']) . '</strong></p></div>';
    }

    // Récupération de la valeur actuelle des exclusions
    $current_blacklist = get_option('intranet_organigramme_blacklist', '');

    // Récupération des données locales pour affichage
    $agents_en_bdd = [];
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name) {
        $agents_en_bdd = $wpdb->get_results("SELECT * FROM $table_name ORDER BY service ASC, nom ASC", ARRAY_A);
    }

    $services_blocks = [];
    foreach ($agents_en_bdd as $agent) {
        $services_blocks[$agent['service']][] = $agent;
    }
    ?>

    <div class="wrap">
        <h1><span class="dashicons dashicons-groups"></span> Laboratoire de l'Organigramme Dynamique (EXEMPLE.LOCAL)</h1>
        <p>Ce tableau de bord exécute la connexion LDAP, parse l'attribut <code>memberOf</code> via vos fonctions de routage et alimente la table SQL.</p>
        
        <!-- Bloc de Configuration Flexbox pour mettre Côte à Côte Actions et Filtres -->
        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-top: 20px;">
            
            <!-- FORMULAIRE DE SYNCHRO -->
            <div class="welcome-panel" style="flex: 1; min-width: 300px; padding: 20px; margin: 0;">
                <h3>Actions de synchronisation</h3>
                <p>Met à jour la table locale à partir des données de l'AD (en appliquant les exclusions).</p>
                <form method="post" action="">
                    <?php wp_nonce_field('intranet_sync_nonce'); ?>
                    <input type="hidden" name="action" value="sync_now">
                    <?php submit_button('🚀 Lancer l\'importation Active Directory', 'primary', 'submit', false); ?>
                </form>
            </div>

            <!-- FORMULAIRE DE FILTRE / EXCLUSIONS -->
            <div class="welcome-panel" style="flex: 1; min-width: 350px; padding: 20px; margin: 0; border-left: 4px solid #d63638;">
                <h3>⛔ Exclure des comptes (Filtre par e-mail)</h3>
                <p>Renseignez un e-mail par ligne. Ces agents seront ignorés lors de la synchronisation.</p>
                <form method="post" action="">
                    <?php wp_nonce_field('intranet_exclusions_nonce'); ?>
                    <input type="hidden" name="action" value="save_exclusions">
                    <textarea name="excluded_emails" rows="4" style="width: 100%; font-family: monospace; placeholder: ex: test@exemple.local;" placeholder="exemple.exclu@exemple.local&#10;autre.nom@exemple.local"><?php echo esc_textarea($current_blacklist); ?></textarea>
                    <p style="margin-top: 5px;"><?php submit_button('💾 Sauvegarder la liste', 'secondary', 'submit', false); ?></p>
                </form>
            </div>

        </div>

        <h2 style="margin-top: 40px;">🔍 Aperçu du Rendu de l'Organigramme (Données Actuelles)</h2>
        
        <?php if (empty($services_blocks)) : ?>
            <div class="notice notice-warning inline"><p>Aucun agent stocké en base de données pour le moment. Cliquez sur le bouton d'importation ci-dessus.</p></div>
        <?php else : ?>
            
            <style>
                .org-container { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px; }
                .service-card { background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; width: 310px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
                .service-header { background: #2271b1; color: #fff; padding: 12px; margin: 0; font-size: 14px; border-radius: 3px 3px 0 0; font-weight: bold; }
                .agent-item { padding: 10px 12px; border-bottom: 1px solid #f0f0f1; display: flex; flex-direction: column; }
                .agent-item:last-child { border-bottom: none; }
                .agent-name { font-weight: 600; color: #1d2327; }
                .agent-mail { font-size: 11px; color: #646970; word-break: break-all; margin-top: 2px; }
                .agent-tel { font-size: 11px; color: #2271b1; font-weight: 500; margin-top: 4px; }
            </style>

            <div class="org-container">
                <?php foreach ($services_blocks as $service_name => $agents) : ?>
                    <div class="service-card">
                        <h3 class="service-header"><?php echo esc_html($service_name); ?> (<?php echo count($agents); ?>)</h3>
                        <div class="service-body">
                            <?php foreach ($agents as $agent) : ?>
                                <div class="agent-item">
                                    <span class="agent-name"><?php echo esc_html($agent['prenom'] . ' ' . $agent['nom']); ?></span>
                                    <span class="agent-mail">✉️ <?php echo esc_html($agent['email']); ?></span>
                                    <?php if (!empty($agent['telephone'])): ?>
                                        <span class="agent-tel">📞 Tel : <?php echo esc_html($agent['telephone']); ?></span>
                                    <?php else: ?>
                                        <span class="agent-tel" style="color:#a7aaad;">📞 Aucun numéro renseigné</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        <?php endif; ?>
    </div>
    <?php
}