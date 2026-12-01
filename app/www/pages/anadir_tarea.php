<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

if ($currentUser['id'] == 0 || !in_array($currentUser['rol'], ['profesor', 'familia'], true)) {
    header('Location: elige_clase.php');
    exit();
}

$parentMenuUrl  = ($currentUser['rol'] === 'familia') ? 'menu_familia.php' : 'agenda_profesor.php';
$parentId       = (int) ($_GET['id_padre'] ?? $_POST['id_padre'] ?? 0);
$actividadPadre = $parentId > 0 ? getActivityById($parentId) : null;

if (!$actividadPadre) {
    header('Location: crear_actividad.php');
    exit();
}

$actividadPadre['img_base64'] = !empty($actividadPadre['img'])
    ? base64_encode($actividadPadre['img'])
    : '';

$feedbackMessage = '';
$hasError        = false;
$filasTareas     = [
    ['nombre' => '', 'descripcion' => ''],
    ['nombre' => '', 'descripcion' => ''],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion        = $_POST['accion'] ?? 'crear';
    $nombres       = $_POST['tareas_nombre'] ?? [];
    $descripciones = $_POST['tareas_descripcion'] ?? [];

    // Reconstruir filas conservando nombre y descripción escritos
    $filasTareas = [];
    $totalFilas  = max(count($nombres), count($descripciones), 2);
    for ($i = 0; $i < $totalFilas; $i++) {
        $filasTareas[] = [
            'nombre'      => (string) ($nombres[$i] ?? ''),
            'descripcion' => (string) ($descripciones[$i] ?? ''),
        ];
    }

    if ($accion === 'mas_filas') {
        $filasTareas[] = ['nombre' => '', 'descripcion' => ''];
    } else {
        $numPaso = 1;
        $creadas = 0;

        foreach ($filasTareas as $idx => $fila) {
            $nombreTarea = trim($fila['nombre']);
            if ($nombreTarea === '') {
                continue;
            }

            $descTarea = trim($fila['descripcion']);
            $descFinal = ($descTarea !== '') ? $descTarea : null;

            $imgPaso = null;
            if (isset($_FILES['tareas_img']['error'][$idx]) && $_FILES['tareas_img']['error'][$idx] === UPLOAD_ERR_OK) {
                $imgPaso = file_get_contents($_FILES['tareas_img']['tmp_name'][$idx]);
            }

            // Cada tarea se guarda como una actividad completa en `agenda.actividad`
            $idPaso = createActivity($nombreTarea, $descFinal, $imgPaso);

            if ($idPaso) {
                insertActivityCreator((int) $currentUser['id'], (int) $idPaso);
                insertActivityStep($parentId, $numPaso, (int) $idPaso);
                $numPaso++;
                $creadas++;
            }
        }

        if ($creadas > 0) {
            $feedbackMessage = "Se han añadido {$creadas} tarea(s) en orden a la actividad.";
            $filasTareas     = [
                ['nombre' => '', 'descripcion' => ''],
                ['nombre' => '', 'descripcion' => ''],
            ];
        } else {
            $hasError        = true;
            $feedbackMessage = 'Escribe al menos el nombre de una tarea antes de pulsar Crear.';
        }
    }
}

$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('anadir_tarea.twig', [
    'currentUser'     => $currentUser,
    'parentMenuUrl'   => $parentMenuUrl,
    'actividadPadre'  => $actividadPadre,
    'filasTareas'     => $filasTareas,
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError,
]);