document.querySelectorAll('form[data-document]').forEach((form) => {
    const bouton = form.querySelector('button');
    const message = form.querySelector('[role="status"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (bouton.disabled) return;

        bouton.disabled = true;
        message.textContent = 'Préparation du PDF…';
        try {
            const reponse = await fetch(form.dataset.document, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                mode: 'same-origin',
            });
            if (reponse.status === 401) {
                message.textContent = 'Session expirée. Reconnectez-vous pour télécharger le PDF.';
                return;
            }
            if (reponse.status === 404) {
                message.textContent = 'Ce document n’est plus disponible. Actualisez la page.';
                return;
            }
            if (!reponse.ok) throw new Error('Erreur de téléchargement');

            const { nom, contenu } = await reponse.json();
            const donnees = atob(contenu);
            if (!donnees.startsWith('%PDF-')) throw new Error('PDF invalide');

            const octets = Uint8Array.from(donnees, (c) => c.charCodeAt(0));
            const pdf = new Blob([octets], { type: 'application/pdf' });
            const lien = document.createElement('a');
            lien.href = URL.createObjectURL(pdf);
            lien.download = nom;
            document.body.appendChild(lien);
            try {
                lien.click();
                message.textContent = '';
            } finally {
                lien.remove();
                setTimeout(() => URL.revokeObjectURL(lien.href), 60000);
            }
        } catch {
            message.textContent = 'Téléchargement impossible. Veuillez réessayer.';
        } finally {
            bouton.disabled = false;
        }
    });
});
