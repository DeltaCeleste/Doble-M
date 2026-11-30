<?php
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../vendor/autoload.php';

$currentUser = cargarSesion();

// Verificamos que el usuario tenga rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header("Location: ../test.php");
    exit();
}

$mensaje = null;
$error = null;

// Placeholder para cuando Dani y Minerva conecten la inserción en BD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreGrupo = trim($_POST['nombre_grupo'] ?? '');
    if ($nombreGrupo === '') {
        $error = "El nombre del grupo es obligatorio.";
    } else {
        $mensaje = "Formulario enviado correctamente (pendiente de conexión con BD).";
    }
}

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnv = new \Twig\Environment($loader);

echo $twigEnv->render('registro_grupo.twig', [
    'usuario' => $currentUser,
    'mensaje' => $mensaje,
    'error' => $error
]);