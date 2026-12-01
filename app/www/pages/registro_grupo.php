<?php
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../utils/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

$currentUser = cargarSesion();

if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: elige_clase.php');
    exit();
}

$successMessage = null;
$errorMessage   = null;
$groupName      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupName = trim((string) ($_POST['groupName'] ?? ''));

    if ($groupName === '') {
        $errorMessage = 'El nombre del grupo es obligatorio.';
    } else {
        $iconFile   = $_FILES['groupIcon'] ?? null;
        $isInserted = false;

        if ($iconFile && $iconFile['error'] === UPLOAD_ERR_OK && is_uploaded_file($iconFile['tmp_name'])) {
            $imageData  = file_get_contents($iconFile['tmp_name']);
            $isInserted = insertGroup($groupName, $imageData);
        } elseif ($iconFile && $iconFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $errorMessage = 'Error al subir la imagen del grupo. Prueba con otro archivo.';
        } else {
            $isInserted = insertGroup($groupName);
        }

        if ($errorMessage === null) {
            if ($isInserted) {
                $successMessage = 'Grupo registrado correctamente.';
                $groupName      = '';
            } else {
                $errorMessage = 'Problema en la creación del grupo: el nombre ya está registrado.';
            }
        }
    }
}

$twigLoader      = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('registro_grupo.twig', [
    'currentUser'    => $currentUser,
    'groupName'      => $groupName,
    'successMessage' => $successMessage,
    'errorMessage'   => $errorMessage,
]);