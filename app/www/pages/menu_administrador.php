<?php
// Carga de dependencias para la gestión de sesión y motor de plantillas Twig
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Obtener los datos del usuario autenticado actualmente
$currentUser = cargarSesion();

// Verificar que el usuario tenga el rol de administrador antes de mostrar la vista
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: ../test.php');
    exit();
}

// Configurar el cargador y el entorno de Twig
$twigLoader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

// Renderizar la plantilla principal del menú de administración
echo $twigEnvironment->render('menu_administrador.twig', [
    'currentUser' => $currentUser,
    'url_inicio' => 'elegir_calse.php'
]);