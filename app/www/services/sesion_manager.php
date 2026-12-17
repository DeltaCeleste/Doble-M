<?php
    function crearSesionAnonima() {
        return [
            'id'           => 0,
            'nombre'       => '',
            'rol'          => 'anonimo',
            'paleta_color' => 'azul'
        ];
    }

    function cargarSesion() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['anonimo']) && $_SESSION['anonimo'] === false) {
            if (!isset($_SESSION['paleta_color'])) {
                $paletaColor = 'azul';
                if (($_SESSION['rol'] ?? '') === 'estudiante') {
                    require_once dirname(__DIR__) . '/utils/functions.php';
                    $prefs = getStudentPreferences((int)$_SESSION['id']);
                    if (!empty($prefs['paleta_color'])) {
                        $paletaColor = (string)$prefs['paleta_color'];
                    }
                }
                $_SESSION['paleta_color'] = $paletaColor;
            }

            return [
                'id'           => (int)$_SESSION['id'],
                'nombre'       => $_SESSION['nombre'],
                'rol'          => $_SESSION['rol'],
                'paleta_color' => $_SESSION['paleta_color']
            ];
        }

        $_SESSION['anonimo'] = true;
        return crearSesionAnonima();
    }

    function iniciarSesionUsuario($user) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_regenerate_id(true);

        $paletaColor = 'azul';
        if (($user['categoria_usuario'] ?? '') === 'estudiante') {
            require_once dirname(__DIR__) . '/utils/functions.php';
            $prefs = getStudentPreferences((int)$user['id_usuario']);
            if (!empty($prefs['paleta_color'])) {
                $paletaColor = (string)$prefs['paleta_color'];
            }
        }

        $_SESSION['anonimo']      = false;
        $_SESSION['id']           = (int)$user['id_usuario'];
        $_SESSION['nombre']       = $user['nombre_usuario'];
        $_SESSION['rol']          = $user['categoria_usuario'];
        $_SESSION['paleta_color'] = $paletaColor;

        return [
            'id'           => $_SESSION['id'],
            'nombre'       => $_SESSION['nombre'],
            'rol'          => $_SESSION['rol'],
            'paleta_color' => $_SESSION['paleta_color']
        ];
    }

    function cerrarSesion() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
    }
?>