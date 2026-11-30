<?php
// Tarea P2.1 - P2.4 (HU-P2): Visualización accesible de la agenda de actividades del profesor
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Aquí el equipo de Backend conectará la consulta real a la base de datos
$todayActivities = [];

// Inicializar Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv    = new \Twig\Environment($twigLoader);

echo $twigEnv->render('agenda_profesor.twig', [
    'currentUser'     => $currentUser,
    'todayActivities' => $todayActivities
]);