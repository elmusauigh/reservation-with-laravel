// Une photo peut être supprimée entre l'affichage de la liste et son chargement.
for (const photo of document.querySelectorAll('img[data-photo-salle]')) {
    const afficherRemplacement = () => {
        const message = document.createElement('div');
        message.className = 'room-img empty-photo';
        message.textContent = 'Photo indisponible';
        photo.replaceWith(message);
    };

    if (photo.complete && photo.naturalWidth === 0) {
        afficherRemplacement();
    } else {
        photo.addEventListener('error', afficherRemplacement, { once: true });
    }
}
