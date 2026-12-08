<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
// HU-P7

require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || (int) ($currentUser['id'] ?? 0) === 0 || ($currentUser['rol'] ?? '') !== 'profesor') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'errorCode' => 400,
        'message' => 'Acceso no autorizado. Solo el profesorado puede realizar esta consulta.'
    ]);
    exit();
}

$activityId = filter_var($_GET['id_actividad'] ?? ($_GET['activityId'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$date = trim((string) ($_GET['fecha'] ?? ''));
$startTime = trim((string) ($_GET['hora_inicio'] ?? ''));
$endTime = trim((string) ($_GET['hora_fin'] ?? ''));

$timeRegex = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';
$invalidDate = $date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
$invalidTimes = ($startTime !== '' xor $endTime !== '')
    || ($startTime !== '' && ($date === '' || !preg_match($timeRegex, $startTime) || !preg_match($timeRegex, $endTime) || strtotime($startTime) >= strtotime($endTime)));

if ($activityId === false || $invalidDate || $invalidTimes) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'errorCode' => 100,
        'message' => 'Parámetros obligatorios ausentes o rango horario no válido.'
    ]);
    exit();
}

if (!activityExistsById($activityId)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'errorCode' => 300,
        'message' => 'La actividad solicitada no existe.'
    ]);
    exit();
}

$studentsList = getActivityStudents($activityId, $date ?: null, $startTime ?: null, $endTime ?: null);

http_response_code(200);
echo json_encode([
    'success' => true,
    'errorCode' => 0,
    'students' => $studentsList
]);
exit();