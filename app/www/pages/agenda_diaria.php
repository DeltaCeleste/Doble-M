<?php
    //Gestión de sesión
    require_once dirname(__DIR__) . '/services/sesion_manager.php';
    $usuario = cargarSesion();
    $usuario['id'] = 1;
    $usuario['rol'] = 'estudiante';
    // PRUEBA LOCAL: simular inicio de sesión como Familia
    //$usuario['id'] = 3;
    //$usuario['nombre'] = 'Familia';
    //$usuario['rol'] = 'familia';

    if($usuario['id'] != 0 && ($usuario['rol'] == 'estudiante' || $usuario['rol'] == 'familia')){
        require_once dirname(__DIR__) . '/utils/functions.php';

        // === Determinar el ID del estudiante según el rol ===
        $childrenData = [];
        $selectedChildId = 0;

    if ($usuario['rol'] == 'familia') {
    // Obtener los hijos asociados al familiar
    $children = getStudentsByResponsible($usuario['id']);

    // Obtener los identificadores de los hijos disponibles
    $idsHijosDisponibles = [];
    foreach ($children as $child) {
        $idsHijosDisponibles[] = (int) $child['id_usuario'];
    }

    // Recoger el hijo seleccionado
    $selectedChildId = isset($_GET['id_hijo'])
        ? (int) $_GET['id_hijo']
        : 0;

    // Si no se ha seleccionado ninguno, elegir el primero
    if ($selectedChildId === 0 && !empty($idsHijosDisponibles)) {
        $selectedChildId = $idsHijosDisponibles[0];
    }

    // Comprobar que el hijo pertenece a la familia
    if (!in_array($selectedChildId, $idsHijosDisponibles, true)) {
        $selectedChildId = !empty($idsHijosDisponibles)
            ? $idsHijosDisponibles[0]
            : 0;
    }

    // Guardar el hijo seleccionado en sesión
    $_SESSION['id_estudiante_seleccionado'] = $selectedChildId;

    $idEstudiante = $selectedChildId;

    // Preparar los datos para el selector de la plantilla
    foreach ($children as $child) {
        $childrenData[] = [
            'id' => (int) $child['id_usuario'],
            'nombre' => $child['nombre_usuario'],
            'foto_uri' => construirDataUriImagen($child['foto'] ?? null),
        ];
    }
        } else {
            // Estudiante: su propio ID
            $idEstudiante = $usuario['id'];
        }

        // === Código común: cargar perfil, actividades y fecha ===
        $fechaConsulta = $_GET['fecha'] ?? date('Y-m-d');
        //$fechaConsulta = "2026-11-18"; // fecha de ejemplo

        $fotoEstudiante = '';
        $nombreEstudiante = '';
        $formatoVisual = 'texto';
        $actividades = [];

        if ($idEstudiante > 0) {
            $perfil = getStudentProfileById($idEstudiante);

            $nombreEstudiante = (string) ($perfil['nombre_usuario'] ?? '');
            if(!empty($perfil['foto'])) $fotoEstudiante = $perfil['foto'];
            else echo "Tienes que buscar una por defecto";

            if (!empty($perfil['preferencias']['formato_visual'])) {
                $formatoVisual = (string) $perfil['preferencias']['formato_visual'];
            }

            $filas = getStudentActivitiesDetailsByDate($idEstudiante, $fechaConsulta);
            foreach ($filas as $index => $fila) {
                $actividades[] = [
                    'id' => (int) $fila['id'],
                    'hora' => substr((string) $fila['hora_inicio'], 0, 5),
                    'nombre' => (string) $fila['nombre_actividad'],
                    'img' => $fila['img'],
                    'activa' => ($index === 0),
                    'url' => 'detalles_tarea.php?id_padre=' . (int) $fila['id'] . '&paso=1&fecha=' . urlencode((string) $fila['fecha']) . ($usuario['rol'] === 'familia' ? '&id_estudiante=' . $idEstudiante : ''),
                ];
            }
        }

        if (empty($actividades)) {
            $actividades = [
                [
                    'id' => 1,
                    'hora' => '09:30',
                    'nombre' => 'No hay tareas',
                    'img' => '',
                    'activa' => true,
                    'url' => '#tarea-1',
                ],
            ];
        }

        $timestamp = strtotime($fechaConsulta);
        $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $fechaTextoPlano = $timestamp
            ? $dias[(int) date('w', $timestamp)] . ', ' . date('j', $timestamp) . ' de ' . $meses[(int) date('n', $timestamp) - 1]
            : $fechaConsulta;

        // === Preparar datos para el template ===
        $datosAgendaDiaria = [
            'logo_url' => '',
            'foto_estudiante' => $fotoEstudiante,
            'nombre_estudiante' => $nombreEstudiante,
            'fecha' => '📅 ' . $fechaTextoPlano,
            'fecha_accesible' => $fechaTextoPlano,
            'formato_visual' => $formatoVisual,
            'icono_inferior_url' => '',
            'actividades' => $actividades,
            // Datos extra para familia (HU-F2)
            'rol' => $usuario['rol'],
            'children' => $childrenData,
            'selectedChildId' => $selectedChildId,
        ];

        require_once dirname(__DIR__) . '/vendor/autoload.php';

        $loader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
        $twig = new \Twig\Environment($loader);

        echo $twig->render('agenda_diaria.twig', $datosAgendaDiaria);

    }
    else{
        header("Location: ../test.php"); // Cambiése por index.php cuando se implemente
    }

    
?>