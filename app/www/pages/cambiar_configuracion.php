<?php
// Gestión de la configuración de agenda de un hijo o estudiante.

require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo.
$currentUser = cargarSesion();

// Solo pueden acceder Familia y Profesor.
if (
    $currentUser['id'] != 0 &&
    ($currentUser['rol'] === 'familia' || $currentUser['rol'] === 'profesor')
) {
    require_once dirname(__DIR__) . '/utils/functions.php';

    // Obtener los hijos o estudiantes asociados al usuario.
    $associatedStudents = [];
    $responsibleStudents = getStudentsByResponsible((int) $currentUser['id']);

    if (is_array($responsibleStudents)) {
        foreach ($responsibleStudents as $studentRow) {
            $associatedStudents[] = [
                'id' => (int) $studentRow['id_usuario'],
                'name' => (string) $studentRow['nombre_usuario'],
            ];
        }
    }

    // Determinar el estudiante seleccionado.
    $requestedStudentId = (int) ($_GET['studentId'] ?? $_GET['id_estudiante'] ?? 0);
    $allowedStudentIds = array_column($associatedStudents, 'id');

    if (!empty($allowedStudentIds)) {
        if (!in_array($requestedStudentId, $allowedStudentIds, true)) {
            $studentId = (int) $allowedStudentIds[0];
        } else {
            $studentId = $requestedStudentId;
        }
    } else {
        $studentId = 0;
    }

    // Valores predeterminados de la configuración.
    $allowWeeklyView = 1;
    $colorPalette = null;

    // Recuperar las preferencias del estudiante seleccionado.
    if ($studentId > 0) {
        $preferences = getStudentPreferences($studentId);

        if (is_array($preferences)) {
            $allowWeeklyView = (int) $preferences['permite_vista_semanal'];
            $colorPalette = $preferences['paleta_color'];
        }
    }

    // Preparar los datos para Twig.
    $configurationData = [
        'userRole' => $currentUser['rol'],
        'associatedStudents' => $associatedStudents,
        'studentId' => $studentId,
        'allowWeeklyView' => $allowWeeklyView,
        'colorPalette' => $colorPalette,
        'url_inicio' => $currentUser['rol'] === 'familia'
            ? 'menu_familia.php'
            : 'agenda_profesor.php',
    ];

    // Cargar Twig y mostrar la pantalla.
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $twigLoader = new \Twig\Loader\FilesystemLoader(
        dirname(__DIR__) . '/templates'
    );

    $twigEnvironment = new \Twig\Environment($twigLoader);

    echo $twigEnvironment->render(
        'cambiar_configuracion.twig',
        $configurationData
    );
} else {
    header('Location: ../test.php');
    exit();
}
