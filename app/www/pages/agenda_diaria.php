<?php
// Gestión de sesión y consulta de agenda diaria (Estudiante y Familia - Tareas F5.1, F5.3, F5.4)
require_once dirname(__DIR__) . '/services/sesion_manager.php';
$usuario = cargarSesion();

if ($usuario['id'] != 0 && ($usuario['rol'] == 'estudiante' || $usuario['rol'] == 'familia')) {
    require_once dirname(__DIR__) . '/utils/functions.php';

    // Fecha seleccionada para consultar actividades (por defecto hoy)
    $selectedDate = $_GET['fecha'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
        $selectedDate = date('Y-m-d');
    }

    // Si es familia, obtener el ID del hijo seleccionado; si es estudiante, su propio ID
    if ($usuario['rol'] === 'familia') {
        $studentId = isset($_GET['id_estudiante']) ? (int) $_GET['id_estudiante'] : (int) ($usuario['id_estudiante'] ?? 0);
    } else {
        $studentId = (int) $usuario['id'];
    }

    $fotoEstudiante   = '';
    $nombreEstudiante = '';
    $formatoVisual    = 'texto';
    $actividades      = [];

    if ($studentId > 0) {
        $perfil = getStudentProfileById($studentId);

        $nombreEstudiante = (string) ($perfil['nombre_usuario'] ?? '');
        if (!empty($perfil['foto'])) {
            $fotoEstudiante = $perfil['foto'];
        }

        if (!empty($perfil['preferencias']['formato_visual'])) {
            $formatoVisual = (string) $perfil['preferencias']['formato_visual'];
        }

        // Consultar actividades programadas para el estudiante en la fecha indicada
        $filas = getStudentActivitiesDetailsByDate($studentId, $selectedDate);
        foreach ($filas as $index => $fila) {
            $actividades[] = [
                'id'     => (int) $fila['id'],
                'hora'   => substr((string) $fila['hora_inicio'], 0, 5),
                'nombre' => (string) $fila['nombre_actividad'],
                'img'    => $fila['img'],
                'activa' => ($index === 0),
                'url'    => 'detalles_tarea.php?id_padre=' . (int) $fila['id'] . '&paso=1&fecha=' . urlencode((string) $fila['fecha']) . ($usuario['rol'] === 'familia' ? '&id_estudiante=' . $studentId : ''),
            ];
        }
    }

    // Calcular fechas anterior y siguiente para la navegación entre días (Tarea F5.3)
    $timestamp       = strtotime($selectedDate);
    $previousDate    = date('Y-m-d', strtotime('-1 day', $timestamp));
    $nextDate        = date('Y-m-d', strtotime('+1 day', $timestamp));
    $studentQueryStr = ($usuario['rol'] === 'familia' && $studentId > 0) ? '&id_estudiante=' . $studentId : '';

    $dias  = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $fechaTextoPlano = $timestamp
        ? $dias[(int) date('w', $timestamp)] . ', ' . date('j', $timestamp) . ' de ' . $meses[(int) date('n', $timestamp) - 1]
        : $selectedDate;

    $datosAgendaDiaria = [
        'logo_url'           => '',
        'foto_estudiante'    => $fotoEstudiante,
        'nombre_estudiante'  => $nombreEstudiante,
        'fecha'              => '📅 ' . $fechaTextoPlano,
        'fecha_accesible'    => $fechaTextoPlano,
        'formato_visual'     => $formatoVisual,
        'icono_inferior_url' => '',
        'actividades'        => $actividades,
        'userRole'           => $usuario['rol'],
        'selectedDate'       => $selectedDate,
        'previousDateUrl'    => 'agenda_diaria.php?fecha=' . urlencode($previousDate) . $studentQueryStr,
        'nextDateUrl'        => 'agenda_diaria.php?fecha=' . urlencode($nextDate) . $studentQueryStr,
        'studentId'          => $studentId,
    ];

    require_once dirname(__DIR__) . '/vendor/autoload.php';

    $loader = new \Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/templates');
    $twig   = new \Twig\Environment($loader);

    echo $twig->render('agenda_diaria.twig', $datosAgendaDiaria);
} else {
    header("Location: ../test.php"); // Cambiése por index.php cuando se implemente
    exit;
}