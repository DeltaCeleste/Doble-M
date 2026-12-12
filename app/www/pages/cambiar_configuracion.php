<?php
// Gestión de la configuración de agenda de un hijo o estudiante.

require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo.
$currentUser = cargarSesion();

// Solo pueden acceder Familia y Profesor.
if (
    (int) $currentUser['id'] !== 0 &&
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
    $requestedStudentId = (int) ($_POST['studentId'] ?? $_GET['studentId'] ?? $_GET['id_estudiante'] ?? 0);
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

    // Obtener paletas de color disponibles desde la base de datos.
    $availableColorPalettes = getAllColorPalettes();

    // Procesar el guardado al enviar el formulario.
    $feedbackMessage = '';
    $feedbackType = '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $studentId > 0) {
        $allowWeeklyViewInput = filter_var($_POST['allowWeeklyView'] ?? null, FILTER_VALIDATE_INT);
        $colorPaletteInput = trim((string) ($_POST['colorPalette'] ?? ''));

        $isValidWeeklyView = $allowWeeklyViewInput !== false && in_array($allowWeeklyViewInput, [0, 1], true);
        $isValidColorPalette = $colorPaletteInput !== '' && in_array($colorPaletteInput, $availableColorPalettes, true);

        if (!in_array($requestedStudentId, $allowedStudentIds, true)) {
            $feedbackMessage = 'No tienes permisos para modificar la configuración de este estudiante.';
            $feedbackType = 'error';
        } elseif (!$isValidWeeklyView || !$isValidColorPalette) {
            $feedbackMessage = 'Los valores seleccionados no son válidos.';
            $feedbackType = 'error';
        } else {
            $currentPreferences = getStudentPreferences($studentId);
            $currentVisualFormat = (string) $currentPreferences['formato_visual'];
            $currentAllowTime = (int) $currentPreferences['permitir_tiempo'];

            $isSaved = saveStudentPreferences(
                $studentId,
                $currentVisualFormat,
                $allowWeeklyViewInput,
                $currentAllowTime,
                $colorPaletteInput
            );

            $feedbackMessage = $isSaved
                ? 'Configuración guardada correctamente.'
                : 'No se pudo guardar la configuración en este momento.';
            $feedbackType = $isSaved ? 'success' : 'error';
        }
    }

    // Valores predeterminados de la configuración.
    $allowWeeklyView = 1;
    $colorPalette = $availableColorPalettes[0] ?? null;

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
        'feedbackMessage' => $feedbackMessage,
        'feedbackType' => $feedbackType,
        'colorPalette' => $colorPalette,
        'colorPalettes' => $availableColorPalettes,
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