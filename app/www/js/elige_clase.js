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
            window.location.href = `elige_perfil.php?id_grupo=${encodeURIComponent(idGrupo)}`;
        });
    });

    // Lógica del carrusel con flechas
    const lista = document.getElementById('contenedor-clases');
    const btnIzq = document.getElementById('btn-clases-izq');
    const btnDer = document.getElementById('btn-clases-der');

    if (lista && btnIzq && btnDer) {
        function actualizarFlechas() {
            btnIzq.disabled = lista.scrollLeft <= 2;
            btnDer.disabled = lista.scrollLeft + lista.clientWidth >= lista.scrollWidth - 2;
        }

        const paso = () => lista.clientWidth * 0.85;

        btnIzq.addEventListener('click', () => {
            lista.scrollBy({ left: -paso(), behavior: 'smooth' });
        });

        btnDer.addEventListener('click', () => {
            lista.scrollBy({ left: paso(), behavior: 'smooth' });
        });

        lista.addEventListener('scroll', actualizarFlechas);
        window.addEventListener('resize', actualizarFlechas);
        actualizarFlechas();
    }
});