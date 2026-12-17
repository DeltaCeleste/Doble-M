<?php
// Tarea P2.3 - P2.6 (HU-P2): Detalle de actividad accesible
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

$requestedId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
$statusParam = isset($_GET['estado']) ? trim((string)$_GET['estado']) : '';

// Aquí el equipo de Backend conectará la consulta real por $requestedId
$foundActivity = null;

// Inicializar Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv    = new \Twig\Environment($twigLoader);
$twigEnvironment->addGlobal('paletaSession', $currentUser['paleta_color'] ?? 'azul');


echo $twigEnv->render('detalle_actividad.twig', [
    'activity'    => $foundActivity,
    'requestedId' => $requestedId,
    'statusParam' => $statusParam
]);