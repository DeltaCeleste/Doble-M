<?php
// Carga de dependencias para sesión, funciones de base de datos y Twig
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../utils/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Obtener los datos del usuario autenticado
$currentUser = cargarSesion();

// Verificar que el usuario tenga el rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: ../test.php');
    exit();
}

$successMessage = null;
$errorMessage = null;

// Procesar el envío del formulario de creación de grupo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupName = trim($_POST['groupName'] ?? '');

    if ($groupName === '') {
        $errorMessage = 'El nombre del grupo es obligatorio.';
    } else {
        $iconFile = $_FILES['groupIcon'] ?? null;
        $isInserted = false;

        // Comprobar si se ha subido una imagen opcional para el grupo
        if ($iconFile && strlen($iconFile['tmp_name']) > 0) {
            $imageData = file_get_contents($iconFile['tmp_name']);
            $isInserted = insertGroup($groupName, $imageData);
        } else {
            $isInserted = insertGroup($groupName);
        }

        if ($isInserted) {
            $successMessage = 'Grupo registrado correctamente.';
        } else {
            $errorMessage = 'Problema en la creación del grupo: el nombre ya está registrado.';
        }
    }
}

// Configurar Twig y renderizar la plantilla de registro de grupo
$twigLoader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('registro_grupo.twig', [
    'currentUser' => $currentUser,
    'successMessage' => $successMessage,
    'errorMessage' => $errorMessage
]);