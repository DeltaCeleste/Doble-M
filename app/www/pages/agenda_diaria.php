<?php
// Gestión de sesión y consulta de agenda diaria (Estudiante, Familia y Profesor - Tareas F2.1, F2.3, F5.1, F5.3, F5.4)
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

if ($currentUser['id'] != 0 && ($currentUser['rol'] == 'estudiante' || $currentUser['rol'] == 'familia' || $currentUser['rol'] == 'profesor')) {
    require_once dirname(__DIR__) . '/utils/functions.php';

    // Fecha seleccionada para consultar actividades (por defecto hoy)
    $selectedDate = $_GET['date'] ?? ($_GET['fecha'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
        $selectedDate = date('Y-m-d');
    }

    // Listado de hijos o estudiantes asociados al responsable activo (Tareas F2.1 y F2.3)
    $associatedStudents = [];
    if ($currentUser['rol'] === 'familia' || $currentUser['rol'] === 'profesor') {
        $responsibleStudents = getStudentsByResponsible((int) $currentUser['id']);
        if (is_array($responsibleStudents)) {
            foreach ($responsibleStudents as $studentRow) {
                $associatedStudents[] = [
                    'id'   => (int) $studentRow['id_usuario'],
                    'name' => (string) $studentRow['nombre_usuario'],
                ];
            }
        }
    }

    // Determinar el ID del estudiante cuya agenda se va a consultar
    if ($currentUser['rol'] === 'familia' || $currentUser['rol'] === 'profesor') {
        $requestedStudentId = $_GET['studentId'] ?? ($_GET['id_estudiante'] ?? ($currentUser['id_estudiante'] ?? 0));
        $studentId = (int) $requestedStudentId;
        $allowedStudentIds = array_column($associatedStudents, 'id');

        // Validar que el estudiante pertenezca al responsable; si no, elegir el primero disponible
        if (!empty($allowedStudentIds) && !in_array($studentId, $allowedStudentIds, true)) {
            $studentId = (int) $allowedStudentIds[0];
        } elseif (empty($allowedStudentIds)) {
            $studentId = 0;
        }
    } else {
        $studentId = (int) $currentUser['id'];
    }

    $studentPhoto = '';
    $studentName = '';
    $visualFormat = 'texto';
    $activitiesList = [];

    // Obtener perfil y actividades programadas del estudiante seleccionado
    if ($studentId > 0) {
        $studentProfile = getStudentProfileById($studentId);

        $studentName = (string) ($studentProfile['nombre_usuario'] ?? '');
        if (!empty($studentProfile['foto'])) {
            $studentPhoto = $studentProfile['foto'];
        }

        if (!empty($studentProfile['preferencias']['formato_visual'])) {
            $visualFormat = (string) $studentProfile['preferencias']['formato_visual'];
        }

        // Consultar actividades programadas para el estudiante en la fecha indicada
        $activityRows = getStudentActivitiesDetailsByDate($studentId, $selectedDate);
        if (is_array($activityRows)) {
            foreach ($activityRows as $index => $rowItem) {
                $isCompleted = !empty($rowItem['completada']) && (int) $rowItem['completada'] === 1;
                $activitiesList[] = [
                    'id' => (int) $rowItem['id'],
                    'time' => substr((string) $rowItem['hora_inicio'], 0, 5),
                    'name' => (string) $rowItem['nombre_actividad'],
                    'image' => $rowItem['img'],
                    'isActive' => ($index === 0),
                    'isCompleted' => $isCompleted,
                    'url' => 'detalles_tarea.php?id_padre=' . (int) $rowItem['id']
                        . '&paso=1&fecha=' . urlencode((string) $rowItem['fecha'])
                        . ($currentUser['rol'] !== 'estudiante' ? '&id_estudiante=' . $studentId : ''),
                ];
            }
        }
    }

    // Calcular fechas anterior y siguiente para la navegación entre días (Tarea F5.3)
    $currentTimestamp = strtotime($selectedDate);
    $previousDate = date('Y-m-d', strtotime('-1 day', $currentTimestamp));
    $nextDate = date('Y-m-d', strtotime('+1 day', $currentTimestamp));
    $studentQueryParam = ($currentUser['rol'] !== 'estudiante' && $studentId > 0) ? '&studentId=' . $studentId : '';

    $previousDateUrl = 'agenda_diaria.php?date=' . urlencode($previousDate) . $studentQueryParam;
    $nextDateUrl = 'agenda_diaria.php?date=' . urlencode($nextDate) . $studentQueryParam;
    $nextActionUrl = !empty($activitiesList[0]['url']) ? $activitiesList[0]['url'] : $nextDateUrl;
    $nextActionAria = !empty($activitiesList[0]['url']) ? 'Ir a la primera actividad del día' : 'Ir al día siguiente';

    $dayNames = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $formattedDateText = $currentTimestamp
        ? $dayNames[(int) date('w', $currentTimestamp)] . ', ' . date('j', $currentTimestamp) . ' de ' . $monthNames[(int) date('n', $currentTimestamp) - 1]
        : $selectedDate;

    // Obtener preferencia de vista semanal de forma segura
    $studentPreferences = $studentId > 0 ? getStudentPreferences($studentId) : null;
    $weeklyEnabled = (int) ($studentPreferences['permite_vista_semanal'] ?? 0);

    // Preparar datos para la plantilla Twig
    $dailyAgendaData = [
        'logoUrl' => '',
        'studentPhoto' => $studentPhoto,
        'studentName' => $studentName,
        'dateDisplay' => '📅 ' . $formattedDateText,
        'accessibleDate' => $formattedDateText,
        'visualFormat' => $visualFormat,
        'bottomIconUrl' => '',
        'activitiesList' => $activitiesList,
        'associatedStudents' => $associatedStudents,
        'userRole' => $currentUser['rol'],
        'selectedDate' => $selectedDate,
        'previousDateUrl' => $previousDateUrl,
        'nextDateUrl' => $nextDateUrl,
        'nextUrl' => $nextActionUrl,
        'nextAriaLabel' => $nextActionAria,
        'studentId' => $studentId,
        'weeklyEnabled' => $weeklyEnabled,
        'homeUrl' => 'elige_clase.php',
        'agendaUrl' => 'agenda_diaria.php' . ($studentId > 0 ? '?id_estudiante=' . $studentId : '')
    ];

    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
    $twigEnvironment = new \Twig\Environment($twigLoader);
    $twigEnvironment->addGlobal('paletaSession', $currentUser['paleta_color'] ?? 'azul');

    echo $twigEnvironment->render('agenda_diaria.twig', $dailyAgendaData);
} else {
    header('Location: ../pages/elige_clase.php');
    exit();
}