/**
 * Module d'interactivité JavaScript pour les Petites Annonces
 *
 * Gère l'ouverture, la fermeture de la modale de création d'annonce et
 * l'envoi asynchrone (Fetch API) des données du formulaire vers l'API AJAX de WordPress.
 */
(function() {
	'use strict';

	document.addEventListener('DOMContentLoaded', function() {
		// Éléments du DOM
		const openButton = document.getElementById('openAnnonceForm');
		const formOverlay = document.getElementById('annonceFormContainer');
		const form = document.getElementById('petiteAnnonceForm');
		const formMessage = document.getElementById('formMessage');
		const closeButton = document.querySelector('.close-form');

		// Arrête l'exécution si le shortcode de la carte d'annonce n'est pas présent sur la page
		if (!openButton) return;

		/**
		 * Alterne l'affichage de la modale de formulaire d'annonce.
		 * Réinitialise également le formulaire et les messages lors de la fermeture.
		 *
		 * @param {boolean} show Vrai pour afficher, faux pour masquer
		 */
		function toggleForm(show) {
			formOverlay.style.display = show ? 'flex' : 'none';
			if (!show) {
				formMessage.style.display = 'none';
				form.reset();
			}
		}

		// Listeners d'ouverture et fermeture
		openButton.addEventListener('click', () => toggleForm(true));
		closeButton.addEventListener('click', () => toggleForm(false));

		// Fermeture en cliquant en dehors de la boîte blanche (sur l'overlay de fond)
		formOverlay.addEventListener('click', (e) => {
			if (e.target === formOverlay) toggleForm(false);
		});

		// Soumission asynchrone du formulaire
		form.addEventListener('submit', async (e) => {
			e.preventDefault();

			// État de chargement initial
			formMessage.textContent = 'Envoi en cours...';
			formMessage.className = 'form-message';
			formMessage.style.display = 'block';

			const formData = new FormData(form);

			try {
				// URL de fallback si la variable localisée de WP n'est pas définie
				const requestUrl = (typeof intranetAnnonces !== 'undefined') 
					? intranetAnnonces.ajaxurl 
					: '/wp-admin/admin-ajax.php';

				const response = await fetch(requestUrl, {
					method: 'POST',
					body: formData,
					headers: { 'X-Requested-With': 'XMLHttpRequest' },
					credentials: 'same-origin'
				});

				if (!response.ok) throw new Error('Erreur de communication avec le serveur.');

				const data = await response.json();

				if (data.success) {
					formMessage.textContent = 'Annonce publiée avec succès !';
					formMessage.className = 'form-message success';
					form.reset();
					// Recharge la page après 1 seconde pour afficher la nouvelle annonce
					setTimeout(() => location.reload(), 3500);
				} else {
					formMessage.textContent = data.data?.message || 'Une erreur est survenue';
					formMessage.className = 'form-message error';
				}
			} catch (error) {
				formMessage.textContent = 'Une erreur est survenue. Veuillez réessayer.';
				formMessage.className = 'form-message error';
				console.error('Error:', error);
			}
		});
	});
})();

// Gestion du bouton Archiver
document.querySelectorAll('.archive-annonce-btn').forEach(button => {
    button.addEventListener('click', async function(e) {
        e.preventDefault();
        
        if (!confirm('Voulez-vous vraiment faire disparaître cette annonce de l\'intranet ?')) {
            return;
        }

        const postId = this.getAttribute('data-post-id');
        const itemContainer = document.getElementById(`annonce-${postId}`);

        // On prépare les données pour la requête AJAX
        const archiveData = new FormData();
        archiveData.append('action', 'archive_petite_annonce');
        archiveData.append('post_id', postId);
        // On réutilise le nonce du formulaire pour la sécurité
        const nonceField = document.querySelector('#petiteAnnonceForm input[name="nonce"]');
        if (nonceField) archiveData.append('nonce', nonceField.value);

        try {
            const requestUrl = (typeof intranetAnnonces !== 'undefined') ? intranetAnnonces.ajaxurl : '/wp-admin/admin-ajax.php';
            const response = await fetch(requestUrl, {
                method: 'POST',
                body: archiveData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const data = await response.json();

            if (data.success) {
                // Effet visuel : on fait disparaître la carte en douceur
                itemContainer.style.transition = 'all 0.4s ease';
                itemContainer.style.opacity = '0';
                itemContainer.style.transform = 'scale(0.9)';
                setTimeout(() => itemContainer.remove(), 400);
            } else {
                alert(data.data?.message || 'Erreur lors de la mise en archives.');
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Une erreur réseau est survenue.');
        }
    });
});