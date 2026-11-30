<?php
// Formulario accesible para crear actividad (Profesor)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Inicializar Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv    = new \Twig\Environment($twigLoader);

echo $twigEnv->render('crear_actividad.twig', [
    'currentUser' => $currentUser
]);