let isFinishingTask = false;

document.addEventListener('DOMContentLoaded', () => {
    const taskMain = document.getElementById('contenido-tarea');
    const startButton = document.getElementById('btn-inicio-tarea');
    const finishButton = document.getElementById('btn-fin-tarea');
    const liveStatus = document.getElementById('estado-tarea-vivo');
    const menuButton = document.getElementById('btn-menu');

    // Control del menú desplegable superior (coherente con agenda_diaria.js)
    if (menuButton) {
        menuButton.addEventListener('click', () => {
            const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!isExpanded));
        });
    }

    if (!taskMain) {
        return;
    }

    const taskNumber = taskMain.dataset.numeroTarea || '1';

    // 1. Botón Inicio: activa el estado visual y accesible de la tarea actual
    if (startButton) {
        startButton.addEventListener('click', () => {
            const isAlreadyStarted = startButton.getAttribute('aria-pressed') === 'true';
            if (!isAlreadyStarted) {
                startButton.setAttribute('aria-pressed', 'true');
                startButton.classList.add('es-activa');
                taskMain.classList.add('tarea-iniciada');

                if (liveStatus) {
                    liveStatus.textContent = `Tarea ${taskNumber} iniciada.`;
                }
            }
        });
    }

    // 2. Respaldo por si el botón Fin se pulsa sin atributo onclick inline
    if (finishButton && !finishButton.getAttribute('onclick')) {
        finishButton.addEventListener('click', () => {
            completeTaskAndNavigate();
        });
    }
});

// Actualiza la interfaz, anuncia el estado y navega al siguiente paso o a la agenda
function completeTaskAndNavigate() {
    const taskMain = document.getElementById('contenido-tarea');
    const finishButton = document.getElementById('btn-fin-tarea');
    const liveStatus = document.getElementById('estado-tarea-vivo');

    const nextUrl = taskMain?.dataset.urlSiguiente || 'agenda_diaria.php';
    const hasNext = taskMain?.dataset.haySiguiente === '1';
    const taskNumber = taskMain?.dataset.numeroTarea || '1';

    if (finishButton) {
        finishButton.disabled = true;
        finishButton.classList.add('es-completada');
    }

    if (liveStatus) {
        liveStatus.textContent = hasNext
            ? `Tarea ${taskNumber} finalizada. Pasando a la siguiente tarea.`
            : `Tarea ${taskNumber} finalizada. Volviendo a la agenda.`;
    }

    window.location.href = nextUrl;
}

// Registra la finalización del paso en el backend y espera confirmación antes de redirigir
async function endActivity(userId, activityId, date, startTime, parentId) {
    if (isFinishingTask) {
        return;
    }
    isFinishingTask = true;

    const finishButton = document.getElementById('btn-fin-tarea');
    if (finishButton) {
        finishButton.disabled = true;
    }

    try {
        const queryParams = new URLSearchParams({
            user: String(userId),
            activity: String(activityId),
            date: String(date),
            start: String(startTime)
        });

        const response = await fetch(`../api/check_actividad.php?${queryParams.toString()}`);
        const jsonResponse = await response.json();

        if (!response.ok || (jsonResponse && jsonResponse.success === false)) {
            console.warn('Aviso al registrar la tarea en backend:', jsonResponse);
        }

        try {
            const queryParams2 = new URLSearchParams({
                parent: String(parentId),
                step: String(activityId),
            });
            const response2 = await fetch(`../api/consultar_ultimo_paso.php?${queryParams2.toString()}`);
            const jsonResponse2 = await response2.json();

            if (!response.ok || (jsonResponse2 && jsonResponse2.success === false)) {
                console.warn('Aviso al registrar la tarea en backend:', jsonResponse2);
            }
            else{
                if(jsonResponse2.success){
                    if(jsonResponse2.code === 0){
                        isFinishingTask = false;
                        endActivity(userId, parentId, date, startTime, parentId)
                    }
                }
            }

        } catch (error) {
            console.error('Error de conexión al consultar ultimo paso:', error);
        }
    } catch (error) {
        console.error('Error de conexión al marcar la tarea como completada:', error);
    } finally {
        completeTaskAndNavigate();
    }
}