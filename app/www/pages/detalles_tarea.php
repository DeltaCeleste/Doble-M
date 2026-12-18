<?php

require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

// Inicializar motor de plantillas Twig
$loader = new FilesystemLoader(dirname(__DIR__) . '/templates');
$twig = new Environment($loader);

// Recuperar sesión activa del estudiante
$user = cargarSesion();
$userId = (int) ($user['id'] ?? 1);
if ($userId <= 0) {
    $userId = 1;
}

// Obtener parámetros de navegación (actividad padre, número de paso y fecha)
$parentActivityId = isset($_GET['id_padre'])
    ? (int) $_GET['id_padre']
    : (isset($_GET['id']) ? (int) $_GET['id'] : 0);

$stepNumber = isset($_GET['paso']) ? max(1, (int) $_GET['paso']) : 1;
$queryDate = (!empty($_GET['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha']))
    ? $_GET['fecha']
    : date('Y-m-d');

$agendaUrl = 'agenda_diaria.php?fecha=' . urlencode($queryDate);

if ($parentActivityId <= 0) {
    header('Location: ' . $agendaUrl);
    exit;
}

// 1. Obtener perfil del estudiante y localizar la actividad padre del día
$profile = getStudentProfileById($userId);
$studentName = (string) ($profile['nombre_usuario'] ?? '');
$studentPhoto = construirDataUriImagen($profile['foto'] ?? null, 'image/jpeg');

$dailyActivities = getStudentActivitiesDetailsByDate($userId, $queryDate);
$parentActivity = null;
foreach ($dailyActivities as $activityRow) {
    $rowActivityId = isset($activityRow['id_actividad'])
        ? (int) $activityRow['id_actividad']
        : (int) $activityRow['id'];
    if ($rowActivityId === $parentActivityId) {
        $parentActivity = $activityRow;
        break;
    }
}

if (!$parentActivity) {
    header('Location: ' . $agendaUrl);
    exit;
}

// 2. Consultar los pasos secuenciales asociados a la actividad padre
$steps = [];
$conn = connect();
$stmt = $conn->prepare("
    SELECT 
        pa.num_paso,
        a.id_actividad,
        a.nombre_actividad,
        a.descripcion,
        TO_BASE64(a.img) AS img
    FROM paso_actividad pa
    INNER JOIN actividad a ON pa.id_paso = a.id_actividad
    WHERE pa.id_padre = ?
    ORDER BY pa.num_paso ASC
");

if ($stmt) {
    $stmt->bind_param("i", $parentActivityId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $steps[] = $row;
    }
    $stmt->close();
}
disconnect($conn);

// Si la actividad no tiene subpasos registrados, tratar la propia actividad como Tarea 1
if (empty($steps)) {
    $steps[] = [
        'num_paso'         => 1,
        'id_actividad'     => $parentActivityId,
        'nombre_actividad' => $parentActivity['nombre_actividad'],
        'descripcion'      => $parentActivity['descripcion'] ?? '',
        'img'              => $parentActivity['img'] ?? null,
    ];
}

$totalSteps = count($steps);
if ($stepNumber > $totalSteps) {
    header('Location: ' . $agendaUrl);
    exit;
}

$currentStep = $steps[$stepNumber - 1];
$hasNext = ($stepNumber < $totalSteps);

// Calcular URL de navegación hacia el siguiente paso o retorno a la agenda
$nextTaskUrl = $hasNext
    ? 'detalles_tarea.php?id_padre=' . $parentActivityId . '&paso=' . ($stepNumber + 1) . '&fecha=' . urlencode($queryDate)
    : $agendaUrl;

// Si el paso no tiene imagen propia, heredar la imagen de la actividad padre
$stepImageSrc = construirDataUriImagen($currentStep['img'] ?? null, 'image/png');
if ($stepImageSrc === '') {
    $stepImageSrc = construirDataUriImagen($parentActivity['img'] ?? null, 'image/png');
}

$pictograms = [];
if ($stepImageSrc !== '') {
    $pictograms[] = [
        'src'  => $stepImageSrc,
        'alt'  => 'Pictograma de ' . (string) $currentStep['nombre_actividad'],
        'text' => '',
    ];
}

$descriptionText = trim((string) $currentStep['nombre_actividad']);
if (!empty($currentStep['descripcion'])) {
    $descriptionText .= ': ' . trim((string) $currentStep['descripcion']);
}
$twig->addGlobal('paletaSession', $user['paleta_color'] ?? 'azul');
// Renderizar plantilla Twig con variables normalizadas en inglés (camelCase)
echo $twig->render('detalles_tarea.twig', [
    'topTitle'              => (string) $parentActivity['nombre_actividad'],
    'taskNumber'            => (int) $currentStep['num_paso'],
    'taskName'              => (string) $currentStep['nombre_actividad'],
    'taskDescription'       => $descriptionText,
    'descriptionPictograms' => $pictograms,
    'taskImage'             => $stepImageSrc,
    'stepId'                => $currentStep['id_actividad'],
    'studentId'             => $userId,
    'studentPhoto'          => $studentPhoto,
    'studentName'           => $studentName,
    'taskTime'              => $parentActivity['hora_inicio'],
    'homeUrl'               => $agendaUrl,
    'nextUrl'               => $nextTaskUrl,
    'hasNext'               => $hasNext,
    'agendaUrl'             => $agendaUrl,
    'date'                  => $queryDate,
    'parentId'              => $parentActivityId,
    'lastStep'              => isLastStep($parentActivityId, $currentStep['id_actividad'])
]);