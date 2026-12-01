document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-login-adultos');
    const usernameInput = document.getElementById('input-usuario-adulto');
    const passwordInput = document.getElementById('input-password-adulto');
    const errorMessage = document.getElementById('error-js-login-adultos');
    const submitButton = document.getElementById('btn-entrar-adultos');

    // Verificar que los elementos obligatorios del formulario existen en el DOM
    if (!form || !usernameInput || !passwordInput) {
        return;
    }

    // Gestionar el envío asíncrono del formulario de inicio de sesión para adultos y familias
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const username = usernameInput.value.trim();
        const password = passwordInput.value;

        // Validar campos obligatorios antes de realizar la petición al servidor
        if (!username || !password) {
            if (errorMessage) {
                errorMessage.textContent = 'Escribe tu usuario y tu contraseña.';
            }
            if (!username) {
                usernameInput.focus();
            } else {
                passwordInput.focus();
            }
            return;
        }

        if (errorMessage) {
            errorMessage.textContent = '';
        }
        if (submitButton) {
            submitButton.disabled = true;
        }

        const endpoint = form.getAttribute('action') || '../api/login.php';

        try {
            // Enviar credenciales en formato JSON al endpoint de autenticación
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    nombre_usuario: username,
                    contrasena: password
                })
            });

            const result = await response.json();

            const isLoginValid = result === true
                || (result && (result.success === true || result.ok === true || result.id_usuario));

            if (isLoginValid) {
                const userId = result?.usuario?.id_usuario || result?.id_usuario || '';
                

                // Obtener el rol desde el objeto usuario o desde la raíz de la respuesta JSON
                const rawRole = result?.usuario?.tipo
                    || result?.usuario?.categoria_usuario
                    || result?.tipo
                    || result?.categoria_usuario
                    || result?.rol
                    || '';
                const userRole = rawRole.toLowerCase().trim();

                // Redirigir según el perfil del usuario autenticado
                let targetPage = 'agenda_diaria.php';
                if (userRole === 'administrador' || userRole === 'admin') {
                    targetPage = 'menu_administrador.php';
                } else if (userRole === 'profesor') {
                    targetPage = 'agenda_profesor.php';
                } else if (userRole === 'familia') {
                    targetPage = 'menu_familia.php';
                }

                const targetUrl = new URL(targetPage, window.location.href);
                if (userId) {
                    targetUrl.searchParams.set('id_usuario', userId);
                }

                window.location.href = targetUrl.href;
                return;
            }

            // Mostrar mensaje de error y limpiar el campo de contraseña si las credenciales fallan
            if (errorMessage) {
                errorMessage.textContent = (result && result.message)
                    ? result.message
                    : 'Usuario o contraseña incorrectos. Inténtalo de nuevo.';
            }
            passwordInput.value = '';
            passwordInput.focus();

            if (submitButton) {
                submitButton.disabled = false;
            }
        } catch (error) {
            // Gestionar fallos de red o respuestas no válidas del servidor
            if (errorMessage) {
                errorMessage.textContent = 'Error de conexión al iniciar sesión. Inténtalo de nuevo.';
            }
            if (submitButton) {
                submitButton.disabled = false;
            }
        }
    });
});