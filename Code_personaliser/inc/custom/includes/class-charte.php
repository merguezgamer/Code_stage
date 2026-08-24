<?php
/**
 * Système de Charte Informatique Obligatoire avec Suivi, Recherche et Droits pour le rôle "info"
 * Version persistante par compte utilisateur (LDAP / WordPress)
 */

if (!defined('ABSPATH'))
    exit;

// 1. GESTION DES DROITS ET CRÉATION DU MENU
add_action('admin_init', 'intranet_charte_accorder_droits');
function intranet_charte_accorder_droits()
{
    $admin_role = get_role('administrator');
    if ($admin_role && !$admin_role->has_cap('gerer_charte_informatique')) {
        $admin_role->add_cap('gerer_charte_informatique');
    }

    $info_role = get_role('info');
    if ($info_role && !$info_role->has_cap('gerer_charte_informatique')) {
        $info_role->add_cap('gerer_charte_informatique');
    }
}

add_action('admin_menu', 'intranet_charte_creer_menu');
function intranet_charte_creer_menu()
{
    add_menu_page(
        'Charte Informatique',
        'Charte IT',
        'gerer_charte_informatique',
        'charte-informatique',
        'intranet_charte_page_admin',
        'dashicons-shield-alt',
        60
    );
}

// 2. CONTENU DE LA PAGE D'ADMINISTRATION
function intranet_charte_page_admin()
{
    if (!current_user_can('gerer_charte_informatique')) {
        wp_die('Vous n\'avez pas les droits suffisants pour accéder à cette page.');
    }

    // Sauvegarde du texte et incrémentation de la version
    if (isset($_POST['save_charte']) && check_admin_referer('update_charte_action', 'update_charte_nonce')) {
        update_option('intranet_charte_texte', wp_kses_post(wp_unslash($_POST['charte_texte'])));

        $num_version = (int) get_option('intranet_charte_compteur_version', 0) + 1;
        update_option('intranet_charte_compteur_version', $num_version);

        $version_parlante = 'v' . $num_version . ' (du ' . current_time('d/m/Y à H:i') . ')';
        update_option('intranet_charte_version', $version_parlante);

        echo '<div class="notice notice-success is-dismissible"><p>Charte mise à jour ! Nouvelle version active : <strong>' . esc_html($version_parlante) . '</strong>. Tous les agents devront la signer à nouveau lors de leur prochaine connexion.</p></div>';
    }

    // Suppression d'un émargement
    if (isset($_GET['action']) && $_GET['action'] === 'delete_sig' && isset($_GET['sig_id'])) {
        check_admin_referer('delete_sig_action', 'delete_sig_nonce');

        $id_a_supprimer = (int) $_GET['sig_id'];
        $signatures = (array) get_option('intranet_charte_signatures', []);

        if (isset($signatures[$id_a_supprimer])) {
            $sig_target = $signatures[$id_a_supprimer];
            
            // Si l'ID utilisateur est connu, on nettoie ses métadonnées pour le forcer à re-signer
            if (!empty($sig_target['user_id'])) {
                delete_user_meta($sig_target['user_id'], 'intranet_charte_version_validee');
            } elseif (!empty($sig_target['email'])) {
                // Fallback par email si l'ID n'était pas stocké (anciennes lignes)
                $user = get_user_by('email', $sig_target['email']);
                if ($user) {
                    delete_user_meta($user->ID, 'intranet_charte_version_validee');
                }
            }

            unset($signatures[$id_a_supprimer]);
            $signatures = array_values($signatures); // Réindexer l'array
            update_option('intranet_charte_signatures', $signatures);

            echo '<div class="notice notice-success is-dismissible"><p>Signature supprimée avec succès. L\'agent devra à nouveau signer la charte.</p></div>';
        }
    }

    $texte_actuel = get_option('intranet_charte_texte', 'Rédigez votre charte ici...');
    $search_query = isset($_GET['s_sig']) ? sanitize_text_field($_GET['s_sig']) : '';

    $signatures_brutes = (array) get_option('intranet_charte_signatures', []);
    $signatures_affichees = $signatures_brutes;

    // Filtrage de recherche (inclut désormais l'e-mail)
    if (!empty($search_query)) {
        $signatures_affichees = array_filter($signatures_affichees, function ($sig) use ($search_query) {
            $nom = isset($sig['nom']) ? $sig['nom'] : '';
            $prenom = isset($sig['prenom']) ? $sig['prenom'] : '';
            $email = isset($sig['email']) ? $sig['email'] : '';
            return (stripos($nom, $search_query) !== false || stripos($prenom, $search_query) !== false || stripos($email, $search_query) !== false);
        });
    }

    $signatures_affichees = array_reverse($signatures_affichees, true);
    ?>

    <style>
        .charte-admin-wrap { margin-top: 20px; max-width: 1200px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .charte-admin-title { font-size: 24px; font-weight: 700; color: #1e1b4b; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .charte-config-box { background: #fff; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02); margin-bottom: 35px; }
        .charte-config-box h2 { font-size: 18px; font-weight: 600; color: #0f172a; margin-top: 0; }
        .charte-search-container { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 15px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.01); }
        .charte-search-container h2 { font-size: 16px; font-weight: 600; color: #1e293b; margin: 0; }
        .charte-search-form { display: flex; align-items: center; gap: 8px; }
        .charte-search-input { padding: 8px 14px !important; border: 1px solid #cbd5e1 !important; border-radius: 8px !important; font-size: 14px !important; width: 280px; height: 38px !important; line-height: 1 !important; }
        .charte-btn-search { background: #4f46e5 !important; border: none !important; color: white !important; padding: 0 16px !important; border-radius: 8px !important; font-weight: 500 !important; height: 38px !important; cursor: pointer; transition: background 0.2s; }
        .charte-btn-search:hover { background: #4338ca !important; }
        .charte-table-custom { width: 100%; border-collapse: separate !important; border-spacing: 0 !important; border: 1px solid #e2e8f0 !important; border-radius: 12px !important; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01); background: #fff; }
        .charte-table-custom th { background: #f8fafc !important; color: #475569 !important; font-weight: 600 !important; padding: 14px 18px !important; font-size: 13px; border-bottom: 2px solid #e2e8f0 !important; text-transform: uppercase; letter-spacing: 0.05em; }
        .charte-table-custom td { padding: 16px 18px !important; vertical-align: middle !important; border-bottom: 1px solid #f1f5f9 !important; color: #334155; font-size: 14px; }
        .charte-table-custom tr:last-child td { border-bottom: none !important; }
        .charte-table-custom tr:hover td { background-color: #f8fafc; }
        .badge-status-custom { display: inline-block; font-size: 12px; background: #ecfdf5; color: #065f46; padding: 4px 10px; border-radius: 6px; font-weight: 600; border: 1px solid #a7f3d0; }
        .badge-version-custom { display: inline-block; font-size: 12px; background: #eff6ff; color: #2563eb; padding: 4px 10px; border-radius: 6px; font-weight: 600; border: 1px solid #bfdbfe; }
        .badge-date-custom { color: #64748b; font-size: 13px; font-variant-numeric: tabular-nums; }
        .btn-delete-custom { display: inline-flex; align-items: center; gap: 5px; color: #dc2626 !important; text-decoration: none !important; font-weight: 600 !important; font-size: 13px !important; padding: 6px 12px !important; border-radius: 6px !important; background: #fef2f2 !important; border: 1px solid #fee2e2 !important; transition: all 0.2s ease !important; }
        .btn-delete-custom:hover { background: #fee2e2 !important; color: #991b1b !important; border-color: #fca5a5 !important; transform: translateY(-1px); }
    </style>

    <div class="wrap charte-admin-wrap">
        <h1>🔒 Gestion de la Charte Informatique</h1>

        <form method="post" class="charte-config-box">
            <?php wp_nonce_field('update_charte_action', 'update_charte_nonce'); ?>
            <h2>📝 Modifier le contenu de la charte</h2>
            <p class="description" style="color: #ca8a04; background: #fef9c3; padding: 10px 14px; border-radius: 6px; border-left: 4px solid #eab308; font-weight: 500; margin-bottom: 15px;">
                ⚠️ Toute modification du texte ci-dessous obligera immédiatement l'intégralité des agents à signer à nouveau la charte lors de leur prochaine visite.
            </p>
            <?php
            wp_editor($texte_actuel, 'charte_texte', [
                'textarea_rows' => 12,
                'media_buttons' => false
            ]);
            ?>
            <p style="margin-bottom: 0; margin-top: 15px;">
                <input type="submit" name="save_charte" class="button button-primary" style="height: 36px; padding: 0 16px;" value="Enregistrer le texte et forcer la ré-acceptation">
            </p>
        </form>

        <div class="charte-search-container">
            <h2>📊 Signatures enregistrées (<?php echo count($signatures_brutes); ?>)</h2>
            <form method="get" class="charte-search-form">
                <input type="hidden" name="page" value="charte-informatique">
                <input type="search" name="s_sig" class="charte-search-input" value="<?php echo esc_attr($search_query); ?>" placeholder="Nom, prénom ou e-mail...">
                <input type="submit" class="charte-btn-search" value="Rechercher">
                <?php if (!empty($search_query)): ?>
                    <a href="<?php echo admin_url('admin.php?page=charte-informatique'); ?>" class="button button-link" style="color: #94a3b8; text-decoration: none; padding-left: 5px;">Effacer</a>
                <?php endif; ?>
            </form>
        </div>

        <table class="charte-table-custom">
            <thead>
                <tr>
                    <th style="width: 15%; text-align: left;">Nom</th>
                    <th style="width: 15%; text-align: left;">Prénom</th>
                    <th style="width: 25%; text-align: left;">E-mail (AD / LDAP)</th>
                    <th style="width: 15%; text-align: left;">Date & Heure</th>
                    <th style="width: 10%; text-align: left;">Acceptation</th>
                    <th style="width: 10%; text-align: left;">Version</th>
                    <th style="width: 10%; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($signatures_affichees)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 35px !important; color: #64748b; font-style: italic;">
                            <?php echo !empty($search_query) ? '🔍 Aucun agent trouvé pour cette recherche.' : 'Aucune signature enregistrée pour le moment.'; ?>
                        </td>
                    </tr>
                <?php else:
                    foreach ($signatures_affichees as $key => $sig):
                        $delete_url = wp_nonce_url(
                            admin_url('admin.php?page=charte-informatique&action=delete_sig&sig_id=' . $key),
                            'delete_sig_action',
                            'delete_sig_nonce'
                        );

                        $timestamp = isset($sig['date']) ? strtotime($sig['date']) : time();
                        $date_formatee = date('d/m/Y', $timestamp) . ' à ' . date('H:i', $timestamp);

                        $nom_agent = isset($sig['nom']) ? $sig['nom'] : 'INCONNU';
                        $prenom_agent = isset($sig['prenom']) ? $sig['prenom'] : 'Inconnu';
                        $email_agent = isset($sig['email']) ? $sig['email'] : 'Non renseigné';
                        $version_agent = isset($sig['version']) ? $sig['version'] : 'v1';
                        ?>
                        <tr>
                            <td><strong style="color: #0f172a; font-size: 14px; letter-spacing: 0.02em;"><?php echo esc_html($nom_agent); ?></strong></td>
                            <td style="font-weight: 500; color: #334155;"><?php echo esc_html($prenom_agent); ?></td>
                            <td style="color: #4f46e5; font-family: monospace; font-size: 13px;"><?php echo esc_html($email_agent); ?></td>
                            <td><span class="badge-date-custom">📅 <?php echo esc_html($date_formatee); ?></span></td>
                            <td><span class="badge-status-custom">✅ Validé</span></td>
                            <td><span class="badge-version-custom">🔑 <?php echo esc_html($version_agent); ?></span></td>
                            <td style="text-align: center;">
                                <a href="<?php echo $delete_url; ?>" class="btn-delete-custom" onclick="return confirm('Supprimer définitivement l\'émargement de <?php echo esc_js($prenom_agent . ' ' . $nom_agent); ?> ?');">
                                    ❌ Supprimer
                                </a>
                            </td>
                        </tr>
                    <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// 3. TRAITEMENT DE LA SIGNATURE EN AJAX (Sécurisé par Compte Utilisateur)
add_action('wp_ajax_enregistrer_signature_charte', 'intranet_charte_callback_ajax');
function intranet_charte_callback_ajax()
{
    if (!is_user_logged_in()) {
        wp_send_json_error('Vous devez être connecté pour signer ce document.');
    }

    if (!isset($_POST['nom']) || !isset($_POST['prenom'])) {
        wp_send_json_error('Données incomplètes.');
    }

    $current_user = wp_get_current_user();
    $nom = sanitize_text_field(wp_unslash($_POST['nom']));
    $prenom = sanitize_text_field(wp_unslash($_POST['prenom']));
    $version_actuelle = get_option('intranet_charte_version', 'v1');

    $signatures = (array) get_option('intranet_charte_signatures', []);

    // On injecte l'ID et l'email récupérés de la session LDAP/WordPress active
    $signatures[] = [
        'user_id' => $current_user->ID,
        'email'   => $current_user->user_email,
        'nom'     => strtoupper($nom),
        'prenom'  => ucfirst($prenom),
        'date'    => current_time('mysql'),
        'version' => $version_actuelle
    ];

    update_option('intranet_charte_signatures', $signatures);

    // Sauvegarde de la version directement dans le profil utilisateur (Persistant cross-device)
    update_user_meta($current_user->ID, 'intranet_charte_version_validee', $version_actuelle);

    wp_send_json_success();
}

// 4. INJECTION DE L'OVERLAY DANS LE FRONTEND (Vérification en base de données)
add_action('wp_footer', 'intranet_charte_injecter_popup');
function intranet_charte_injecter_popup()
{
    // Sécurité : Si l'utilisateur n'est pas connecté, on ne fait rien
    if (!is_user_logged_in()) 
        return;

    $texte_charte = get_option('intranet_charte_texte', '');
    if (empty($texte_charte) || $texte_charte === 'Rédigez votre charte ici...')
        return;

    $version_actuelle = get_option('intranet_charte_version', 'v1');
    $current_user_id = get_current_user_id();

    // VÉRIFICATION CRUCIALE : L'utilisateur a-t-il déjà signé cette version précise ?
    $version_validee = get_user_meta($current_user_id, 'intranet_charte_version_validee', true);
    if ($version_validee === $version_actuelle) {
        return; // Déjà signé sur un autre poste ou navigateur -> On n'injecte rien, l'intranet est libre !
    }

    $date_du_jour = date_i18n('d/m/Y');
    ?>
    <style>
        #charteOverlay { position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100% !important; height: 100vh !important; background: rgba(15, 23, 42, 0.85) !important; -webkit-backdrop-filter: blur(10px) !important; backdrop-filter: blur(10px) !important; z-index: 9999999 !important; display: none; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .charte-modal { background: #ffffff; width: 100%; max-width: 1100px; max-height: 90vh; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); display: flex; flex-direction: column; overflow: hidden; }
        
        .charte-header { padding: 18px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: center; }
        .charte-header h3 { margin: 0 0 4px 0 !important; color: #1e1b4b !important; font-size: 18px !important; font-weight: 700 !important; }
        .charte-header p { margin: 0 !important; color: #64748b !important; font-size: 13px !important; }
        .charte-body { padding: 20px 24px; overflow-y: auto; font-size: 14px; color: #334155; line-height: 1.6; background: #fff; border-bottom: 1px solid #e2e8f0; flex-grow: 1; }
        
        .charte-form-block { padding: 18px 24px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: none; }
        .charte-attestation-text { font-size: 14px !important; color: #1e293b !important; line-height: 2 !important; margin: 0 0 12px 0 !important; font-weight: 400; }
        
        .charte-inline-input { background: transparent !important; border: none !important; border-bottom: 2px dashed #cbd5e1 !important; border-radius: 0 !important; padding: 2px 6px !important; font-size: 14px !important; font-weight: 600 !important; color: #0f172a !important; width: 140px !important; display: inline-block !important; height: auto !important; transition: border-color 0.2s; box-shadow: none !important; margin: 0 4px !important; text-align: center; }
        .charte-inline-input:focus { border-bottom-color: #1e40af !important; outline: none !important; background: #f1f5f9 !important; }
        #charteNom { text-transform: uppercase; width: 160px !important; }
        #chartePrenom { text-transform: capitalize; width: 140px !important; }

        .charte-checkbox-label { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; color: #1e293b; cursor: pointer; user-select: none; font-weight: 600; margin: 5px 0 0 0; }
        .charte-checkbox-label input { margin: 0 !important; width: 16px !important; height: 16px !important; cursor: pointer; }
        .charte-checkbox-label span { color: #64748b; font-weight: 400; font-size: 13px; font-style: italic; }

        .charte-footer { padding: 12px 20px; background: #f1f5f9; display: flex; justify-content: center; }
        .charte-btn { background-color: #1e40af !important; color: #ffffff !important; border: none !important; border-radius: 8px !important; padding: 10px 20px !important; font-size: 14px !important; font-weight: 600 !important; cursor: pointer !important; transition: all 0.2s ease !important; width: 100%; text-align: center; }
        .charte-btn:disabled { background-color: #cbd5e1 !important; color: #94a3b8 !important; cursor: not-allowed !important; }
    </style>

    <div id="charteOverlay">
        <div class="charte-modal">
            <div class="charte-header">
                <h3>🔒 Sécurité de l'Intranet</h3>
                <p>Veuillez prendre connaissance et signer la charte pour accéder au site.</p>
            </div>
            <div id="charteTextZone" class="charte-body">
                <p style="background: #f0fdf4; padding: 10px; border-radius: 6px; border: 1px dashed #bbf7d0; color: #166534; font-weight: 500; text-align: center; margin-top: 0; margin-bottom: 20px;">
                    📜 Défilez jusqu'au bas du texte pour débloquer le formulaire.
                </p>
                <?php echo wpautop($texte_charte); ?>
            </div>
            
            <div id="charteFormBlock" class="charte-form-block">
                <p class="charte-attestation-text">
                    Je soussigné(e) 
                    <input type="text" id="chartePrenom" class="charte-inline-input" placeholder="Prénom" autocomplete="off"> 
                    <input type="text" id="charteNom" class="charte-inline-input" placeholder="NOM" autocomplete="off"> 
                    atteste avoir pris connaissance de la présente charte informatique de la Ville de Coulommiers et m'engage à en respecter l'ensemble des dispositions.
                </p>
                <p class="charte-attestation-text" style="margin-bottom: 15px !important;">
                    Fait à Coulommiers, le <strong><?php echo $date_du_jour; ?></strong>
                </p>
                
                <label class="charte-checkbox-label">
                    <input type="checkbox" id="charteCheck">
                    Signature de l'agent : <span>(Cocher la case pour signer électroniquement)</span>
                </label>
            </div>
            
            <div class="charte-footer">
                <button id="charteAcceptBtn" class="charte-btn" disabled>
                    🔽 Veuillez faire défiler le document...
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var overlay = document.getElementById('charteOverlay');
            var charteBox = document.getElementById('charteTextZone');
            var formBlock = document.getElementById('charteFormBlock');
            var inputNom = document.getElementById('charteNom');
            var inputPrenom = document.getElementById('chartePrenom');
            var checkbox = document.getElementById('charteCheck');
            var btn = document.getElementById('charteAcceptBtn');
            var hasScrolledToBottom = false;

            // Si le PHP a injecté ce code, c'est que l'utilisateur DOIT obligatoirement signer
            overlay.style.display = 'flex';
            
            // Sécurité si le texte est très court (pas de scrollbar)
            if (charteBox.scrollHeight <= charteBox.clientHeight) {
                hasScrolledToBottom = true;
                formBlock.style.display = 'block';
                verifierFormulaire();
            }

            // Détection du défilement
            charteBox.addEventListener('scroll', function () {
                var distanceFromBottom = charteBox.scrollHeight - charteBox.scrollTop - charteBox.clientHeight;

                if (distanceFromBottom <= 20) {
                    if (!hasScrolledToBottom) {
                        hasScrolledToBottom = true;
                        formBlock.style.display = 'block'; 
                        verifierFormulaire();
                    }
                } else if (distanceFromBottom > 240) {
                    if (hasScrolledToBottom) {
                        hasScrolledToBottom = false;
                        formBlock.style.display = 'none';  
                        verifierFormulaire();
                    }
                }
            });

            inputNom.addEventListener('input', verifierFormulaire);
            inputPrenom.addEventListener('input', verifierFormulaire);
            checkbox.addEventListener('change', verifierFormulaire);

            function verifierFormulaire() {
                var nomOk = inputNom.value.trim().length >= 2;
                var prenomOk = inputPrenom.value.trim().length >= 2;
                var checkOk = checkbox.checked;

                if (!hasScrolledToBottom) {
                    btn.setAttribute('disabled', 'true');
                    btn.innerText = "🔽 Veuillez faire défiler le document...";
                } else if (!nomOk || !prenomOk) {
                    btn.setAttribute('disabled', 'true');
                    btn.innerText = "✍️ Veuillez compléter votre Prénom et Nom dans le texte...";
                } else if (!checkOk) {
                    btn.setAttribute('disabled', 'true');
                    btn.innerText = "☑️ Veuillez cocher la case 'Signature de l'agent'...";
                } else {
                    btn.removeAttribute('disabled');
                    btn.innerText = "Valider la signature et accéder au site";
                }
            }

            btn.addEventListener('click', function () {
                if (btn.hasAttribute('disabled')) return;

                btn.setAttribute('disabled', 'true');
                btn.innerText = "Enregistrement en cours...";

                var formData = new FormData();
                formData.append('action', 'enregistrer_signature_charte');
                formData.append('nom', inputNom.value);
                formData.append('prenom', inputPrenom.value);

                fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                    method: "POST",
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Plus aucun traitement localStorage ici, la base de données sait que c'est fait !
                            overlay.style.display = 'none';
                        } else {
                            alert(data.data || "Erreur lors de l'enregistrement. Veuillez contacter le service informatique.");
                            verifierFormulaire();
                        }
                    })
                    .catch(error => {
                        alert("Erreur réseau.");
                        verifierFormulaire();
                    });
            });
        });
    </script>
    <?php
}