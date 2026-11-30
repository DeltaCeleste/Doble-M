<?php
// Tarea A4.4 (SCRUM-136): Asignación consistente de usuarios activos a grupos (Administrador)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Verificamos que el usuario tenga rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header("Location: ../test.php");
    exit();
}

// Aquí el equipo de Backend conectará las funciones reales de usuarios activos y grupos
$teachersList  = getTeachers();
$studentsList  = getStudents();
$activeUsers   = array_merge($teachersList, $studentsList);

$existingGroups  = getAllGroups();

$feedbackMessage = '';
$hasError        = false;

// Procesar el envío del formulario de asignación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId  = trim($_POST['userId'] ?? '');
    $groupId = trim($_POST['groupId'] ?? '');

    if (empty($userId) || empty($groupId)) {
        $feedbackMessage = 'Debe seleccionar obligatoriamente un usuario y un grupo en el formulario.';
        $hasError        = true;
    } else {
        $statusCode = insertUsrBelongsToGrpById($userId, $groupId);

        switch ($statusCode) {
            case 0:
                $feedbackMessage = 'Asignación realizada correctamente.';
                $hasError        = false;
                break;
            case 201:
                $feedbackMessage = 'Asignación impedida: El usuario ya pertenecía al grupo';
                $hasError        = true;
                break;
            case 300:
                $feedbackMessage = 'Asignación impedida: El usuarioa no existe.';
                $hasError        = true;
                break;
            case 301:
                $feedbackMessage = 'Asignación impedida: El grupo no existe.';
                $hasError        = true;
                break;
            case 400:
                $feedbackMessage = 'Asignación impedida: Alguno de los usuarios no es de la categoría correcta.';
                $hasError        = true;
                break;
        }
    }
}

// Inicializar Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv    = new \Twig\Environment($twigLoader);

echo $twigEnv->render('asignar_grupo_admin.twig', [
    'activeUsers'     => $activeUsers,
    'existingGroups'  => $existingGroups,
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError
]);