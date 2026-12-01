<?php
// Tarea A4.4 (SCRUM-136): Asignación de profesores y estudiantes activos a grupos
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Verificar que el usuario tenga rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: elige_clase.php');
    exit();
}

// Obtener únicamente profesores y estudiantes (excluyendo administradores y familias)
$teachersList = getTeachers();
$studentsList = getStudents();
$activeUsers  = [];

if (is_array($teachersList)) {
    foreach ($teachersList as $teacherRow) {
        $activeUsers[] = [
            'id'       => (int) ($teacherRow['id'] ?? $teacherRow['id_usuario'] ?? 0),
            'name'     => (string) ($teacherRow['name'] ?? $teacherRow['nombre_usuario'] ?? ''),
            'category' => 'Profesor',
        ];
    }
}

if (is_array($studentsList)) {
    foreach ($studentsList as $studentRow) {
        $activeUsers[] = [
            'id'       => (int) ($studentRow['id'] ?? $studentRow['id_usuario'] ?? 0),
            'name'     => (string) ($studentRow['name'] ?? $studentRow['nombre_usuario'] ?? ''),
            'category' => 'Estudiante',
        ];
    }
}

$existingGroups = getAllGroups();
if (!is_array($existingGroups)) {
    $existingGroups = [];
}

$feedbackMessage = '';
$hasError        = false;

// Procesar el envío del formulario de asignación a grupo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId  = trim($_POST['userId'] ?? '');
    $groupId = trim($_POST['groupId'] ?? '');

    if ($userId === '' || $groupId === '') {
        $feedbackMessage = 'Debe seleccionar obligatoriamente un usuario y un grupo en el formulario.';
        $hasError        = true;
    } else {
        $statusCode = insertUsrBelongsToGrpById((int) $userId, (int) $groupId);

        switch ($statusCode) {
            case 0:
                $feedbackMessage = 'Asignación realizada correctamente.';
                $hasError        = false;
                break;
            case 201:
                $feedbackMessage = 'Asignación impedida: El usuario ya pertenecía al grupo.';
                $hasError        = true;
                break;
            case 300:
                $feedbackMessage = 'Asignación impedida: El usuario no existe.';
                $hasError        = true;
                break;
            case 301:
                $feedbackMessage = 'Asignación impedida: El grupo no existe.';
                $hasError        = true;
                break;
            case 400:
                $feedbackMessage = 'Asignación impedida: El usuario no pertenece a una categoría válida (profesor o estudiante).';
                $hasError        = true;
                break;
        }
    }
}

// Inicializar Twig y renderizar la vista
$twigLoader      = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('asignar_grupo_admin.twig', [
    'activeUsers'     => $activeUsers,
    'existingGroups'  => $existingGroups,
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError,
]);