document.addEventListener('DOMContentLoaded', () => {
    // Obtener todas las franjas de actividad y el botón del menú principal
    const activityStrips = document.querySelectorAll('.franja-actividad');
    const menuButton = document.getElementById('btn-menu');

    // Resaltar visualmente la actividad pulsada antes de navegar a su detalle
    activityStrips.forEach((activityStrip) => {
        activityStrip.addEventListener('click', (clickEvent) => {
            activityStrips.forEach((item) => item.classList.remove('es-activa'));
            activityStrip.classList.add('es-activa');

            const targetUrl = activityStrip.getAttribute('href');
            if (targetUrl && !targetUrl.startsWith('#')) {
                clickEvent.preventDefault();
                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 120);
            }
        });
    });

    // Alternar el estado accesible aria-expanded del botón de menú si existe
    if (menuButton) {
        menuButton.addEventListener('click', () => {
            const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!isExpanded));
        });
    }
});