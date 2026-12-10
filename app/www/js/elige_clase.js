document.addEventListener('DOMContentLoaded', () => {
    const opcionesClase = document.querySelectorAll('.opcion-clase');
    const grupoSeleccionado = document.getElementById('grupo-seleccionado');

    if (!opcionesClase.length) {
        return;
    }

    opcionesClase.forEach(opcion => {
        opcion.addEventListener('click', () => {
            // Desmarcar todas las opciones
            opcionesClase.forEach(elemento => {
                elemento.setAttribute('aria-pressed', 'false');
            });

            // Marcar la clase seleccionada
            opcion.setAttribute('aria-pressed', 'true');

            const idGrupo = opcion.dataset.idGrupo;

            if (grupoSeleccionado) {
                grupoSeleccionado.value = idGrupo;
            }

            // Redirigir a la siguiente página enviando el ID del grupo
            // Cambia 'siguiente_pagina.php' por la ruta real de tu destino
            window.location.href = `elige_perfil.php?id_grupo=${encodeURIComponent(idGrupo)}`;
        });
    });
});