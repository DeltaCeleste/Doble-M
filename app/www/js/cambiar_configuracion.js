// HU-F4 / HU-P10 - Gestión dinámica del selector de estudiante en configuración

// Identificadores de los elementos del DOM en la pantalla de configuración
const CONFIGURATION_FORM_ID = 'configuration-form';
const STUDENT_SELECT_ID = 'student-id';
const SUBMIT_BUTTON_ID = 'save-configuration-button';
const STUDENT_QUERY_PARAM = 'studentId';

// Recarga la vista con el identificador del estudiante seleccionado
function handleStudentChange(studentSelect) {
    let selectedStudentId = studentSelect.value.trim();

    if (selectedStudentId === '') {
        return;
    }

    // Deshabilitar el selector temporalmente mientras se recarga la página
    studentSelect.disabled = true;

    let targetUrl = new URL(window.location.href);
    targetUrl.searchParams.set(STUDENT_QUERY_PARAM, selectedStudentId);
    window.location.href = targetUrl.toString();
}

// Evita múltiples envíos consecutivos al pulsar el botón de guardar
function handleFormSubmit(submitButton) {
    if (submitButton !== null) {
        submitButton.disabled = true;
    }
}

// Inicializa los eventos del formulario cuando el documento está cargado
function initConfigurationForm() {
    let configurationForm = document.getElementById(CONFIGURATION_FORM_ID);
    let studentSelect = document.getElementById(STUDENT_SELECT_ID);
    let submitButton = document.getElementById(SUBMIT_BUTTON_ID);

    if (configurationForm === null || studentSelect === null) {
        return;
    }

    studentSelect.addEventListener('change', function () {
        handleStudentChange(studentSelect);
    });

    configurationForm.addEventListener('submit', function () {
        handleFormSubmit(submitButton);
    });
}

document.addEventListener('DOMContentLoaded', initConfigurationForm);