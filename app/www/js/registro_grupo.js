document.addEventListener('DOMContentLoaded', () => {
    const iconInput       = document.getElementById('group-icon-input');
    const iconPreview     = document.getElementById('preview-group-icon');
    const iconPlaceholder = document.getElementById('placeholder-group-icon');

    if (iconInput && iconPreview && iconPlaceholder) {
        iconInput.addEventListener('change', () => {
            const file = iconInput.files?.[0];
            if (!file) {
                iconPreview.hidden = true;
                iconPlaceholder.hidden = false;
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                iconPreview.src = event.target.result;
                iconPreview.hidden = false;
                iconPlaceholder.hidden = true;
            };
            reader.readAsDataURL(file);
        });
    }
});