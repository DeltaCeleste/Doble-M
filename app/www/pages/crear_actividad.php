<?php
date_default_timezone_set('Europe/Madrid');

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

$userId  = (int) ($currentUser['id'] ?? 0);
$userRol = (string) ($currentUser['rol'] ?? '');

$puedeCrear = in_array($userRol, ['profesor', 'familia'], true);

if (!$puedeCrear && $userRol === 'estudiante' && $userId > 0) {
    $prefs = getStudentPreferences($userId);
    $formatoVisual       = strtolower(trim((string) ($prefs['formato_visual'] ?? '')));
    $permiteVistaSemanal = (int) ($prefs['permite_vista_semanal'] ?? 0);
    $puedeCrear = ($formatoVisual === 'texto' && $permiteVistaSemanal === 1);
}

if ($userId === 0 || !$puedeCrear) {
    header('Location: elige_clase.php');
    exit();
}

$parentMenuUrl = match ($userRol) {
    'familia'    => 'menu_familia.php',
    'estudiante' => 'agenda_diaria.php',
    default      => 'agenda_profesor.php',
};

$students = [];
if (in_array($userRol, ['profesor', 'familia'], true)) {
    $students = getStudentsByResponsible($userId);
    if (!is_array($students)) {
        $students = [];
    }
}

$feedbackMessage = '';
$hasError        = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion         = $_POST['accion'] ?? 'crear';
    $nombreLimpio   = trim((string) ($_POST['nombre_actividad'] ?? ''));
    $fechaActividad = trim((string) ($_POST['fecha_actividad'] ?? ''));
    $rawStart       = trim((string) ($_POST['hora_inicio'] ?? ''));
    $rawEnd         = trim((string) ($_POST['hora_fin'] ?? ''));
    $selectedUser   = (int) ($_POST['id_usuario'] ?? 0);
    $today          = date('Y-m-d');

    $destinatarioId = ($userRol === 'estudiante') ? $userId : $selectedUser;

    if ($nombreLimpio === '') {
        $hasError        = true;
        $feedbackMessage = 'Faltan datos obligatorios: escribe el nombre de la actividad.';
    } elseif ($fechaActividad !== '' && $fechaActividad < $today) {
        $hasError        = true;
        $feedbackMessage = 'La fecha no puede ser anterior a hoy.';
    } elseif ($fechaActividad !== '' && $userRol !== 'estudiante' && $destinatarioId <= 0) {
        $hasError        = true;
        $feedbackMessage = 'Si indicas una fecha, selecciona también el estudiante al que asignarla.';
    } elseif ($fechaActividad !== '' && ($rawStart === '' || $rawEnd === '')) {
        $hasError        = true;
        $feedbackMessage = 'Si indicas una fecha, debes completar hora de inicio y hora de fin.';
    } elseif ($rawStart !== '' && $rawEnd !== '' && $rawEnd <= $rawStart) {
        $hasError        = true;
        $feedbackMessage = 'La hora de fin debe ser posterior a la hora de inicio.';
    } else {
        ob_start();
        require dirname(__DIR__) . '/api/crear_actividad_profesor.php';
        $apiResponse = json_decode(ob_get_clean(), true);
        header('Content-Type: text/html; charset=UTF-8');

        if (!empty($apiResponse['success']) && !empty($apiResponse['id_actividad'])) {
            $nuevoId = (int) $apiResponse['id_actividad'];
            insertActivityCreator($userId, $nuevoId);

            $autoAsignada    = false;
            $avisoAsignacion = '';

            // Optativo: solo si se rellena fecha_actividad se auto-asigna vía asignar_actividad_profesor.php
            if ($fechaActividad !== '' && $destinatarioId > 0) {
                $_REQUEST['id_usuario']   = $destinatarioId;
                $_REQUEST['id_actividad'] = $nuevoId;
                $_REQUEST['fecha']        = $fechaActividad;
                $_REQUEST['hora_inicio']  = (strlen($rawStart) === 5) ? $rawStart . ':00' : $rawStart;
                $_REQUEST['hora_fin']     = (strlen($rawEnd) === 5)   ? $rawEnd . ':00'   : $rawEnd;
                $_REQUEST['principal']    = 1;

                ob_start();
                require dirname(__DIR__) . '/api/asignar_actividad_profesor.php';
                $assignResponse = json_decode(ob_get_clean(), true);
                header('Content-Type: text/html; charset=UTF-8');

                if (!empty($assignResponse['success'])) {
                    $autoAsignada = true;
                } else {
                    $avisoAsignacion = (string) ($assignResponse['message'] ?? 'No se pudo programar en la agenda.');
                }
            }

            $_SESSION['ultima_actividad_creada'] = [
                'id_actividad'     => $nuevoId,
                'nombre_actividad' => $nombreLimpio,
                'fecha_actividad'  => $fechaActividad,
                'hora_inicio'      => $rawStart,
                'hora_fin'         => $rawEnd,
            ];

            if ($accion === 'anadir_tareas') {
                header('Location: anadir_tarea.php?id_padre=' . $nuevoId);
                exit();
            }

            if ($autoAsignada) {
                $feedbackMessage = 'Actividad creada y programada correctamente en la agenda.';
            } elseif ($avisoAsignacion !== '') {
                $feedbackMessage = 'Actividad creada, pero no se pudo asignar: ' . $avisoAsignacion;
            } else {
                $feedbackMessage = (string) ($apiResponse['message'] ?? 'Actividad creada correctamente.');
            }
        } else {
            $hasError        = true;
            $feedbackMessage = (string) ($apiResponse['message'] ?? 'No se pudo crear la actividad.');
        }
    }
}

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

?>