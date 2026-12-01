<?php
// Configuración de cabeceras para respuesta JSON y control de método HTTP
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once __DIR__ . "/../utils/functions.php";

// Obtener credenciales del cuerpo JSON enviado desde el frontend
$requestData = json_decode(file_get_contents("php://input"), true) ?? [];

$username = $requestData['nombre_usuario'] ?? $requestData['username'] ?? $_POST['nombre_usuario'] ?? '';
$password = $requestData['contrasena']     ?? $requestData['password'] ?? $_POST['contrasena']     ?? '';

// Delegar toda la lógica de autenticación y validación a functions.php
echo json_encode(loginUser($username, $password));