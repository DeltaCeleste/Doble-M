<?php
if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
}

require_once __DIR__ . '/../utils/functions.php';

$jsonInput  = json_decode(file_get_contents('php://input'), true) ?? [];
$userId     = $_REQUEST['id_usuario']   ?? $jsonInput['id_usuario']   ?? null;
$activityId = $_REQUEST['id_actividad'] ?? $jsonInput['id_actividad'] ?? null;
$date       = $_REQUEST['fecha']        ?? $jsonInput['fecha']        ?? null;
$startTime  = $_REQUEST['hora_inicio']  ?? $jsonInput['hora_inicio']  ?? null;
$endTime    = $_REQUEST['hora_fin']     ?? $jsonInput['hora_fin']     ?? null;
$isMain     = $_REQUEST['principal']    ?? $jsonInput['principal']    ?? null;

if (
    empty($userId) ||
    empty($activityId) ||
    empty($date) ||
    empty($startTime) ||
    empty($endTime) ||
    $isMain === null ||
    !in_array((int) $isMain, [0, 1], true)
) {
    echo json_encode([
        'success' => false,
        'code'    => 100,
        'message' => "Faltan datos obligatorios o el campo 'principal' no es válido (0 o 1)."
    ]);
    return;
}

$userId     = (int) $userId;
$activityId = (int) $activityId;
$isMain     = (int) $isMain;

if (!studentExistsById($userId) || !activityExistsById($activityId)) {
    echo json_encode([
        'success' => false,
        'code'    => 300,
        'message' => 'El usuario o la actividad especificados no existen.'
    ]);
    return;
}

if (assignmentExists($userId, $activityId, $date, $startTime)) {
    echo json_encode([
        'success' => false,
        'code'    => 200,
        'message' => 'Esta actividad ya está asignada a este estudiante en esa misma fecha y hora.'
    ]);
    return;
}

$assigned = insertActivityAssignment($userId, $activityId, $date, $startTime, $endTime, $isMain);

if ($assigned) {
    echo json_encode([
        'success' => true,
        'code'    => 0,
        'message' => 'Actividad asignada correctamente al estudiante.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'code'    => 500,
        'message' => 'Error al guardar la asignación en la base de datos.'
    ]);
}