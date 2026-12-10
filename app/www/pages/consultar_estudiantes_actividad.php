<?php
declare(strict_types=1);

// HU-P7 - Consulta de estudiantes participantes en una actividad

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

// Cargar la sesión del usuario activo
$currentUser = cargarSesion();
$userId = (int) ($currentUser['id'] ?? 0);
$userRole = (string) ($currentUser['rol'] ?? '');

// Comprobar que el usuario tiene una sesión iniciada y pertenece al rol profesor
if ($userId === 0 || $userRole !== 'profesor') {
    header('Location: elige_clase.php');
    exit();
}

// Obtener todas las actividades disponibles
$activities = getAllActivities(true);

// Configurar Twig para cargar la plantilla de la pantalla
$twigLoader = new FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv = new Environment($twigLoader);

// Mostrar la pantalla de consulta de estudiantes participantes
echo $twigEnv->render('consultar_estudiantes_actividad.twig', [
    'currentUser' => $currentUser,
    'activities'  => $activities,
]);
exit();