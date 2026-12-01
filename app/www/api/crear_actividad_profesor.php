<?php // Minerva
if (!headers_sent()) {
    header("Content-Type: application/json; charset=UTF-8");
}

require_once __DIR__ . "/../utils/functions.php";

$activityName = trim((string)($_REQUEST['nombre_actividad'] ?? ''));
$description  = isset($_REQUEST['descripcion']) ? trim((string)$_REQUEST['descripcion']) : null;

$image = null;
if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
    $image = file_get_contents($_FILES['img']['tmp_name']);
} elseif (!empty($_REQUEST['img'])) {
    $image = base64_decode($_REQUEST['img']);
}

if (empty($activityName)) {
    echo json_encode([
        "success" => false,
        "code"    => 100,
        "message" => "Faltan datos obligatorios (nombre_actividad)."
    ]);
    return;
}

$newActivityId = createActivity($activityName, $description, $image);

if ($newActivityId) {
    echo json_encode([
        "success"      => true,
        "code"         => 0,
        "id_actividad" => (int)$newActivityId,
        "message"      => "Actividad creada correctamente."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "code"    => 500,
        "message" => "Error al crear la actividad en la base de datos."
    ]);
}