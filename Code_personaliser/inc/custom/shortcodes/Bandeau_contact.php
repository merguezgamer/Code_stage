<?php
// SHORTCODE : [bandeau_contacts]
add_shortcode('bandeau_contacts', 'intranet_bandeau_contacts_rendu');
function intranet_bandeau_contacts_rendu($atts)
{
    // Définition des valeurs par défaut
    $defaults = [
        // Email général du service (anonymisé pour dépôt public)
        'email_service' => 'service.info@exemple.local',

        // Profil 1
        'photo1' => '/wp-content/uploads/2026/06/2F3A0073-Copie-scaled.jpg',
        'nom1' => 'Sanjeev BEEZADHUR',
        'tel1' => '01 64 03 86 15',

        // Profil 2
        'photo2' => '/wp-content/uploads/2026/06/WhatsApp-Image-2026-06-15-at-15.05.29.jpeg',
        'nom2' => 'Laurent DELOUYE',
        'tel2' => '01 64 75 80 24',

        // Profil 3
        'photo3' => '/wp-content/uploads/2026/06/WhatsApp-Image-2026-06-12-at-14.13.04.jpeg',
        'nom3' => 'Gael SICARD',
        'tel3' => '01 64 75 80 24',
    ];

    $a = shortcode_atts($defaults, $atts);

    ob_start();
    ?>
    <style>
        .intranet-contact-wrapper {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);
            font-family: brandon-grotesque;
            margin: 25px auto;
            max-width: 1200px;
            width: 100%;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Nouveau bandeau pour l'adresse mail générale du service */
        .intranet-contact-global-mail {
            background: #f0fdf4;
            /* Vert très léger ou #eff6ff pour du bleu indigo */
            border: 1px dashed #bbf7d0;
            padding: 14px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .intranet-contact-global-label {
            font-size: 14px;
            font-weight: 600;
            color: #166534;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .intranet-contact-global-link {
            font-size: 15px;
            font-weight: 700;
            color: #15803d !important;
            text-decoration: none !important;
            background: #ffffff;
            padding: 6px 14px;
            border-radius: 6px;
            border: 1px solid #bbf7d0;
            transition: all 0.2s ease;
        }

        .intranet-contact-global-link:hover {
            background: #15803d;
            color: #ffffff !important;
            border-color: #15803d;
        }

        /* Grille des profils */
        .intranet-contact-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .intranet-contact-card {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            padding: 16px;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .intranet-contact-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.04);
            border-color: #cbd5e1;
        }

        .intranet-contact-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            flex-shrink: 0;
        }

        .intranet-contact-details {
            display: flex;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
        }

        .intranet-contact-name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 2px 0 !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .intranet-contact-link {
            font-size: 12px;
            color: #475569;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .intranet-contact-link:hover {
            color: #4f46e5;
        }

        /* Responsive Mobile */
        @media (max-width: 960px) {
            .intranet-contact-global-mail {
                flex-direction: column;
                text-align: center;
                padding: 16px;
            }

            .intranet-contact-global-link {
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }

            .intranet-contact-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
    </style>

    <div class="intranet-contact-wrapper">

        <!-- BANDEAU MAIL DU SERVICE -->
        <div class="intranet-contact-global-mail">
            <div class="intranet-contact-global-label">
                📧 Adresse mail du service informatique :
            </div>
            <a href="mailto:<?php echo esc_url($a['email_service']); ?>" class="intranet-contact-global-link">
                <?php echo esc_html($a['email_service']); ?>
            </a>
        </div>

        <!-- GRILLE DES 3 COMPTES -->
        <div class="intranet-contact-grid">
            <?php for ($i = 1; $i <= 3; $i++):
                $tel_clean = str_replace(' ', '', $a['tel' . $i]);
                ?>
                <div class="intranet-contact-card">
                    <img class="intranet-contact-avatar" src="<?php echo esc_url($a['photo' . $i]); ?>"
                        alt="<?php echo esc_attr($a['nom' . $i]); ?>">
                    <div class="intranet-contact-details">
                        <h4 class="intranet-contact-name"><?php echo esc_html($a['nom' . $i]); ?></h4>

                        <a href="tel:<?php echo esc_attr($tel_clean); ?>" class="intranet-contact-link">
                            📞 <?php echo esc_html($a['tel' . $i]); ?>
                        </a>

                    </div>
                </div>
            <?php endfor; ?>
        </div>

    </div>
    <?php
    return ob_get_clean();
}