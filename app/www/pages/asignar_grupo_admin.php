<?php
// Tarea A4.4 (SCRUM-136): Asignación consistente de usuarios activos a grupos (Administrador)
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

// Cargar sesión del usuario activo
$currentUser = cargarSesion();

// Aquí el equipo de Backend conectará las funciones reales de usuarios activos y grupos
$activeUsers     = [];
$existingGroups  = [];
$feedbackMessage = '';
$hasError        = false;

// Inicializar Twig y renderizar la vista
$twigLoader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
$twigEnv    = new \Twig\Environment($twigLoader);

echo $twigEnv->render('asignar_grupo_admin.twig', [
    'activeUsers'     => $activeUsers,
    'existingGroups'  => $existingGroups,
    'feedbackMessage' => $feedbackMessage,
    'hasError'        => $hasError
]);