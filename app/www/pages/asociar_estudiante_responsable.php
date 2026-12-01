<?php
// Tarea A6.3 / A5.2: Formulario accesible de asignación responsable-estudiante (Administrador)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario actual
$currentUser = cargarSesion();

// Verificar que el usuario tenga permisos de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: ../test.php');
    exit();
}

require_once dirname(__DIR__) . '/utils/functions.php';

// Obtener listados de profesores, familiares y estudiantes desde el backend
$teachersList = getTeachers();
$relativesList = getRelatives();
$studentsList = getStudents();

if (!is_array($teachersList)) {
    $teachersList = [];
}
if (!is_array($relativesList)) {
    $relativesList = [];
}
if (!is_array($studentsList)) {
    $studentsList = [];
}

// Combinar profesores y familiares en la lista unificada de responsables
$supervisorsList = array_merge($teachersList, $relativesList);

$feedbackMessage = '';
$hasError = false;

// Procesar el envío del formulario de vinculación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supervisorId = trim($_POST['supervisorId'] ?? '');
    $studentId = trim($_POST['studentId'] ?? '');

    if (empty($supervisorId) || empty($studentId)) {
        $feedbackMessage = 'Debe seleccionar obligatoriamente un responsable y un estudiante en el formulario.';
        $hasError = true;
    } else {
        $statusCode = insertUsrAssoc($studentId, $supervisorId);

        switch ($statusCode) {
            case 0:
                $feedbackMessage = 'Asignación realizada correctamente.';
                $hasError = false;
                break;
            case 202:
                $feedbackMessage = 'Asignación impedida: El estudiante y el responsable ya estaban asociados.';
                $hasError = true;
                break;
            case 300:
                $feedbackMessage = 'Asignación impedida: Alguno de los usuarios no existe.';
                $hasError = true;
                break;
            case 400:
                $feedbackMessage = 'Asignación impedida: Alguno de los usuarios no es de la categoría correcta.';
                $hasError = true;
                break;
        }
    }
}

// Cargar entorno Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('asociar_estudiante_responsable.twig', [
    'feedbackMessage' => $feedbackMessage,
    'supervisorsList' => $supervisorsList,
    'studentsList' => $studentsList,
    'hasError' => $hasError
]);