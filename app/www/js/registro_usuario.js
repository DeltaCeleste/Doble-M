document.addEventListener('DOMContentLoaded', () => {
    const categorySelect    = document.getElementById('select-user-category');
    const passwordTypeBlock = document.getElementById('bloque-tipo-contrasena');
    const passwordTypeSel   = document.getElementById('select-password-type');
    const textPassBlock     = document.getElementById('bloque-password-texto');
    const pictoPassBlock    = document.getElementById('bloque-password-pictograma');

    const photoInput       = document.getElementById('input-user-photo');
    const photoPreview     = document.getElementById('preview-user-photo');
    const photoPlaceholder = document.getElementById('placeholder-user-photo');

    // 1. Previsualización circular de foto de perfil
    if (photoInput && photoPreview && photoPlaceholder) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) {
                photoPreview.hidden = true;
                photoPlaceholder.hidden = false;
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                photoPreview.src = e.target.result;
                photoPreview.hidden = false;
                photoPlaceholder.hidden = true;
            };
            reader.readAsDataURL(file);
        });
    }

    // 2. Alternar campos según Categoría y Tipo de Contraseña
    function updateCredentialVisibility() {
        const selectedCategory = (categorySelect.value || '').trim().toLowerCase();
        const isStudent = selectedCategory === 'estudiante' || selectedCategory === 'alumno';

        passwordTypeBlock.hidden = !isStudent;

        if (!isStudent) {
            passwordTypeSel.value = 'texto';
            textPassBlock.hidden  = false;
            pictoPassBlock.hidden = true;
            return;
        }

        const isPictogram = passwordTypeSel.value === 'pictograma';
        textPassBlock.hidden  = isPictogram;
        pictoPassBlock.hidden = !isPictogram;
    }

    if (categorySelect && passwordTypeSel && passwordTypeBlock) {
        categorySelect.addEventListener('change', updateCredentialVisibility);
        passwordTypeSel.addEventListener('change', updateCredentialVisibility);
        updateCredentialVisibility();
    }

    // 3. Selección de pictogramas en las dos cuadrículas (Contraseña y Repite la contraseña)
    document.querySelectorAll('.rejilla-pictogramas-login').forEach((grid) => {
        const targetName  = grid.dataset.target;
        const hiddenInput = document.querySelector(`input[name="${targetName}"]`);
        const buttons     = grid.querySelectorAll('.btn-picto-clave');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const pressed = btn.getAttribute('aria-pressed') === 'true';
                btn.setAttribute('aria-pressed', pressed ? 'false' : 'true');

                const selectedIds = Array.from(buttons)
                    .filter((b) => b.getAttribute('aria-pressed') === 'true')
                    .map((b) => b.dataset.pictoId);

                if (hiddenInput) {
                    hiddenInput.value = selectedIds.join('-');
                }
            });
        });
    });
});