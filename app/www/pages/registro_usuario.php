<?php
require_once __DIR__ . '/../services/sesion_manager.php';
require_once __DIR__ . '/../utils/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

$currentUser = cargarSesion();

if (!isset($currentUser['rol']) or $currentUser['rol'] !== 'administrador') {
    header('Location: elige_clase.php');
    exit();
}

$pictogramList  = getLoginPictograms();
$successMessage = null;
$errorMessage   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName     = trim((string) ($_POST['userName'] ?? ''));
    $userCategory = (string) ($_POST['userCategory'] ?? '');
    $passwordType = (string) ($_POST['passwordType'] ?? 'texto');
    $iconFile     = $_FILES['userPhoto'] ?? null;

    $finalPassword = null;

    if ($userName === '' or $userCategory === '') {
        $errorMessage = 'Por favor, rellena el nombre y la categoría.';
    } elseif ($userCategory === 'estudiante' and $passwordType === 'pictograma') {
        $pictogramPass       = trim((string) ($_POST['pictogramPassword'] ?? ''));
        $pictogramPassRepeat = trim((string) ($_POST['pictogramPasswordRepeat'] ?? ''));

        if ($pictogramPass === '' or $pictogramPass !== $pictogramPassRepeat) {
            $errorMessage = 'Los pictogramas seleccionados no coinciden o están vacíos.';
        } else {
            $finalPassword = $pictogramPass;
        }
    } else {
        $textPass       = (string) ($_POST['textPassword'] ?? '');
        $textPassRepeat = (string) ($_POST['textPasswordRepeat'] ?? '');

        if ($textPass === '' or $textPass !== $textPassRepeat) {
            $errorMessage = 'Las contraseñas no coinciden o están vacías.';
        } else {
            $finalPassword = $textPass;
        }
    }

    if ($errorMessage === null and $finalPassword !== null) {
        $imageData = null;

        if ($iconFile and $iconFile['error'] === UPLOAD_ERR_OK and is_uploaded_file($iconFile['tmp_name'])) {
            $imageData = file_get_contents($iconFile['tmp_name']);
        } elseif ($iconFile and $iconFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $errorMessage = 'Error al subir la fotografía del usuario.';
        }

        if ($errorMessage === null) {
            $created = false;

            switch ($userCategory) {
                case 'estudiante':
                    $created = ($imageData !== null)
                        ? insertStudent($userName, $finalPassword, $passwordType, $imageData)
                        : insertStudent($userName, $finalPassword, $passwordType);
                    break;

                case 'profesor':
                    $created = ($imageData !== null)
                        ? insertTeacher($userName, $finalPassword, $imageData)
                        : insertTeacher($userName, $finalPassword);
                    break;

                case 'familia':
                    $created = ($imageData !== null)
                        ? insertFamily($userName, $finalPassword, $imageData)
                        : insertFamily($userName, $finalPassword);
                    break;

                default:
                    $errorMessage = 'La categoría seleccionada no es correcta.';
                    break;
            }

            if ($errorMessage === null) {
                if ($created === 0) {
                    $successMessage = 'Usuario registrado correctamente.';
                } else if ($created === 200){
                    $errorMessage = 'El nombre de usuario ya está en uso.';
                } else if ($created === 303){
                    $errorMessage = 'La categoría no existe en la base de datos.';
                }
            }
        }
    }
}

$categories = array_diff(getAllCategories() ?: [], ['administrador']);
arsort($categories);
$formats = getAllFormats();

$twigLoader      = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twigEnvironment = new \Twig\Environment($twigLoader);

echo $twigEnvironment->render('registro_usuario.twig', [
    'categories'     => $categories,
    'formats'        => $formats,
    'currentUser'    => $currentUser,
    'pictogramList'  => $pictogramList,
    'successMessage' => $successMessage,
    'errorMessage'   => $errorMessage,
]);