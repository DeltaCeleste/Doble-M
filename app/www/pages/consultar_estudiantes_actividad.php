<?php
// HU-P7 - Consulta de estudiantes participantes en una actividad

require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar la sesión del usuario activo
$currentUser = cargarSesion();

// Comprobar que el usuario tiene una sesión iniciada y pertenece al rol profesor
if (
    isset($currentUser['id']) &&
    $currentUser['id'] != 0 &&
    $currentUser['rol'] === 'profesor'
) {
    require_once dirname(__DIR__) . '/utils/functions.php';

    // Obtener todas las actividades disponibles
    $activities = getAllActivities();

    require_once dirname(__DIR__) . '/vendor/autoload.php';

    // Configurar Twig para cargar la plantilla de la pantalla
    $twigLoader = new \Twig\Loader\FilesystemLoader(
        dirname(__DIR__) . '/templates'
    );

    $twigEnv = new \Twig\Environment($twigLoader);

    // Mostrar la pantalla de consulta de estudiantes participantes
    echo $twigEnv->render('consultar_estudiantes_actividad.twig', [
    'currentUser' => $currentUser,
    'activities' => $activities,
    ]);

} else {
    // Redirigir al usuario si no tiene permisos para acceder
    header('Location: elige_clase.php');
    exit();
}
