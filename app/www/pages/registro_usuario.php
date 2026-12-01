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

// Listado de pictogramas disponibles para la contraseña visual de estudiantes
$pictogramas = [
    ['id' => 'pic1', 'nombre' => 'Sol', 'icono' => '☀️'],
    ['id' => 'pic2', 'nombre' => 'Luna', 'icono' => '🌙'],
    ['id' => 'pic3', 'nombre' => 'Estrella', 'icono' => '⭐'],
    ['id' => 'pic4', 'nombre' => 'Corazón', 'icono' => '❤️'],
    ['id' => 'pic5', 'nombre' => 'Casa', 'icono' => '🏠'],
    ['id' => 'pic6', 'nombre' => 'Árbol', 'icono' => '🌳'],
    ['id' => 'pic7', 'nombre' => 'Perro', 'icono' => '🐶'],
    ['id' => 'pic8', 'nombre' => 'Gato', 'icono' => '🐱']
];

$mensaje = null;
$error = null;

// Placeholder para cuando Dani y Minerva conecten la inserción en BD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre_usuario'] ?? '');
    $categoria = $_POST['categoria'] ?? '';
    $tipoContrasena = $_POST['tipo_contrasena'] ?? 'texto';

    if ($nombre === '' || $categoria === '') {
        $error = "Por favor, rellena el nombre y la categoría.";
    } elseif ($categoria === 'estudiante' && $tipoContrasena === 'pictograma') {
        $pass1 = $_POST['pass_picto'] ?? '';
        $pass2 = $_POST['repite_pass_picto'] ?? '';
        if ($pass1 === '' || $pass1 !== $pass2) {
            $error = "Las secuencias de pictogramas no coinciden o están incompletas.";
        } else {
            $mensaje = "Usuario estudiante (pictograma) listo para guardar en BD.";
        }
    } else { // Estudiante con contraseña u otro usuario
        $pass1 = $_POST['contrasena'] ?? '';
        $pass2 = $_POST['repite_contrasena'] ?? '';
        if ($pass1 === '' || $pass1 !== $pass2) {
            $error = "Las contraseñas no coinciden o están vacías.";
        } else {


            $mensaje = "Usuario registrado en el formulario (pendiente de conexión con BD).";
        }
    }
}

$categories = array_diff(getAllCategories(), ['administrador']);
arsort($categories);
$formats = getAllFormats();

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnv = new \Twig\Environment($loader);

echo $twigEnv->render('registro_usuario.twig', [
    'categories' => $categories,
    'formats' => $formats,
    'usuario' => $currentUser,
    'pictogramas' => $pictogramas,
    'mensaje' => $mensaje,
    'error' => $error
]);