document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const openBtn = document.getElementById('open-horoscope');
    const wrapper = document.getElementById('zodiac-wrapper');
    const overlay = document.getElementById('horoscope-modal-overlay');
    const textBox = document.getElementById('horoscope-modal-text');
    const closeBtn = document.getElementById('close-horo-modal');
    const zodiacButtons = document.querySelectorAll('.zodiac-btn');

    if (!openBtn || !wrapper || !overlay || !textBox) return;

    // Gestion de l'ouverture/fermeture du tiroir des signes
    openBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (wrapper.classList.contains('show')) {
            wrapper.classList.remove('show');
            openBtn.textContent = '🔮 Voir Votre Horoscope du jour';
        } else {
            wrapper.classList.add('show');
            openBtn.textContent = '❌ Fermer la liste';
        }
    });

    const signs = {
        aries: 'Bélier', taurus: 'Taureau', gemini: 'Gémeaux', cancer: 'Cancer',
        leo: 'Lion', virgo: 'Vierge', libra: 'Balance', scorpio: 'Scorpion',
        sagittarius: 'Sagittaire', capricorn: 'Capricorne', aquarius: 'Verseau', pisces: 'Poissons'
    };

    const emojis = {
        aries: '♈', taurus: '♉', gemini: '♊', cancer: '♋', leo: '♌',
        virgo: '♍', libra: '♎', scorpio: '♏', sagittarius: '♐',
        capricorn: '♑', aquarius: '♒', pisces: '♓'
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function openModal() {
        textBox.innerHTML = '<div class="horo-loading-wrapper"><div class="horo-spinner"></div><p>Interrogation des astres...</p></div>';
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // Bloque le scroll du site arrière
    }

    function closeModal() {
        overlay.classList.remove('show');
        document.body.style.overflow = ''; // Libère le scroll
        setTimeout(() => { textBox.innerHTML = ''; }, 300);
    }

    function displayPrediction(text, sign) {
        textBox.innerHTML = `
            <div class="horo-modal-header">
                <span class="horo-modal-emoji">${emojis[sign] || ''}</span>
                <h2 class="horo-modal-title">Horoscope ${signs[sign] || sign}</h2>
                <div class="horo-modal-date">Aujourd'hui</div>
            </div>
            <div class="horo-modal-reading-body">${escapeHtml(text)}</div>
        `;
    }

    // Clic sur les boutons de signes
    zodiacButtons.forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const sign = this.getAttribute('data-sign');
            openModal();

            const formData = new FormData();
            formData.append('action', 'horoscope_overlay_ajax');
            formData.append('sign', sign);

            // Version dynamique récupérée depuis l'objet localisé par WordPress
            fetch(wpHoroArgs.ajaxurl, { 
                method: 'POST', 
                body: formData 
            })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.success) {
                    displayPrediction(data.data.text, sign);
                } else {
                    textBox.innerHTML = '<div class="horo-error">⚠️ Impossible de récupérer l\'horoscope en direct.</div>';
                }
            })
            .catch(function () {
                textBox.innerHTML = '<div class="horo-error">⚠️ Erreur réseau lors de la connexion à l\'intranet.</div>';
            });
        });
    });

    // Clic bouton fermer
    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    // Clic à l'extérieur de la modale pour fermer
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeModal();
    });

    // Touche Échap pour fermer
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('show')) {
            closeModal();
        }
    });
});