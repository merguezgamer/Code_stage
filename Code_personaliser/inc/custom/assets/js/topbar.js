(function() {
    'use strict';

    function showTopbar(topbar) {
        const version = topbar.dataset.version || 'default';
        const message = topbar.querySelector('.intranet-topbar-message')?.textContent.trim() || '';
        const storageKey = 'intranet_topbar_dismissed_' + version + '_' + message.substring(0, 20).replace(/\s+/g, '_');

        // Vérifie si la barre a été fermée
        if (sessionStorage.getItem(storageKey) === 'true') {
            topbar.style.display = 'none';
            return;
        }

        // Affiche la barre avec animation
        requestAnimationFrame(function() {
            topbar.classList.add('visible');
        });

        // Gère le bouton de fermeture
        const closeBtn = topbar.querySelector('.intranet-topbar-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                topbar.style.display = 'none';
                sessionStorage.setItem(storageKey, 'true');
            });
        }
    }

    function initTopbar() {
        const topbar = document.getElementById('intranet-topbar');
        if (topbar) {
            showTopbar(topbar);
            return;
        }

        // Si la barre n'existe pas encore, on écoute les changements du DOM
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                const topbar = document.getElementById('intranet-topbar');
                if (topbar) {
                    observer.disconnect();
                    requestAnimationFrame(function() {
                        showTopbar(topbar);
                    });
                }
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    // Attend que le DOM soit prêt
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            requestAnimationFrame(initTopbar);
        });
    } else {
        requestAnimationFrame(initTopbar);
    }
})();