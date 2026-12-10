document.addEventListener('DOMContentLoaded', () => {
    // Formulario de consulta
    const searchForm = document.getElementById('activity-search-form');
    if (!searchForm) {
        return;
    }

    // Campos del formulario
    const activitySelect = document.getElementById('activity-id');
    const activityDate = document.getElementById('activity-date');
    const startTime = document.getElementById('start-time');
    const endTime = document.getElementById('end-time');

    // Contenedor y listas de resultados
    const resultsSection = document.getElementById('results-section');
    const assignedStudentsList = document.getElementById('assigned-students-list');
    const unassignedStudentsList = document.getElementById('unassigned-students-list');

    // Aviso informativo cuando no hay estudiantes asignados
    const noAssignedGeneralMessage = document.getElementById('no-assigned-general-message');

    // Pintar una lista de estudiantes en el elemento HTML indicado
    function displayStudents(listElement, students, emptyMessage) {
        listElement.innerHTML = '';

        if (!Array.isArray(students) || students.length === 0) {
            const emptyItem = document.createElement('li');
            emptyItem.textContent = emptyMessage;
            listElement.appendChild(emptyItem);
            return;
        }

        students.forEach((student) => {
            const studentItem = document.createElement('li');
            studentItem.textContent = student.nombre_usuario ?? '';
            listElement.appendChild(studentItem);
        });
    }

    // Mostrar los resultados de asignados y no asignados en pantalla
    function displayResults(assignedStudents, unassignedStudents) {
        const safeAssigned = Array.isArray(assignedStudents) ? assignedStudents : [];
        const safeUnassigned = Array.isArray(unassignedStudents) ? unassignedStudents : [];
        const hasNoAssignedStudents = safeAssigned.length === 0;

        resultsSection.hidden = false;
        noAssignedGeneralMessage.hidden = !hasNoAssignedStudents;

        displayStudents(
            assignedStudentsList,
            safeAssigned,
            'No hay estudiantes asignados.'
        );

        displayStudents(
            unassignedStudentsList,
            safeUnassigned,
            'No hay estudiantes que tengan esta actividad sin asignar.'
        );
    }

    // Gestionar el envío del formulario y consultar el API
    searchForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const activityId = activitySelect.value;
        const date = activityDate.value;
        const start = startTime.value;
        const end = endTime.value;

        // Validar que si hay horas, también se haya seleccionado una fecha
        if ((start || end) && !date) {
            alert('Debes seleccionar una fecha si indicas un intervalo horario.');
            activityDate.focus();
            return;
        }

        // Validar que la hora de fin sea posterior a la hora de inicio (si ambas están presentes)
        if (start && end && end <= start) {
            alert('La hora de fin debe ser posterior a la hora de inicio.');
            endTime.focus();
            return;
        }

        const params = new URLSearchParams({
            id_actividad: activityId,
            fecha: date,
            hora_inicio: start,
            hora_fin: end
        });

        try {
            const response = await fetch(`../api/consultar_estudiantes_actividad.php?${params.toString()}`);
            const data = await response.json();

            if (!response.ok || !data.success) {
                alert(data.message || 'Error al consultar los estudiantes.');
                return;
            }

            displayResults(data.assignedStudents, data.unassignedStudents);
        } catch (error) {
            alert('No se pudo conectar con el servidor para consultar los estudiantes.');
        }
    });
});