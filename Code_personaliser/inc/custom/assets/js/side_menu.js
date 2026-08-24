
    (function() {
        // Cette fonction s'exécute immédiatement
        const menuToggle = document.getElementById('vehiculesMenuToggle');
        const submenu = document.getElementById('vehiculesSubmenu');

        if (menuToggle && submenu) {
            menuToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation(); // Empêche le clic de remonter aux autres éléments
                
                menuToggle.classList.toggle('is-open');
                submenu.classList.toggle('is-open');
            });

            document.addEventListener('click', function(e) {
                if (!menuToggle.contains(e.target) && !submenu.contains(e.target)) {
                    menuToggle.classList.remove('is-open');
                    submenu.classList.remove('is-open');
                }
            });
        }
    })();

document.addEventListener("DOMContentLoaded", function() {
    
    // On ajoute ".dropdown-arrow" à la liste des SVG à nettoyer
    var astraSvgs = document.querySelectorAll(".ast-arrow-svg, .ast-mobile-svg, .ast-menu2-svg, .dropdown-arrow");
    
    astraSvgs.forEach(function(svg) {
        if (svg) {
            // CORRECTION PRINCIPALE : On masque le SVG pour les technologies d'assistance
            svg.setAttribute("role", "img");
            svg.setAttribute("aria-hidden", "true");
            svg.setAttribute("focusable", "false");

            // Sécurité pour le lien/bouton parent (uniquement pour le bouton de retour en haut ou le menu mobile)
            var parentLink = svg.closest("a, button");
            if (parentLink) {
                
                // Si c'est le bouton de retour en haut
                if (parentLink.id === "ast-scroll-top" || parentLink.classList.contains("ast-scroll-to-top")) {
                    if (!parentLink.getAttribute("aria-label")) {
                        parentLink.setAttribute("aria-label", "Retour en haut de la page");
                    }
                }
                
                // Si c'est le menu mobile principal
                else if (svg.classList.contains("ast-mobile-svg") || svg.classList.contains("ast-menu2-svg")) {
                    if (!parentLink.getAttribute("aria-label")) {
                        parentLink.setAttribute("aria-label", "Menu de navigation mobile");
                    }
                }
                
                // Pour ".dropdown-arrow", on n'entre dans aucune condition ci-dessus.
                // Le script applique uniquement le aria-hidden sur le SVG et laisse le texte du lien intact.
            }
        }
    });

});