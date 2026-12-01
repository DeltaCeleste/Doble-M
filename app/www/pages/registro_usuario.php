<?php
// Carga de dependencias para la gestión de sesión y motor de plantillas Twig
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../utils/functions.php';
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
    $iconFile = $_FILES['userPhoto'] ?? null;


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
            if ($iconFile && strlen($iconFile['tmp_name']) > 0) {
                $imageData = file_get_contents($iconFile['tmp_name']);        
                $result = insertUser($userName, $textPass, $userCategory, $imageData);
            } else{
                $result = insertUser($userName, $textPass, $userCategory);
            }

            if($result == 200){
                $errorMessage = 'El nombre de usuario ya esta en uso.';
            } else if ($result == 303){
                $errorMessage = 'La categoría seleccionada no es correcta';
            } else {
                $successMessage = 'Usuario registrado en el formulario.';
            }
        }
    }
}

$categories = array_diff(getAllCategories(), ['administrador']);
arsort($categories);
$formats = getAllFormats();

// Inicializar Twig y renderizar la vista de registro de usuario
$twigLoader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('registro_usuario.twig', [
    'categories' => $categories,
    'formats' => $formats,
    'currentUser' => $currentUser,
    'pictogramList' => $pictogramList,
    'successMessage' => $successMessage,
    'errorMessage' => $errorMessage
]);