<?php
// Tarea P2.1 - P2.4 (HU-P2): Panel principal del profesor
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Permitir acceso exclusivamente al rol profesor
if ($currentUser['id'] != 0 && $currentUser['rol'] === 'profesor') {
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
    $twigEnv    = new \Twig\Environment($twigLoader);

    echo $twigEnv->render('agenda_profesor.twig', [
        'currentUser' => $currentUser,
    ]);
} else {
    header('Location: elige_clase.php');
    exit();
}