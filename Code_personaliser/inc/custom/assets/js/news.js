/**
 * Logique JavaScript pour le filtrage des News Internes
 *
 * Gère l'activation des onglets de filtrage et applique des transitions
 * fluides d'affichage/masquage sur les cartes d'actualités.
 */
(function () {
    document.addEventListener('DOMContentLoaded', () => {
        const tabs = document.querySelectorAll('.news-filter-tab');
        const cards = document.querySelectorAll('.news-card-item');

        if (!tabs.length || !cards.length) return;

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Met à jour la classe active sur les onglets
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                const filter = tab.dataset.filter;

                cards.forEach(card => {
                    const categoriesAttr = card.dataset.categories || '';
                    const categories = categoriesAttr.split(',');

                    // Annule tout timeout en cours pour cette carte (évite les conflits de clics rapides)
                    if (card.dataset.timeoutId) {
                        clearTimeout(parseInt(card.dataset.timeoutId, 10));
                    }

                    if (filter === 'all' || categories.includes(filter)) {
                        card.style.display = 'flex';
                        // Force un reflow pour appliquer l'effet de transition
                        card.offsetHeight;
                        
                        const tid = setTimeout(() => {
                            card.style.opacity = '1';
                            card.style.transform = 'scale(1)';
                        }, 10);
                        card.dataset.timeoutId = tid;
                    } else {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.95)';
                        
                        const tid = setTimeout(() => {
                            card.style.display = 'none';
                        }, 250);
                        card.dataset.timeoutId = tid;
                    }
                });
            });
        });
    });
})();
