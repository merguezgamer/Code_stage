(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {

		/* ==========================================================================
		   1. GESTION DE LA MODALE AVEC ISOLATION D'ÉVÈNEMENT
		   ========================================================================== */
		const modal = document.getElementById('ideeModal');
		const btnOpen = document.getElementById('openIdeeModalBtn'); // Le bouton dans la sidebar
		const btnClose = document.getElementById('closeIdeeModalBtn');

		if (modal && btnOpen) {
			btnOpen.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation(); // BLOQUE LE LIEN DU PARENT (La carte /boite-a-idees)
				modal.style.display = 'block';
			});

			if (btnClose) {
				btnClose.addEventListener('click', () => modal.style.display = 'none');
			}

			window.addEventListener('click', (e) => {
				if (e.target === modal) modal.style.display = 'none';
			});
		}

		/* ==========================================================================
		   2. SOUMISSION AJAX DU FORMULAIRE
		   ========================================================================== */
		const form = document.getElementById('boiteIdeesForm');
		const formMessage = document.getElementById('formMessage-ideas');

		if (form) {
			form.addEventListener('submit', async (e) => {
				e.preventDefault();
				formMessage.textContent = 'Envoi en cours...';
				formMessage.className = 'form-message';
				formMessage.style.display = 'block';

				const formData = new FormData(form);
				try {
					const response = await fetch(intranetIdeas.ajaxurl, {
						method: 'POST',
						body: formData,
						headers: { 'X-Requested-With': 'XMLHttpRequest' }
					});

					if (!response.ok) throw new Error('Erreur réseau');

					const data = await response.json();
					if (data.success) {
						formMessage.textContent = data.data;
						formMessage.className = 'form-message success';
						form.reset();
						setTimeout(() => {
							modal.style.display = 'none';
							formMessage.style.display = 'none';
						}, 2500);
					} else {
						formMessage.textContent = data.data?.message || 'Erreur';
						formMessage.className = 'form-message error';
					}
				} catch (error) {
					formMessage.textContent = 'Erreur serveur. Veuillez réessayer.';
					formMessage.className = 'form-message error';
				}
			});
		}

		/* ==========================================================================
		   3. SYSTÈME DE VOTE
		   ========================================================================== */
		let clientId = localStorage.getItem('intranet_client_id');
		if (!clientId) {
			clientId = Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
			localStorage.setItem('intranet_client_id', clientId);
		}

		let localVotes = JSON.parse(localStorage.getItem('intranet_votes')) || {};

		const voteContainers = document.querySelectorAll('.idee-vote-container');

		voteContainers.forEach(container => {
			const postId = container.dataset.postId;
			const btnUp = container.querySelector('.upvote');
			const btnDown = container.querySelector('.downvote');
			const scoreSpan = container.querySelector('.vote-score');

			// Sync class active with local storage if not already handled by PHP
			if (localVotes[postId] === 'up') {
				btnUp.classList.add('active');
				btnDown.classList.remove('active');
			} else if (localVotes[postId] === 'down') {
				btnDown.classList.add('active');
				btnUp.classList.remove('active');
			} else {
				if (btnUp.classList.contains('active')) localVotes[postId] = 'up';
				else if (btnDown.classList.contains('active')) localVotes[postId] = 'down';
				localStorage.setItem('intranet_votes', JSON.stringify(localVotes));
			}

			const handleVote = async (type) => {
				const formData = new URLSearchParams();
				formData.append('action', 'vote_idee');
				formData.append('post_id', postId);
				formData.append('type', type);
				formData.append('client_id', clientId);
				formData.append('nonce', intranetIdeas.nonce);

				try {
					const response = await fetch(intranetIdeas.ajaxurl, {
						method: 'POST',
						body: formData,
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
					});

					const data = await response.json();

					if (data.success) {
						scoreSpan.textContent = data.data.new_score;
						if (type === 'up') {
							btnUp.classList.toggle('active');
							btnDown.classList.remove('active');
							if (btnUp.classList.contains('active')) localVotes[postId] = 'up';
							else delete localVotes[postId];
						} else {
							btnDown.classList.toggle('active');
							btnUp.classList.remove('active');
							if (btnDown.classList.contains('active')) localVotes[postId] = 'down';
							else delete localVotes[postId];
						}
						localStorage.setItem('intranet_votes', JSON.stringify(localVotes));
					} else {
						alert(data.data || "Erreur lors du vote");
					}
				} catch (err) {
					console.error("Erreur de vote", err);
				}
			};

			btnUp.addEventListener('click', () => handleVote('up'));
			btnDown.addEventListener('click', () => handleVote('down'));
		});

	});
})();