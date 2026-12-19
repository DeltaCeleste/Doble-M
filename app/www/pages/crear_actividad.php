<?php
// Minerva
// creación de actividades (profesor, familia y estudiante con permisos)
// HU-E5, HU-F7
date_default_timezone_set('Europe/Madrid');

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

// Cargar sesión actual y extraer identificador y rol del usuario
$currentUser = cargarSesion();
$userId      = (int) ($currentUser['id'] ?? 0);
$userRole    = (string) ($currentUser['rol'] ?? '');

// Verificar si el usuario tiene permiso para crear actividades (profesor o familia por defecto)
$canCreate = in_array($userRole, ['profesor', 'familia'], true);

// Comprobar si un estudiante cumple los requisitos de accesibilidad para crear actividades propias
if (!$canCreate && $userRole === 'estudiante' && $userId > 0) {
    $studentPrefs    = getStudentPreferences($userId);
    $visualFormat    = strtolower(trim((string) ($studentPrefs['formato_visual'] ?? '')));
    $allowWeeklyView = (int) ($studentPrefs['permite_vista_semanal'] ?? 0);
    $canCreate       = ($visualFormat === 'texto' && $allowWeeklyView === 1);
}

// Redirigir si no hay sesión válida o el usuario carece de permisos
if ($userId === 0 || !$canCreate) {
    header('Location: elige_clase.php');
    exit();
}

// Definir la URL de retorno según el rol del usuario
$parentMenuUrl = match ($userRole) {
    'familia'    => 'menu_familia.php',
    'estudiante' => 'agenda_diaria.php',
    default      => 'agenda_profesor.php',
};

// Obtener la lista de estudiantes a cargo solo para profesores y familias
$students = [];
if (in_array($userRole, ['profesor', 'familia'], true)) {
    $students = getStudentsByResponsible($userId);
    if (!is_array($students)) {
        $students = [];
    }
}

$feedbackMessage = '';
$hasError        = false;

// Procesar el envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action       = $_POST['accion'] ?? 'crear';
    $activityName = trim((string) ($_POST['nombre_actividad'] ?? ''));
    $activityDate = trim((string) ($_POST['fecha_actividad'] ?? ''));
    $rawStart     = trim((string) ($_POST['hora_inicio'] ?? ''));
    $rawEnd       = trim((string) ($_POST['hora_fin'] ?? ''));
    $selectedUser = (int) ($_POST['id_usuario'] ?? 0);
    $today        = date('Y-m-d');

    // Si el creador es un estudiante, él mismo será el destinatario de la actividad
    $targetUserId = ($userRole === 'estudiante') ? $userId : $selectedUser;

    // Validaciones previas en el servidor (coherentes con validacion_actividad.js)
    if ($activityName === '') {
        $hasError        = true;
        $feedbackMessage = 'Faltan datos obligatorios: escribe el nombre de la actividad.';
    } elseif ($activityDate !== '' && $activityDate < $today) {
        $hasError        = true;
        $feedbackMessage = 'La fecha no puede ser anterior a hoy.';
    } elseif ($activityDate !== '' && $userRole !== 'estudiante' && $targetUserId <= 0) {
        $hasError        = true;
        $feedbackMessage = 'Si indicas una fecha, selecciona también el estudiante al que asignarla.';
    } elseif ($activityDate !== '' && ($rawStart === '' || $rawEnd === '')) {
        $hasError        = true;
        $feedbackMessage = 'Si indicas una fecha, debes completar hora de inicio y hora de fin.';
    } elseif ($rawStart !== '' && $rawEnd !== '' && $rawEnd <= $rawStart) {
        $hasError        = true;
        $feedbackMessage = 'La hora de fin debe ser posterior a la hora de inicio.';
    } else {
        // Llamar a la API para crear la actividad en el catálogo
        ob_start();
        require dirname(__DIR__) . '/api/crear_actividad_profesor.php';
        $apiResponse = json_decode(ob_get_clean(), true);
        header('Content-Type: text/html; charset=UTF-8');

        if (!empty($apiResponse['success']) && !empty($apiResponse['id_actividad'])) {
            $newActivityId = (int) $apiResponse['id_actividad'];

            // Registrar quién creó la actividad en la base de datos
            insertActivityCreator($userId, $newActivityId);

            $autoAssigned      = false;
            $assignmentWarning = '';

            // Asignación opcional: solo se ejecuta si se rellena la fecha de actividad
            if ($activityDate !== '' && $targetUserId > 0) {
                // Parámetros en español/snake_case requeridos por el contrato actual de la API
                $_REQUEST['id_usuario']   = $targetUserId;
                $_REQUEST['id_actividad'] = $newActivityId;
                $_REQUEST['fecha']        = $activityDate;
                $_REQUEST['hora_inicio']  = (strlen($rawStart) === 5) ? $rawStart . ':00' : $rawStart;
                $_REQUEST['hora_fin']     = (strlen($rawEnd) === 5)   ? $rawEnd . ':00'   : $rawEnd;
                $_REQUEST['principal']    = 1;

                ob_start();
                require dirname(__DIR__) . '/api/asignar_actividad_profesor.php';
                $assignResponse = json_decode(ob_get_clean(), true);
                header('Content-Type: text/html; charset=UTF-8');

                if (!empty($assignResponse['success'])) {
                    $autoAssigned = true;
                } else {
                    $assignmentWarning = (string) ($assignResponse['message'] ?? 'No se pudo programar en la agenda.');
                }
            }

            // Guardar datos de la última actividad creada en sesión para flujos posteriores
            $_SESSION['ultima_actividad_creada'] = [
                'id_actividad'     => $newActivityId,
                'nombre_actividad' => $activityName,
                'fecha_actividad'  => $activityDate,
                'hora_inicio'      => $rawStart,
                'hora_fin'         => $rawEnd,
            ];

            // Si el usuario pulsó "Crear y añadir tareas", redirigir al formulario de subtareas
            if ($action === 'anadir_tareas') {
                header('Location: anadir_tarea.php?id_padre=' . $newActivityId);
                exit();
            }

            // Establecer mensaje de confirmación según el resultado de la asignación
            if ($autoAssigned) {
                $feedbackMessage = 'Actividad creada y programada correctamente en la agenda.';
            } elseif ($assignmentWarning !== '') {
                $feedbackMessage = 'Actividad creada, pero no se pudo asignar: ' . $assignmentWarning;
            } else {
                $feedbackMessage = (string) ($apiResponse['message'] ?? 'Actividad creada correctamente.');
            }
        } else {
            $hasError        = true;
            $feedbackMessage = (string) ($apiResponse['message'] ?? 'No se pudo crear la actividad.');
        }
    }
}

// Renderizar la vista Twig pasando los datos necesarios y conservando valores si hubo error
$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('crear_actividad.twig', [
    'currentUser'     => $currentUser,
    'parentMenuUrl'   => $parentMenuUrl,
    'student_list'    => $students,
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError,
    'activityName'    => $hasError ? ($_POST['nombre_actividad'] ?? '') : '',
    'description'     => $hasError ? ($_POST['descripcion'] ?? '') : '',
    'selectedStudent' => $hasError ? ($_POST['id_usuario'] ?? '') : '',
    'activityDate'    => $hasError ? ($_POST['fecha_actividad'] ?? '') : '',
    'startTime'       => $hasError ? ($_POST['hora_inicio'] ?? '') : '',
    'endTime'         => $hasError ? ($_POST['hora_fin'] ?? '') : '',
]);