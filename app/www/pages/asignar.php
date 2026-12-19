<?php
session_start();
date_default_timezone_set('Europe/Madrid');

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../utils/functions.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

$currentUser = cargarSesion();

// 1. Obtener el ID del profesor desde sesión o URL
$teacherId = $currentUser['id'] ?? $_GET['id_usuario'] ?? $_GET['id'] ?? null;

// 2. Si no viene, rescatarlo de la URL anterior (ej. agenda_profesor.php?id_usuario=3)
if (empty($teacherId) && !empty($_SERVER['HTTP_REFERER'])) {
    parse_str(parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY) ?? '', $refererParams);
    $teacherId = $refererParams['id_usuario'] ?? null;
}

if (empty($teacherId)) {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $teacherId;

$homeUrl   = ($currentUser['rol'] === 'familia') ? 'menu_familia.php' : 'agenda_profesor.php';
$actionUrl = 'asignar.php?id_usuario=' . $teacherId;

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twig = new \Twig\Environment($loader);

$successMessage = null;
$errorMessage = null;
$previous = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawDate  = trim($_POST['fecha'] ?? '');
    $rawStart = trim($_POST['hora_inicio'] ?? '');
    $rawEnd   = trim($_POST['hora_fin'] ?? '');
    $today    = date('Y-m-d');

    $previous = [
        'id_usuario'   => $_POST['id_usuario'] ?? '',
        'id_actividad' => $_POST['id_actividad'] ?? '',
        'fecha'        => $rawDate,
        'hora_inicio'  => $rawStart,
        'hora_fin'     => $rawEnd,
    ];

    if ($rawDate !== '' && $rawDate < $today) {
        $errorMessage = 'La fecha no puede ser anterior a hoy.';
    } elseif ($rawStart !== '' && $rawEnd !== '' && $rawEnd <= $rawStart) {
        $errorMessage = 'La hora de fin debe ser posterior a la hora de inicio.';
    } else {
        // Forzar explícitamente los datos del POST para evitar colisión con $_GET['id_usuario'] del profesor
        $_REQUEST['id_usuario']   = $_POST['id_usuario'] ?? '';
        $_REQUEST['id_actividad'] = $_POST['id_actividad'] ?? '';
        $_REQUEST['fecha']        = $rawDate;
        $_REQUEST['principal']    = 1;
        $_REQUEST['hora_inicio']  = (strlen($rawStart) === 5) ? $rawStart . ':00' : $rawStart;
        $_REQUEST['hora_fin']     = (strlen($rawEnd) === 5)   ? $rawEnd . ':00'   : $rawEnd;

        ob_start();
        require __DIR__ . '/../api/asignar_actividad_profesor.php';
        $response = json_decode(ob_get_clean(), true);

        // Restaurar la cabecera HTML tras incluir la API que envía application/json
        header('Content-Type: text/html; charset=UTF-8');

        if (!empty($response['success'])) {
            $successMessage = $response['message'] ?? 'Actividad asignada correctamente.';
            $previous = []; // Limpia el formulario tras asignar con éxito
        } else {
            $errorMessage = $response['message'] ?? 'Error al asignar la actividad.';
        }
    }
}

$students = getStudentsByResponsible($teacherId);
if (!is_array($students)) {
    $students = [];
}

$activities = getActivitiesByCreator($teacherId,true);
if (!is_array($activities)) {
    $activities = [];
}

echo $twig->render('asignar.twig', [
    'action_url'      => $actionUrl,
    'url_inicio'      => $homeUrl,
    'student_list'    => $students,
    'activity_list'   => $activities,
    'previous'        => $previous,
    'success_message' => $successMessage,
    'error_message'   => $errorMessage,
]);