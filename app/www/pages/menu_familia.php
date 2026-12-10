<?php
// Panel principal de gestión para familias
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Permitir acceso exclusivamente al rol familia
if ($currentUser['id'] != 0 && $currentUser['rol'] === 'familia') {
    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
    $twigEnv = new \Twig\Environment($twigLoader);

    echo $twigEnv->render('menu_familia.twig', [
        'currentUser' => $currentUser,
        'userRole' => $currentUser['rol'],
    ]);
} else {
    header('Location: elige_clase.php');
    exit();
}
