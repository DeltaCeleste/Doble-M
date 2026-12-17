<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';
require_once dirname(__DIR__) . '/utils/functions.php';
cerrarSesion();

$currentUser = cargarSesion();
$groups      = getAllGroups() ?: [];

$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('elige_clase.twig', [
    'currentUser'  => $currentUser,
    'groups'       => $groups,
    'textLoginUrl' => 'login_adultos.php',
    'url_inicio' => 'elige_clase.php'
]);