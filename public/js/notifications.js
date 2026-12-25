(() => {
    const liste = document.getElementById('alertes-client');
    const badge = document.getElementById('nombre-alertes');
    if (!liste || !badge) return;

    let enCours = false;
    let precedent;
    const options = {
        headers: { Accept: 'application/json' },
        mode: 'same-origin',
        cache: 'no-store',
    };

    function compter(nombre) {
        badge.hidden = !nombre;
        badge.textContent = nombre + (nombre > 1 ? ' notifications' : ' notification');
    }

    async function actualiser() {
        if (document.hidden || enCours) return;
        enCours = true;
        try {
            const reponse = await fetch(liste.dataset.url, options);
            if (reponse.status === 401) {
                liste.replaceChildren();
                compter(0);
                precedent = undefined;
                return;
            }
            if (!reponse.ok) return;
            const donnees = await reponse.json();
            if (donnees.compte !== liste.dataset.compte) {
                liste.replaceChildren();
                compter(0);
                precedent = undefined;
                return;
            }
            if (precedent !== donnees.html) {
                liste.innerHTML = donnees.html;
                precedent = donnees.html;
                compter(donnees.nombre);
            }
        } catch {
            // Conserver les alertes visibles et réessayer au prochain passage.
        } finally {
            enCours = false;
        }
    }

    document.addEventListener('visibilitychange', actualiser);
    window.setInterval(actualiser, 30000);
})();
