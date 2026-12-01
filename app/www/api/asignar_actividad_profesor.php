<?php
// Configuración de cabecera para respuesta en formato JSON
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../utils/functions.php";

// Leer datos tanto desde parámetros tradicionales ($_REQUEST) como desde cuerpo JSON
$jsonInput  = json_decode(file_get_contents("php://input"), true) ?? [];
$userId     = $_REQUEST['id_usuario']   ?? $jsonInput['id_usuario']   ?? null;
$activityId = $_REQUEST['id_actividad'] ?? $jsonInput['id_actividad'] ?? null;
$date       = $_REQUEST['fecha']        ?? $jsonInput['fecha']        ?? null;
$startTime  = $_REQUEST['hora_inicio']  ?? $jsonInput['hora_inicio']  ?? null;
$endTime    = $_REQUEST['hora_fin']     ?? $jsonInput['hora_fin']     ?? null;

// Validar que no falten parámetros obligatorios (código 100)
if (empty($userId) || empty($activityId) || empty($date) || empty($startTime) || empty($endTime)) {
    echo json_encode([
        "success" => false,
        "code"    => 100,
        "message" => "Faltan datos obligatorios (id_usuario, id_actividad, fecha, hora_inicio, hora_fin)."
    ]);
    exit;
}

// Verificar que tanto el estudiante como la actividad existan en la base de datos (código 300)
if (!studentExistsById($userId) || !activityExistsById($activityId)) {
    echo json_encode([
        "success" => false,
        "code"    => 300,
        "message" => "El usuario o la actividad especificados no existen."
    ]);
    exit;
}

// Comprobar que no exista ya una asignación en la misma fecha y hora de inicio (código 200)
if (assignmentExists($userId, $activityId, $date, $startTime)) {
    echo json_encode([
        "success" => false,
        "code"    => 200,
        "message" => "Esta actividad ya está asignada a este estudiante en esa misma fecha y hora."
    ]);
    exit;
}

// Insertar la nueva asignación en la base de datos (código 0 si tiene éxito)
$assigned = insertActivityAssignment($userId, $activityId, $date, $startTime, $endTime);

if ($assigned) {
    echo json_encode([
        "success" => true,
        "code"    => 0,
        "message" => "Actividad asignada correctamente al estudiante."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "code"    => 500,
        "message" => "Error al guardar la asignación en la base de datos."
    ]);
}