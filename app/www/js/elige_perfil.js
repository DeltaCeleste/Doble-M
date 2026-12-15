document.addEventListener('DOMContentLoaded', () => {
    const profileOptions = document.querySelectorAll('.opcion-perfil');
    const selectedProfileInput = document.getElementById('perfil-seleccionado');

    if (!profileOptions.length) {
        return;
    }

    profileOptions.forEach(option => {
        option.addEventListener('click', () => {
            // Desmarcar todas las opciones de perfil
            profileOptions.forEach(item => {
                item.setAttribute('aria-pressed', 'false');
            });

            // Marcar el perfil seleccionado
            option.setAttribute('aria-pressed', 'true');

            const selectedUserId = option.dataset.idUsuario || option.dataset.perfil || option.dataset.id || '';
            const selectedFormat = (option.dataset.formatoVisual || 'picto').toLowerCase().trim();

            if (!selectedUserId) {
                return;
            }

            if (selectedProfileInput) {
                selectedProfileInput.value = selectedUserId;
            }

            const searchParams = new URLSearchParams(window.location.search);
            const groupId = searchParams.get('id_grupo');

            // Elegir pantalla de acceso según el formato visual del estudiante
            const targetPage = (selectedFormat === 'texto')
                ? 'login_estudiante.php'
                : 'login_pin.php';

            const destinationUrl = new URL(targetPage, window.location.href);

            if (groupId) {
                destinationUrl.searchParams.set('id_grupo', groupId);
            }

            destinationUrl.searchParams.set('id_usuario', selectedUserId);

            window.location.href = destinationUrl.href;
        });
    });
});