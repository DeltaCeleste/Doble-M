<?php
// Carga de dependencias para la gestión de sesión y motor de plantillas Twig
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Obtener los datos de la sesión activa
$currentUser = cargarSesion();

// Verificar que el usuario tenga permisos de administrador
if (!isset($currentUser['rol']) || $currentUser['rol'] !== 'administrador') {
    header('Location: ../test.php');
    exit();
}

// Catálogo de pictogramas disponibles para la contraseña visual de estudiantes
$pictogramList = [
    ['id' => 'pic1', 'name' => 'Sol', 'icon' => '☀️'],
    ['id' => 'pic2', 'name' => 'Luna', 'icon' => '🌙'],
    ['id' => 'pic3', 'name' => 'Estrella', 'icon' => '⭐'],
    ['id' => 'pic4', 'name' => 'Corazón', 'icon' => '❤️'],
    ['id' => 'pic5', 'name' => 'Casa', 'icon' => '🏠'],
    ['id' => 'pic6', 'name' => 'Árbol', 'icon' => '🌳'],
    ['id' => 'pic7', 'name' => 'Perro', 'icon' => '🐶'],
    ['id' => 'pic8', 'name' => 'Gato', 'icon' => '🐱']
];

$successMessage = null;
$errorMessage = null;

// Validar los datos recibidos al enviar el formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName = trim($_POST['userName'] ?? '');
    $userCategory = $_POST['userCategory'] ?? '';
    $passwordType = $_POST['passwordType'] ?? 'texto';

    if ($userName === '' || $userCategory === '') {
        $errorMessage = 'Por favor, rellena el nombre y la categoría.';
    } elseif ($userCategory === 'estudiante' && $passwordType === 'pictograma') {
        $pictogramPass = $_POST['pictogramPassword'] ?? '';
        $pictogramPassRepeat = $_POST['pictogramPasswordRepeat'] ?? '';

        if ($pictogramPass === '' || $pictogramPass !== $pictogramPassRepeat) {
            $errorMessage = 'Las secuencias de pictogramas no coinciden o están incompletas.';
        } else {
            $successMessage = 'Usuario estudiante (pictograma) listo para guardar en BD.';
        }
    } else {
        $textPass = $_POST['textPassword'] ?? '';
        $textPassRepeat = $_POST['textPasswordRepeat'] ?? '';

        if ($textPass === '' || $textPass !== $textPassRepeat) {
            $errorMessage = 'Las contraseñas no coinciden o están vacías.';
        } else {
            $successMessage = 'Usuario registrado en el formulario (pendiente de conexión con BD).';
        }
    }
}

// Inicializar Twig y renderizar la vista de registro de usuario
$twigLoader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('registro_usuario.twig', [
    'currentUser' => $currentUser,
    'pictogramList' => $pictogramList,
    'successMessage' => $successMessage,
    'errorMessage' => $errorMessage
]);