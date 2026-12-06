<?php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();


if (!isset($currentUser['id']) || (int) $currentUser['id'] === 0 || ($currentUser['rol'] ?? '') !== 'profesor') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'errorCode' => 400,
        'message' => 'Acceso no autorizado. Solo el profesorado puede realizar esta consulta.'
    ]);
    exit();
}
$rawActivityId = $_GET['id_actividad'] ?? ($_GET['activityId'] ?? null);
if ($rawActivityId === null || $rawActivityId === '' || (int) $rawActivityId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'errorCode' => 100,
        'message' => 'Falta el identificador de la actividad.'
    ]);
    exit();
}

$activityId = (int) $rawActivityId;

if (!activityExistsById($activityId)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'errorCode' => 300,
        'message' => 'La actividad solicitada no existe.'
    ]);
    exit();
}


$studentsList = getActivityStudents($activityId);

http_response_code(200);
echo json_encode([
    'success' => true,
    'errorCode' => 0,
    'students' => $studentsList
]);
exit();