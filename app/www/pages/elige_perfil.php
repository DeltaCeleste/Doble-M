<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';

$currentUser = cargarSesion();

$groupId = isset($_GET['id_grupo']) ? (int) $_GET['id_grupo'] : 0;
if ($groupId <= 0) {
    header('Location: elige_clase.php');
    exit();
}

$students = getStudentsByGroup($groupId) ?: [];

foreach ($students as &$student) {
    $prefs = getStudentPreferences((int) $student['id_usuario']);
    $student['formato_visual'] = $prefs['formato_visual'] ?? 'picto';
}
unset($student);

$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('elige_perfil.twig', [
    'currentUser' => $currentUser,
    'groupId'     => $groupId,
    'students'    => $students,
]);