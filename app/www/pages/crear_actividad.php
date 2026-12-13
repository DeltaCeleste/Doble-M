<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

if (
    $currentUser['id'] == 0 ||
    !in_array($currentUser['rol'], ['profesor', 'familia', 'estudiante'], true)
    ) {
    header('Location: elige_clase.php');
    exit();
    } 

$parentMenuUrl = match ($currentUser['rol']) {
    'familia' => 'menu_familia.php',
    'estudiante' => 'agenda_diaria.php',
    default => 'agenda_profesor.php',
};
$feedbackMessage = '';
$hasError        = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion       = $_POST['accion'] ?? 'crear';
    $nombreLimpio = trim((string) ($_POST['nombre_actividad'] ?? ''));

    if ($nombreLimpio === '') {
        $hasError        = true;
        $feedbackMessage = 'Faltan datos obligatorios: escribe el nombre de la actividad.';
    } else {
        ob_start();
        require dirname(__DIR__) . '/api/crear_actividad_profesor.php';
        $apiResponse = json_decode(ob_get_clean(), true);
        header('Content-Type: text/html; charset=UTF-8');

        if (!empty($apiResponse['success']) && !empty($apiResponse['id_actividad'])) {
            $nuevoId = (int) $apiResponse['id_actividad'];
            insertActivityCreator((int) $currentUser['id'], $nuevoId);

            $_SESSION['ultima_actividad_creada'] = [
                'id_actividad'     => $nuevoId,
                'nombre_actividad' => $nombreLimpio,
                'hora_inicio'      => trim((string) ($_POST['hora_inicio'] ?? '')),
                'hora_fin'         => trim((string) ($_POST['hora_fin'] ?? '')),
            ];

            if ($accion === 'anadir_tareas') {
                header('Location: anadir_tarea.php?id_padre=' . $nuevoId);
                exit();
            }

            $feedbackMessage = (string) ($apiResponse['message'] ?? 'Actividad creada correctamente.');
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
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError,
    'activityName'    => $hasError ? ($_POST['nombre_actividad'] ?? '') : '',
    'description'     => $hasError ? ($_POST['descripcion'] ?? '') : '',
    'startTime'       => $hasError ? ($_POST['hora_inicio'] ?? '') : '',
    'endTime'         => $hasError ? ($_POST['hora_fin'] ?? '') : '',
]);

?>