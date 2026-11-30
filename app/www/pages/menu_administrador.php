<?php
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../vendor/autoload.php';

$currentUser = cargarSesion();

// Verificamos que el usuario tenga rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header("Location: ../test.php");
    exit();
}

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnv = new \Twig\Environment($loader);

echo $twigEnv->render('menu_administrador.twig', [
    'usuario' => $currentUser
]);