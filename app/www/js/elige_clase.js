document.addEventListener('DOMContentLoaded', () => {
    const classOptions = document.querySelectorAll('.opcion-clase');
    const selectedGroupInput = document.getElementById('grupo-seleccionado');
    const nextButton = document.getElementById('btn-siguiente-clase');

    if (!classOptions.length || !nextButton) {
        return;
    }

    let selectedGroupId = '';

    classOptions.forEach(option => {
        option.addEventListener('click', () => {
            // Desmarcar todas las opciones y quitar clase visual activa
            classOptions.forEach(item => {
                item.setAttribute('aria-pressed', 'false');
                item.classList.remove('is-selected');
            });

            // Marcar la clase seleccionada y habilitar el botón Continuar
            option.setAttribute('aria-pressed', 'true');
            option.classList.add('is-selected');

            selectedGroupId = option.dataset.idGrupo || '';

            if (selectedGroupInput) {
                selectedGroupInput.value = selectedGroupId;
            }

            nextButton.disabled = !selectedGroupId;
        });
    });

    nextButton.addEventListener('click', () => {
        if (!selectedGroupId) {
            return;
        }

        // Redirigir a la selección de perfil enviando el ID del grupo elegido
        window.location.href = `elige_perfil.php?id_grupo=${encodeURIComponent(selectedGroupId)}`;
    });
});