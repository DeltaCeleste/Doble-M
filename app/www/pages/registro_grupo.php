<?php
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../utils/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

$currentUser = cargarSesion();

// Verificamos que el usuario tenga rol de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header("Location: ../test.php");
    exit();
}

$msg = null;
$error = null;

// Placeholder para cuando Dani y Minerva conecten la inserción en BD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreGrupo = trim($_POST['nombre_grupo'] ?? '');
    if ($nombreGrupo === '') {
        $error = "El nombre del grupo es obligatorio.";
    } else {
        $name = $_POST['nombre_grupo'];
        $archivo = $_FILES['icono_grupo'];

        $result = false;
        if(strlen($archivo['tmp_name']) > 0){
            $img = file_get_contents($archivo['tmp_name']);
            $result = insertGroup($name, $img);
        } else $result = insertGroup($name);

        if($result) $msg = "Grupo registrado";
        else $error = "Problema en la creación del grupo, nombre ya registrado";
    }
}

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnv = new \Twig\Environment($loader);

echo $twigEnv->render('registro_grupo.twig', [
    'usuario' => $currentUser,
    'mensaje' => $msg,
    'error' => $error
]);