document.addEventListener('DOMContentLoaded', () => {
    const opcionesPerfil = document.querySelectorAll('.opcion-perfil');
    const perfilSeleccionado = document.getElementById('perfil-seleccionado');

    if (!opcionesPerfil.length) {
        return;
    }

    opcionesPerfil.forEach(opcion => {
        opcion.addEventListener('click', () => {
            opcionesPerfil.forEach(elemento => {
                elemento.setAttribute('aria-pressed', 'false');
            });

            opcion.setAttribute('aria-pressed', 'true');

            const idUsuario = opcion.dataset.idUsuario || opcion.dataset.perfil || opcion.dataset.id || '';
            const formatoSeleccionado = (opcion.dataset.formatoVisual || 'picto').toLowerCase().trim();

            if (!idUsuario) {
                return;
            }

            if (perfilSeleccionado) {
                perfilSeleccionado.value = idUsuario;
            }

            const parametros = new URLSearchParams(window.location.search);
            const idGrupo = parametros.get('id_grupo');

            const paginaDestino = (formatoSeleccionado === 'texto')
                ? 'login_estudiante.php'
                : 'login_pin.php';

            const destino = new URL(paginaDestino, window.location.href);

            if (idGrupo) {
                destino.searchParams.set('id_grupo', idGrupo);
            }

            destino.searchParams.set('id_usuario', idUsuario);

            window.location.href = destino.href;
        });
    });
});