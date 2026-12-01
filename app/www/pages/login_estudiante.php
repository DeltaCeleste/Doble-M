<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

$userId = isset($_GET['id_usuario']) ? (int) $_GET['id_usuario'] : 0;

if ($userId <= 0) {
    header('Location: elige_clase.php');
    exit();
}

$student = getStudentProfileById($userId);
if (!$student) {
    header('Location: elige_clase.php');
    exit();
}

$studentPhoto = '';
if (!empty($student['foto_uri'])) {
    $studentPhoto = $student['foto_uri'];
} elseif (!empty($student['foto'])) {
    $studentPhoto = str_starts_with($student['foto'], 'data:image')
        ? $student['foto']
        : 'data:image/png;base64,' . $student['foto'];
}

$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('login_estudiante.twig', [
    'currentUser'  => $currentUser,
    'studentId'    => (int) $student['id_usuario'],
    'studentName'  => $student['nombre_usuario'],
    'studentPhoto' => $studentPhoto,
    'actionUrl'    => '../api/login.php',
    'homeUrl'      => 'elige_clase.php',
]);