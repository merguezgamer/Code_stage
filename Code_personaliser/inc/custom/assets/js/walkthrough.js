document.addEventListener('DOMContentLoaded', function () {
    // Éléments UI pour le lancement manuel
    const proposalToast = document.getElementById('walkthrough-proposal');
    const btnStart = document.getElementById('btn-start-walkthrough');
    const btnDismiss = document.getElementById('btn-dismiss-walkthrough');
    const btnTrigger = document.getElementById('btn-trigger-walkthrough');

    // Vérifier si l'utilisateur a déjà vu ou ignoré la visite guidée
    const hasSeenWalkthrough = localStorage.getItem('intranet_walkthrough_seen');

    if (!hasSeenWalkthrough && proposalToast) {
        proposalToast.style.display = 'block';
        proposalToast.setAttribute('aria-hidden', 'false');
    }

    // Configuration de Driver.js
    const driverObj = window.driver.js.driver({
        showProgress: true,
        animate: true,
        allowClose: true,
        doneBtnText: 'Terminer',
        closeBtnText: 'Fermer',
        nextBtnText: 'Suivant ➔',
        prevBtnText: '⬅ Précédent',
        progressText: 'Étape {{current}} sur {{total}}',
        onDestroyStarted: () => {
            if (!driverObj.hasNextStep() || confirm("Voulez-vous quitter la visite guidée ?")) {
                // Nettoyer le dummy si la visite est interrompue
                const dummy = document.getElementById('horoscope-driver-dummy');
                if (dummy) {
                    dummy.style.width = '0px';
                    dummy.style.height = '0px';
                    dummy.style.top = '0px';
                    dummy.style.left = '0px';
                }
                driverObj.destroy();
            }
        },
        onPopoverRender: (popover, { config, state }) => {
            // Personnalisation éventuelle du popover
        }
    });

    // Fonction pour générer les étapes dynamiquement en fonction de ce qui est présent sur la page
    function getWalkthroughSteps() {
        const steps = [];

        // Utilitaire pour vérifier si un élément est réellement visible à l'écran
        const isVisible = (elem) => {
            if (!elem) return false;
            const style = window.getComputedStyle(elem);
            return style.display !== 'none' && style.visibility !== 'hidden' && (elem.offsetHeight > 0 || elem.offsetWidth > 0);
        };

        const mobileHeader = document.querySelector('.ast-mobile-header-wrap') || document.querySelector('.ast-mobile-header');

        // Gestion séparée pour le Mobile
        if (isVisible(mobileHeader)) {
            steps.push({
                element: mobileHeader,
                popover: {
                    title: 'Menu Mobile',
                    description: 'Accédez à toutes les rubriques de l\'intranet, aux actualités et à vos outils métiers directement depuis ce menu.',
                    side: "bottom", align: 'start'
                }
            });
        } else {
            // 1. Barre de navigation haute (Desktop)
            const aboveHeader = document.querySelector('.ast-above-header-wrap');
            if (isVisible(aboveHeader)) {
                steps.push({
                    element: aboveHeader,
                    popover: {
                        title: 'Barre de navigation',
                        description: 'Dans cette barre de navigation, vous pouvez retrouver vos lectures situées sur la page des publications de la ville, ainsi que l\'accès aux ressources et informations des différents services.',
                        side: "bottom", align: 'start'
                    }
                });
            }

            // 2. En-tête (Desktop)
            const mainHeader = document.querySelector('.ast-main-header-wrap') || document.querySelector('header');
            if (isVisible(mainHeader)) {
                steps.push({
                    element: mainHeader,
                    popover: {
                        title: 'En-tête',
                        description: 'Dans l\'en-tête, vous retrouverez la section des informations de la journée ainsi que vos raccourcis vers vos accès métiers.',
                        side: "bottom", align: 'start'
                    }
                });
            }
        }

        // 3. Météo et Salutations
        const block25 = document.querySelector('#block-25');
        if (isVisible(block25)) {
            steps.push({
                element: block25,
                popover: {
                    title: 'Informations de la journée',
                    description: 'Un résumé de votre journée avec la fête du jour et les prévisions météorologiques locales.',
                    side: "bottom", align: 'start'
                }
            });
        }

        // 4. Horoscope
        const horoscopeContainer = document.querySelector('.horoscope-container');
        if (isVisible(horoscopeContainer)) {
            let dummy = document.getElementById('horoscope-driver-dummy');
            if (!dummy) {
                dummy = document.createElement('div');
                dummy.id = 'horoscope-driver-dummy';
                dummy.style.position = 'absolute';
                dummy.style.pointerEvents = 'none';
                dummy.style.background = 'transparent';
                dummy.style.top = '0px';
                dummy.style.left = '0px';
                dummy.style.width = '0px';
                dummy.style.height = '0px';
                document.body.appendChild(dummy);
            }

            steps.push({
                element: '#horoscope-driver-dummy',
                popover: {
                    title: 'Horoscope du Jour',
                    description: 'Découvrez ce que les astres vous réservent ! L\'horoscope s\'ouvre automatiquement pour vous laisser choisir votre signe.',
                    side: "top", align: 'center'
                },
                onHighlightStarted: (element) => {
                    const container = document.querySelector('.horoscope-container');
                    if (container && element) {
                        const rect = container.getBoundingClientRect();
                        element.style.top = (rect.top + window.scrollY) + 'px';
                        element.style.left = (rect.left + window.scrollX) + 'px';
                        element.style.width = rect.width + 'px';
                        element.style.height = rect.height + 'px';
                    }

                    const openBtn = document.querySelector('#open-horoscope');
                    const wrapper = document.querySelector('#zodiac-wrapper');
                    if (openBtn && wrapper && !wrapper.classList.contains('show')) {
                        openBtn.click();
                    }
                },
                onHighlighted: (element) => {
                    const container = document.querySelector('.horoscope-container');
                    const wrapper = document.querySelector('#zodiac-wrapper');
                    if (container && wrapper && element) {
                        setTimeout(() => {
                            const containerRect = container.getBoundingClientRect();
                            const wrapperRect = wrapper.getBoundingClientRect();
                            
                            const top = Math.min(containerRect.top, wrapperRect.top) + window.scrollY;
                            const left = Math.min(containerRect.left, wrapperRect.left) + window.scrollX;
                            const right = Math.max(containerRect.right, wrapperRect.right);
                            const bottom = Math.max(containerRect.bottom, wrapperRect.bottom);
                            
                            element.style.top = top + 'px';
                            element.style.left = left + 'px';
                            element.style.width = (right - left) + 'px';
                            element.style.height = (bottom - top) + 'px';
                            
                            window.dispatchEvent(new Event('resize'));
                        }, 350);
                    }
                },
                onDeselected: (element) => {
                    const openBtn = document.querySelector('#open-horoscope');
                    const wrapper = document.querySelector('#zodiac-wrapper');
                    if (openBtn && wrapper && wrapper.classList.contains('show')) {
                        openBtn.click();
                    }
                    if (element) {
                        element.style.width = '0px';
                        element.style.height = '0px';
                        element.style.top = '0px';
                        element.style.left = '0px';
                    }
                }
            });
        }

        // 5. Bouton Outlook
        const Outlookbutton = document.querySelector('.btn-outlook');
        if (isVisible(Outlookbutton)) {
            steps.push({
                element: Outlookbutton,
                popover: {
                    title: 'Vos prochains rendez-vous',
                    description: 'Un accès direct à votre calendrier Outlook. Le bouton affiche en temps réel la prochaine réunion ou le prochain événement de votre journée.',
                    side: "top", align: 'center'
                }
            });
        }

        // 5bis. Outils et Logiciels (Software Grid)
        const softwareContainer = document.querySelector('.software-container') || document.querySelector('.software-grid');
        if (isVisible(softwareContainer)) {
            steps.push({
                element: softwareContainer,
                popover: {
                    title: 'Vos Outils Métiers',
                    description: 'Un accès direct à toutes vos applications et logiciels quotidiens (Actes, Rhapsodie, e-Atal, etc.).',
                    side: "top", align: 'center'
                }
            });
        }

        // 6. Menu Latéral
        const sideMenu = document.querySelector('.side-menu-wrapper') || document.querySelector('.intranet-menu-vertical-colored');
        if (isVisible(sideMenu)) {
            steps.push({
                element: sideMenu,
                popover: {
                    title: 'Menu de Navigation',
                    description: 'Accédez rapidement aux rubriques clés de la collectivité : Annuaire, menus de la Cantine, Réservation de véhicules, etc.',
                    side: "right", align: 'start'
                }
            });
        }

        // 7. Actualité Interne
        // const internalNews = document.querySelector('.wp-block-query.is-layout-flow.wp-block-query-is-layout-flow');
        // if (isVisible(internalNews)) {
        //     steps.push({
        //         element: internalNews,
        //         popover: {
        //             title: 'Actualités Internes',
        //             description: 'Retrouvez ici toutes les dernières communications, notes de service et informations de la ville.',
        //             side: "top", align: 'start'
        //         }
        //     });
        // }

        // 8. Calendrier (Agenda Interne)
        const calendar = document.querySelector('.event-calendar-layout');
        if (isVisible(calendar)) {
            steps.push({
                element: calendar,
                popover: {
                    title: 'Calendrier des sorties à Coulommiers',
                    description: 'Consultez l\'agenda complet des événements et manifestations à venir sur la commune.',
                    side: "left", align: 'start'
                }
            });
        }

        // 9. Flux RSS / Actualités externes
        const rssFeed = document.querySelector('.rss-ui');
        if (isVisible(rssFeed)) {
            steps.push({
                element: rssFeed,
                popover: {
                    title: 'Actualités de la Ville',
                    description: 'Suivez en direct le flux d\'actualités grand public publié sur le site officiel de la ville de Coulommiers.',
                    side: "left", align: 'start'
                }
            });
        }

        // --- ÉTAPES SPÉCIFIQUES INFORMATIQUE ---
        const itContacts = document.querySelector('.intranet-contact-wrapper');
        if (isVisible(itContacts)) {
            steps.push({
                element: itContacts,
                popover: {
                    title: 'Équipe Informatique',
                    description: 'Retrouvez les coordonnées et les fiches de contact direct des membres du service informatique.',
                    side: "left", align: 'start'
                }
            });
        }

        const cyberNews = document.querySelector('.actu-carousel-container');
        if (isVisible(cyberNews)) {
            steps.push({
                element: cyberNews,
                popover: {
                    title: 'Actualités Cybermalveillance',
                    description: 'Restez informé des dernières alertes de sécurité et des conseils de l\'ANSSI et du gouvernement en matière de cybersécurité.',
                    side: "top", align: 'center'
                }
            });
        }

        const tutoCard = document.querySelector('.resource-mosaic-grid a[href*="/tutoriels"]');
        if (isVisible(tutoCard)) {
            steps.push({
                element: tutoCard,
                popover: {
                    title: 'Tutoriels & Guides',
                    description: 'Accédez à l\'ensemble de nos fiches pratiques et procédures pour vous accompagner au quotidien sur vos outils numériques.',
                    side: "bottom", align: 'center'
                }
            });
        }

        const cafeCard = document.querySelector('.resource-mosaic-grid a[href*="/cafe-numerique"]');
        if (isVisible(cafeCard)) {
            steps.push({
                element: cafeCard,
                popover: {
                    title: 'Café Numérique',
                    description: 'Retrouvez les supports de présentation, documentations et comptes-rendus de nos sessions du Café Numérique.',
                    side: "bottom", align: 'center'
                }
            });
        }

        const formCard = document.querySelector('.resource-mosaic-grid div.resource-card:not(a)');
        if (isVisible(formCard)) {
            steps.push({
                element: formCard,
                popover: {
                    title: 'Formulaires & Demandes',
                    description: 'Besoin d\'une ouverture de compte ou de matériel spécifique ? Utilisez ces formulaires en complément du logiciel GLPI / E-ATAL.',
                    side: "bottom", align: 'center'
                }
            });
        }

        const charteCard = document.querySelector('.resource-mosaic-grid a[href*="/charte"]');
        if (isVisible(charteCard)) {
            steps.push({
                element: charteCard,
                popover: {
                    title: 'Charte Informatique',
                    description: 'Consultez les règles de bon usage, les droits et les devoirs liés à l\'utilisation des outils numériques de la commune.',
                    side: "bottom", align: 'center'
                }
            });
        }

        const projetCard = document.querySelector('.resource-mosaic-grid a[href*="/feuille-de-route"]');
        if (isVisible(projetCard)) {
            steps.push({
                element: projetCard,
                popover: {
                    title: 'Projets Informatiques',
                    description: 'Suivez l\'avancement des déploiements techniques et découvrez la feuille de route pluriannuelle du service informatique.',
                    side: "bottom", align: 'center'
                }
            });
        }
        // --- FIN ÉTAPES SPÉCIFIQUES INFORMATIQUE ---

        // 10. Accessibilité
        const a11yWidget = document.querySelector('.a11y-widget') || document.getElementById('a11y-toggle-btn');
        if (isVisible(a11yWidget)) {
            steps.push({
                element: a11yWidget,
                popover: {
                    title: 'Accessibilité',
                    description: 'Adaptez le confort visuel de l\'intranet à vos besoins : modification de la taille du texte, gestion des contrastes et modes d\'affichage spécifiques.',
                    side: "top", align: 'end'
                }
            });
        }

        // Si aucun élément spécifique n'est trouvé (page très simple)
        if (steps.length === 0) {
            steps.push({
                popover: {
                    title: 'Bienvenue',
                    description: 'Explorez cette page pour découvrir son contenu.',
                }
            });
        }

        return steps;
    }

    // Lancer la visite
    function startWalkthrough() {
        const steps = getWalkthroughSteps();
        if (steps.length > 0) {
            driverObj.setSteps(steps);
            driverObj.drive();
        }
        
        // Enregistrer qu'il l'a vue
        localStorage.setItem('intranet_walkthrough_seen', 'true');
        
        // Cacher le toast
        if (proposalToast) {
            proposalToast.style.display = 'none';
            proposalToast.setAttribute('aria-hidden', 'true');
        }
    }

    // Écouteurs d'événements
    if (btnStart) {
        btnStart.addEventListener('click', startWalkthrough);
    }

    if (btnDismiss) {
        btnDismiss.addEventListener('click', function() {
            localStorage.setItem('intranet_walkthrough_seen', 'true');
            proposalToast.style.display = 'none';
            proposalToast.setAttribute('aria-hidden', 'true');
        });
    }

    if (btnTrigger) {
        btnTrigger.addEventListener('click', startWalkthrough);
    }
});