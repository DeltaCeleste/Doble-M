<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

// Comprobar que la sesión activa pertenece a un usuario con rol profesor
$currentUser = cargarSesion();
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';
$userId = (int) ($currentUser['id'] ?? 0);
$userRole = (string) ($currentUser['rol'] ?? '');

if ($requestMethod !== 'GET' || $userId === 0 || $userRole !== 'profesor') {
    http_response_code(403);
    echo json_encode([
        'success'   => false,
        'errorCode' => 400,
        'message'   => 'Acceso no autorizado. Solo el profesorado puede realizar esta consulta.'
    ]);
    exit();
}

// Recoger y sanear los parámetros de la petición GET
$rawActivityId = $_GET['id_actividad'] ?? ($_GET['activityId'] ?? null);
$activityId = filter_var($rawActivityId, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
$date = trim((string) ($_GET['fecha'] ?? ($_GET['date'] ?? '')));
$startTime = trim((string) ($_GET['hora_inicio'] ?? ($_GET['startTime'] ?? '')));
$endTime = trim((string) ($_GET['hora_fin'] ?? ($_GET['endTime'] ?? '')));

// Validar el identificador de actividad, el formato de fecha y el intervalo horario
$timePattern = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';
$isInvalidDate = $date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
$isHalfInterval = ($startTime !== '' xor $endTime !== '');
$isInvalidTimeRange = $startTime !== '' && (
    $date === ''
    || !preg_match($timePattern, $startTime)
    || !preg_match($timePattern, $endTime)
    || strtotime($startTime) >= strtotime($endTime)
);

if ($activityId === false || $isInvalidDate || $isHalfInterval || $isInvalidTimeRange) {
    http_response_code(400);
    echo json_encode([
        'success'   => false,
        'errorCode' => 100,
        'message'   => 'Parámetros obligatorios ausentes o rango horario no válido.'
    ]);
    exit();
}

// Verificar que la actividad solicitada existe en la base de datos
if (!activityExistsById($activityId)) {
    http_response_code(404);
    echo json_encode([
        'success'   => false,
        'errorCode' => 300,
        'message'   => 'La actividad solicitada no existe.'
    ]);
    exit();
}

// Obtener los estudiantes asignados (filtrando automáticamente principal = 1 desde functions.php)
$allStudents = getStudents();
$assignedStudents = getActivityStudents(
    $activityId,
    $date !== '' ? $date : null,
    $startTime !== '' ? $startTime : null,
    $endTime !== '' ? $endTime : null,
    true
);

$assignedIds = array_map(
    static fn(array $student): int => (int) ($student['id_usuario'] ?? $student['id'] ?? 0),
    $assignedStudents
);

$excludedKeys = ['id_usuario', 'id', 'contraseña', 'contrasena', 'categoria_usuario', 'estado_usuario', 'foto'];
$unassignedStudents = [];

foreach ($allStudents as $student) {
    $studentId = (int) ($student['id_usuario'] ?? $student['id'] ?? 0);
    $isActive = !isset($student['estado_usuario']) || (int) $student['estado_usuario'] === 1;

    if ($studentId > 0 && $isActive && !in_array($studentId, $assignedIds, true)) {
        $studentName = (string) (
            $student['nombre_usuario']
            ?? $student['nombre']
            ?? $student['usuario']
            ?? $student['username']
            ?? ''
        );

        if ($studentName === '') {
            foreach ($student as $key => $value) {
                if (!in_array($key, $excludedKeys, true) && is_string($value) && trim($value) !== '') {
                    $studentName = trim($value);
                    break;
                }
            }
        }

        $unassignedStudents[] = [
            'id_usuario'     => $studentId,
            'nombre_usuario' => $studentName
        ];
    }
}

http_response_code(200);
echo json_encode([
    'success'            => true,
    'errorCode'          => 0,
    'students'           => $assignedStudents,
    'assignedStudents'   => $assignedStudents,
    'unassignedStudents' => $unassignedStudents
]);
exit();