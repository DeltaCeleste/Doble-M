<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/sesion_manager.php';

$currentUser = cargarSesion();


$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates'));

echo $twig->render('login_adultos.twig', [
    'currentUser'     => $currentUser,
    'actionUrl'       => '../api/login.php',
    'homeUrl'         => 'elige_clase.php'
]);