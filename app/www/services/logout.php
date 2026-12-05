<?php
    require_once __DIR__ . '/../services/sesion_manager.php';
    cerrarSesion();
    header('Location: ../pages/elige_clase.php');
?>