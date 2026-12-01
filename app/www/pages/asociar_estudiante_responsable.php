<?php
// Tarea A6.3 / A5.2: Formulario accesible de asignación responsable-estudiante (Administrador)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario actual
$currentUser = cargarSesion();

// Verificar que el usuario tenga permisos de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: elige_clase.php');
    exit();
}

require_once dirname(__DIR__) . '/utils/functions.php';

// Obtener listados de profesores, familiares y estudiantes desde el backend
$teachersList  = getTeachers();
$relativesList = getRelatives();
$studentsList  = getStudents();

// Normalizar responsables (profesores y familiares) para la plantilla Twig
$supervisorsList = [];
if (is_array($teachersList)) {
    foreach ($teachersList as $teacherRow) {
        $supervisorsList[] = [
            'id'       => (int) ($teacherRow['id'] ?? $teacherRow['id_usuario'] ?? 0),
            'name'     => (string) ($teacherRow['name'] ?? $teacherRow['nombre_usuario'] ?? ''),
            'category' => 'Profesor',
        ];
    }
}
if (is_array($relativesList)) {
    foreach ($relativesList as $relativeRow) {
        $supervisorsList[] = [
            'id'       => (int) ($relativeRow['id'] ?? $relativeRow['id_usuario'] ?? 0),
            'name'     => (string) ($relativeRow['name'] ?? $relativeRow['nombre_usuario'] ?? ''),
            'category' => 'Familia',
        ];
    }
}

// Normalizar estudiantes
$normalizedStudents = [];
if (is_array($studentsList)) {
    foreach ($studentsList as $studentRow) {
        $normalizedStudents[] = [
            'id'   => (int) ($studentRow['id'] ?? $studentRow['id_usuario'] ?? 0),
            'name' => (string) ($studentRow['name'] ?? $studentRow['nombre_usuario'] ?? ''),
        ];
    }
}

$feedbackMessage = '';
$hasError        = false;

// Procesar el envío del formulario de vinculación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supervisorId = trim($_POST['supervisorId'] ?? '');
    $studentId    = trim($_POST['studentId'] ?? '');

    if ($supervisorId === '' || $studentId === '') {
        $feedbackMessage = 'Debe seleccionar obligatoriamente un responsable y un estudiante en el formulario.';
        $hasError        = true;
    } else {
        $statusCode = insertUsrAssoc((int) $studentId, (int) $supervisorId);

        switch ($statusCode) {
            case 0:
                $feedbackMessage = 'Asignación realizada correctamente.';
                $hasError        = false;
                break;
            case 202:
                $feedbackMessage = 'Asignación impedida: El estudiante y el responsable ya estaban asociados.';
                $hasError        = true;
                break;
            case 300:
                $feedbackMessage = 'Asignación impedida: Alguno de los usuarios no existe.';
                $hasError        = true;
                break;
            case 400:
                $feedbackMessage = 'Asignación impedida: Alguno de los usuarios no es de la categoría correcta.';
                $hasError        = true;
                break;
        }
    }
}

// Cargar entorno Twig y renderizar la vista
$twigLoader      = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('asociar_estudiante_responsable.twig', [
    'feedbackMessage' => $feedbackMessage,
    'supervisorsList' => $supervisorsList,
    'studentsList'    => $normalizedStudents,
    'hasError'        => $hasError,
]);