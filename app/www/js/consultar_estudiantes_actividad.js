
document.addEventListener('DOMContentLoaded', () => {

    // Formulario de consulta
    const searchForm = document.getElementById('activity-search-form');

    // Campos del formulario
    const activitySelect = document.getElementById('activity-id');
    const activityDate = document.getElementById('activity-date');
    const startTime = document.getElementById('start-time');
    const endTime = document.getElementById('end-time');

    // Contenedor de resultados
    const resultsSection = document.getElementById('results-section');

    // Listas de estudiantes
    const assignedStudentsList = document.getElementById('assigned-students-list');
    const unassignedStudentsList = document.getElementById('unassigned-students-list');

    // Mensajes informativos
    const noAssignedGeneralMessage = document.getElementById('no-assigned-general-message');

    // Mostrar estudiantes en una lista
    function displayStudents(listElement, students, emptyMessage) {
        listElement.innerHTML = '';

        if (!students || students.length === 0) {
            const item = document.createElement('li');
            item.textContent = emptyMessage;
            listElement.appendChild(item);
            return;
        }

        students.forEach((student) => {
            const item = document.createElement('li');
            item.textContent = student.nombre_usuario;
            listElement.appendChild(item);
        });
    }

    // Mostrar los resultados recibidos
    function displayResults(assignedStudents, unassignedStudents) {

        const noAssignedStudents = assignedStudents.length === 0;

        // Mostrar los resultados
        resultsSection.hidden = false;

        // Mostrar el aviso general si nadie tiene asignada la actividad
        noAssignedGeneralMessage.hidden = !noAssignedStudents;

        // Mostrar las listas correspondientes
        displayStudents(
            assignedStudentsList,
            assignedStudents,
            'No hay estudiantes asignados.'
        );

        displayStudents(
            unassignedStudentsList,
            unassignedStudents,
            'No hay estudiantes que tengan esta actividad sin asignar.'
        );
    }

    // Gestionar el envío del formulario
    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();

        // Recoger los valores seleccionados
        const activityId = activitySelect.value;
        const date = activityDate.value;
        const start = startTime.value;
        const end = endTime.value;

        // Comprobar que la hora de fin sea posterior a la de inicio
        if (end <= start) {
            alert('La hora de fin debe ser posterior a la hora de inicio.');
            endTime.focus();
            return;
        }

        // La consulta real se conectará cuando el endpoint
        // devuelva las listas de estudiantes asignados y no asignados.

    });

});
