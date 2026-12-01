<?php
// ~/Doble-M/app/www/BDbackup/seed.php

$host = 'database';
$db   = 'agenda';
$user = 'root';
$pass = getenv('MYSQL_ROOT_PASSWORD') ?: ($_ENV['MYSQL_ROOT_PASSWORD'] ?? '');

// Cambia a true si tu login usa password_verify(), déjalo en false si compara en texto plano ('1-2-3-4')
$usarPasswordHash = false;

// Imagen PNG 1x1 de respaldo por si falla la conexión o una palabra no devuelve resultados
$pictoRespaldo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

/**
 * Busca una palabra clave en la API oficial de ARASAAC (español)
 * y devuelve el binario del pictograma PNG (500x500).
 */
function obtenerPictogramaArasaac(string $palabraClave, ?string $respaldo = null): ?string
{
    static $cache = [];

    $claveNorm = mb_strtolower(trim($palabraClave));
    if (isset($cache[$claveNorm])) {
        return $cache[$claveNorm];
    }

    $urlBusqueda = "https://api.arasaac.org/api/pictograms/es/search/" . rawurlencode($claveNorm);
    $contexto = stream_context_create([
        "http" => [
            "method"  => "GET",
            "header"  => "User-Agent: AgendaEscolarSeeder/1.0\r\nAccept: application/json\r\n",
            "timeout" => 8,
        ],
        "ssl" => [
            "verify_peer"      => false,
            "verify_peer_name" => false,
        ],
    ]);

    $json = @file_get_contents($urlBusqueda, false, $contexto);
    if ($json !== false) {
        $resultados = json_decode($json, true);
        if (!empty($resultados) && isset($resultados[0]['_id'])) {
            $idPicto   = (int) $resultados[0]['_id'];
            $urlImagen = "https://static.arasaac.org/pictograms/{$idPicto}/{$idPicto}_500.png";
            $binario   = @file_get_contents($urlImagen, false, $contexto);

            if ($binario !== false && strlen($binario) > 100) {
                $cache[$claveNorm] = $binario;
                return $binario;
            }
        }
    }

    $cache[$claveNorm] = $respaldo;
    return $respaldo;
}

function formatearPassword(string $plana, bool $hashear): string
{
    return $hashear ? password_hash($plana, PASSWORD_DEFAULT) : $plana;
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=3306;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "1. Limpiando tablas de la base de datos 'agenda'...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $tablas = [
        'asignacion_actividad',
        'paso_actividad',
        'crea',
        'actividad',
        'configura',
        'preferencia',
        'pertenece',
        'asociado',
        'grupo',
        'usuario',
        'pictograma_login',
        'categoria_usr',
        'formato_visual',
    ];
    foreach ($tablas as $tabla) {
        $pdo->exec("TRUNCATE TABLE `$tabla`;");
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    echo "2. Insertando catálogos base...\n";
    $pdo->exec("
        INSERT INTO categoria_usr (tipo) VALUES
        ('administrador'),
        ('profesor'),
        ('familia'),
        ('estudiante');
    ");

    $pdo->exec("
        INSERT INTO formato_visual (tipo) VALUES
        ('pictograma'),
        ('texto'),
        ('mixto');
    ");

    echo "3. Descargando e insertando pictogramas de inicio de sesión (IDs 1 al 6)...\n";
    $pictogramasLogin = [
        ['id' => 1, 'nombre' => 'Sol',      'busqueda' => 'sol'],
        ['id' => 2, 'nombre' => 'Estrella', 'busqueda' => 'estrella'],
        ['id' => 3, 'nombre' => 'Manzana',  'busqueda' => 'manzana'],
        ['id' => 4, 'nombre' => 'Perro',    'busqueda' => 'perro'],
        ['id' => 5, 'nombre' => 'Casa',     'busqueda' => 'casa'],
        ['id' => 6, 'nombre' => 'Pelota',   'busqueda' => 'pelota'],
    ];

    $stmtLoginPicto = $pdo->prepare("
        INSERT INTO pictograma_login (id_pictograma, nombre, imagen)
        VALUES (:id, :nombre, :imagen)
    ");

    foreach ($pictogramasLogin as $p) {
        $binario = obtenerPictogramaArasaac($p['busqueda'], $pictoRespaldo);
        $stmtLoginPicto->bindValue(':id', $p['id'], PDO::PARAM_INT);
        $stmtLoginPicto->bindValue(':nombre', $p['nombre'], PDO::PARAM_STR);
        $stmtLoginPicto->bindValue(':imagen', $binario, PDO::PARAM_LOB);
        $stmtLoginPicto->execute();
        echo "   - [{$p['id']}] {$p['nombre']} guardado (" . strlen($binario) . " bytes)\n";
    }

    echo "4. Creando usuarios del centro (alumnos con secuencia de pictogramas)...\n";
    $stmtUsr = $pdo->prepare("
        INSERT INTO usuario (id_usuario, nombre_usuario, `contraseña`, categoria_usuario, estado_usuario, foto)
        VALUES (:id, :nombre, :pass, :cat, 1, :foto)
    ");

    $usuarios = [
        // Adultos: contraseña tradicional
        ['id' => 1, 'nombre' => 'admin_minerva',  'pass' => 'admin123', 'cat' => 'administrador', 'pictograma' => 'directora'],
        ['id' => 2, 'nombre' => 'profe_jorge',    'pass' => 'profe123', 'cat' => 'profesor',      'pictograma' => 'profesor'],
        ['id' => 3, 'nombre' => 'profe_angela',   'pass' => 'profe123', 'cat' => 'profesor',      'pictograma' => 'profesora'],
        ['id' => 4, 'nombre' => 'familia_garcia', 'pass' => 'fam123',   'cat' => 'familia',       'pictograma' => 'familia'],

        // Estudiantes: secuencia ordenada de IDs de pictograma_login (ej. 1-2-3-4)
        ['id' => 5, 'nombre' => 'daniel',         'pass' => '1-2-3-4',  'cat' => 'estudiante',    'pictograma' => 'niño'],
        ['id' => 6, 'nombre' => 'kirsten',        'pass' => '2-4-1-3',  'cat' => 'estudiante',    'pictograma' => 'niña'],
        ['id' => 7, 'nombre' => 'lucas',          'pass' => '3-1-5-2',  'cat' => 'estudiante',    'pictograma' => 'alumno'],
        ['id' => 8, 'nombre' => 'sofia',          'pass' => '4-6-2-1',  'cat' => 'estudiante',    'pictograma' => 'alumna'],
    ];

    foreach ($usuarios as $u) {
        $fotoBin = obtenerPictogramaArasaac($u['pictograma'], null);
        $passFinal = formatearPassword($u['pass'], $usarPasswordHash);

        $stmtUsr->bindValue(':id', $u['id'], PDO::PARAM_INT);
        $stmtUsr->bindValue(':nombre', $u['nombre'], PDO::PARAM_STR);
        $stmtUsr->bindValue(':pass', $passFinal, PDO::PARAM_STR);
        $stmtUsr->bindValue(':cat', $u['cat'], PDO::PARAM_STR);
        if ($fotoBin !== null) {
            $stmtUsr->bindValue(':foto', $fotoBin, PDO::PARAM_LOB);
        } else {
            $stmtUsr->bindValue(':foto', null, PDO::PARAM_NULL);
        }
        $stmtUsr->execute();
        echo "   - Usuario '{$u['nombre']}' ({$u['cat']}) -> clave: {$u['pass']}\n";
    }

    // Asociar alumnos con familias y profesores tutores
    $pdo->exec("
        INSERT INTO asociado (id_estudiante, id_responsable) VALUES
        (5, 4), (5, 2),
        (6, 2),
        (7, 3),
        (8, 3);
    ");

    echo "5. Creando aulas/grupos y preferencias de accesibilidad...\n";
    $stmtGrupo = $pdo->prepare("
        INSERT INTO grupo (id_grupo, nombre_grupo, imagen)
        VALUES (:id, :nombre, :imagen)
    ");
    $grupos = [
        ['id' => 1, 'nombre' => 'Aula 1 - Primaria Adaptada',       'pictograma' => 'aula'],
        ['id' => 2, 'nombre' => 'Aula 2 - Transición Vida Adulta', 'pictograma' => 'colegio'],
    ];
    foreach ($grupos as $g) {
        $imgGrupoBin = obtenerPictogramaArasaac($g['pictograma'], null);
        $stmtGrupo->bindValue(':id', $g['id'], PDO::PARAM_INT);
        $stmtGrupo->bindValue(':nombre', $g['nombre'], PDO::PARAM_STR);
        if ($imgGrupoBin !== null) {
            $stmtGrupo->bindValue(':imagen', $imgGrupoBin, PDO::PARAM_LOB);
        } else {
            $stmtGrupo->bindValue(':imagen', null, PDO::PARAM_NULL);
        }
        $stmtGrupo->execute();
    }

    $pdo->exec("
        INSERT INTO pertenece (id_usuario, id_grupo) VALUES
        (2, 1), (5, 1), (6, 1),
        (3, 2), (7, 2), (8, 2);
    ");

    $pdo->exec("
        INSERT INTO preferencia (id_preferencia, formato_visual, permite_vista_semanal, permitir_tiempo, paleta_color) VALUES
        (1, 'pictograma', 0, 0, 1),
        (2, 'mixto',      1, 1, 2),
        (3, 'texto',      1, 1, 1);
    ");

    $pdo->exec("
        INSERT INTO configura (id_usuario, id_preferencia) VALUES
        (5, 1),
        (6, 2),
        (7, 2),
        (8, 3);
    ");

    echo "6. Descargando pictogramas y creando las 22 actividades/pasos en Lectura Fácil...\n";
    $stmtAct = $pdo->prepare("
        INSERT INTO actividad (id_actividad, nombre_actividad, descripcion, img)
        VALUES (:id, :nombre, :desc, :img)
    ");

    $actividades = [
        // --- TAREA 1: LLEGADA AL COLEGIO (4 pasos) ---
        ['id' => 1,  'nombre' => 'Llegar a clase',              'desc' => 'Rutina de entrada por la mañana.',                    'pictograma' => 'colegio'],
        ['id' => 2,  'nombre' => 'Quitar el abrigo',            'desc' => 'Quitar la chaqueta o abrigo.',                        'pictograma' => 'abrigo'],
        ['id' => 3,  'nombre' => 'Colgar mochila y abrigo',     'desc' => 'Poner todo en mi percha con mi foto.',                'pictograma' => 'mochila'],
        ['id' => 4,  'nombre' => 'Sacar la agenda',             'desc' => 'Dejar la agenda encima de mi mesa.',                  'pictograma' => 'agenda'],
        ['id' => 5,  'nombre' => 'Sentarse en la asamblea',     'desc' => 'Ir a la alfombra y saludar a los compañeros.',        'pictograma' => 'asamblea'],

        // --- TAREA 2: LAVARSE LAS MANOS ANTES DE COMER (4 pasos) ---
        ['id' => 6,  'nombre' => 'Lavar las manos',             'desc' => 'Higiene antes del almuerzo o comedor.',               'pictograma' => 'lavar las manos'],
        ['id' => 7,  'nombre' => 'Abrir el grifo y mojar',      'desc' => 'Mojar las dos manos con agua.',                       'pictograma' => 'grifo'],
        ['id' => 8,  'nombre' => 'Poner jabón y frotar',        'desc' => 'Frotar las palmas y los dedos con jabón.',            'pictograma' => 'jabón'],
        ['id' => 9,  'nombre' => 'Aclarar y cerrar el grifo',   'desc' => 'Quitar todo el jabón y cerrar bien el agua.',         'pictograma' => 'agua'],
        ['id' => 10, 'nombre' => 'Secar las manos',             'desc' => 'Secar con la toalla o papel y tirarlo a la papelera.','pictograma' => 'secar las manos'],

        // --- TAREA 3: ALMUERZO EN EL AULA (3 pasos) ---
        ['id' => 11, 'nombre' => 'Tomar el almuerzo',           'desc' => 'Desayuno de media mañana.',                           'pictograma' => 'almuerzo'],
        ['id' => 12, 'nombre' => 'Coger mi bolsa de almuerzo',  'desc' => 'Sacar el bocadillo o la fruta de la mochila.',        'pictograma' => 'bocadillo'],
        ['id' => 13, 'nombre' => 'Comer sentado en mi sitio',   'desc' => 'Comer despacio sentado en la silla.',                 'pictograma' => 'comer'],
        ['id' => 14, 'nombre' => 'Tirar los restos y limpiar',  'desc' => 'Tirar los papeles a la basura y guardar la botella.', 'pictograma' => 'papelera'],

        // --- TAREA 4: TALLER DE TRABAJO EN MESA (3 pasos) ---
        ['id' => 15, 'nombre' => 'Hacer ficha de trabajo',      'desc' => 'Actividad individual en mesa.',                       'pictograma' => 'trabajar'],
        ['id' => 16, 'nombre' => 'Preparar estuche y lápiz',    'desc' => 'Sacar el lápiz y la goma encima de la mesa.',         'pictograma' => 'estuche'],
        ['id' => 17, 'nombre' => 'Hacer la ficha con atención', 'desc' => 'Seguir las indicaciones del profesor.',               'pictograma' => 'escribir'],
        ['id' => 18, 'nombre' => 'Guardar material en estuche', 'desc' => 'Recoger los lápices cuando termine.',                 'pictograma' => 'guardar'],

        // --- TAREA 5: PREPARAR MOCHILA PARA CASA (3 pasos) ---
        ['id' => 19, 'nombre' => 'Preparar mochila para casa',  'desc' => 'Rutina de salida del colegio.',                       'pictograma' => 'mochila'],
        ['id' => 20, 'nombre' => 'Guardar agenda y estuche',    'desc' => 'Meter la agenda y el estuche dentro de la mochila.',  'pictograma' => 'guardar'],
        ['id' => 21, 'nombre' => 'Coger abrigo y botella',      'desc' => 'Comprobar que no queda nada en la percha.',           'pictograma' => 'chaqueta'],
        ['id' => 22, 'nombre' => 'Hacer fila en la puerta',     'desc' => 'Esperar en fila tranquilo para salir.',               'pictograma' => 'fila'],
    ];

    foreach ($actividades as $a) {
        $imgBin = obtenerPictogramaArasaac($a['pictograma'], $pictoRespaldo);
        $stmtAct->bindValue(':id', $a['id'], PDO::PARAM_INT);
        $stmtAct->bindValue(':nombre', $a['nombre'], PDO::PARAM_STR);
        $stmtAct->bindValue(':desc', $a['desc'], PDO::PARAM_STR);
        if ($imgBin !== null) {
            $stmtAct->bindValue(':img', $imgBin, PDO::PARAM_LOB);
        } else {
            $stmtAct->bindValue(':img', null, PDO::PARAM_NULL);
        }
        $stmtAct->execute();
        echo "   - [{$a['id']}] {$a['nombre']} -> pictograma '{$a['pictograma']}' (" . strlen((string)$imgBin) . " bytes)\n";
    }

    // Registrar creador de cada actividad
    $pdo->exec("
        INSERT INTO crea (id_creador, id_actividad) VALUES
        (2, 1), (2, 2), (2, 3), (2, 4), (2, 5),
        (2, 6), (2, 7), (2, 8), (2, 9), (2, 10),
        (2, 11), (2, 12), (2, 13), (2, 14),
        (3, 15), (3, 16), (3, 17), (3, 18),
        (3, 19), (3, 20), (3, 21), (3, 22);
    ");

    echo "7. Enlazando pasos ordenados (paso_actividad)...\n";
    $pdo->exec("
        INSERT INTO paso_actividad (id_padre, num_paso, id_paso) VALUES
        -- Llegar a clase
        (1, 1, 2), (1, 2, 3), (1, 3, 4), (1, 4, 5),
        -- Lavar las manos
        (6, 1, 7), (6, 2, 8), (6, 3, 9), (6, 4, 10),
        -- Tomar el almuerzo
        (11, 1, 12), (11, 2, 13), (11, 3, 14),
        -- Hacer ficha de trabajo
        (15, 1, 16), (15, 2, 17), (15, 3, 18),
        -- Preparar mochila para casa
        (19, 1, 20), (19, 2, 21), (19, 3, 22);
    ");

    echo "8. Asignando horarios de hoy y mañana a los alumnos...\n";
    $hoy    = date('Y-m-d');
    $manana = date('Y-m-d', strtotime('+1 day'));

    $stmtAsig = $pdo->prepare("
        INSERT INTO asignacion_actividad (id_usuario, id_actividad, fecha, hora_inicio, hora_fin, completada, principal)
        VALUES (:usr, :act, :fecha, :ini, :fin, :comp, :prin)
    ");

    $jornadaBase = [
        // 09:00 Llegar a clase (completada)
        ['act' => 1,  'ini' => '09:00:00', 'fin' => '09:30:00', 'comp' => 1, 'prin' => 1],
        ['act' => 2,  'ini' => '09:00:00', 'fin' => '09:05:00', 'comp' => 1, 'prin' => 0],
        ['act' => 3,  'ini' => '09:05:00', 'fin' => '09:10:00', 'comp' => 1, 'prin' => 0],
        ['act' => 4,  'ini' => '09:10:00', 'fin' => '09:15:00', 'comp' => 1, 'prin' => 0],
        ['act' => 5,  'ini' => '09:15:00', 'fin' => '09:30:00', 'comp' => 1, 'prin' => 0],

        // 10:00 Hacer ficha de trabajo (en curso: paso 1 hecho, pasos 2 y 3 pendientes)
        ['act' => 15, 'ini' => '10:00:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 16, 'ini' => '10:00:00', 'fin' => '10:05:00', 'comp' => 1, 'prin' => 0],
        ['act' => 17, 'ini' => '10:05:00', 'fin' => '10:40:00', 'comp' => 0, 'prin' => 0],
        ['act' => 18, 'ini' => '10:40:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],

        // 10:45 Lavar las manos (pendiente)
        ['act' => 6,  'ini' => '10:45:00', 'fin' => '11:00:00', 'comp' => 0, 'prin' => 1],
        ['act' => 7,  'ini' => '10:45:00', 'fin' => '10:48:00', 'comp' => 0, 'prin' => 0],
        ['act' => 8,  'ini' => '10:48:00', 'fin' => '10:52:00', 'comp' => 0, 'prin' => 0],
        ['act' => 9,  'ini' => '10:52:00', 'fin' => '10:56:00', 'comp' => 0, 'prin' => 0],
        ['act' => 10, 'ini' => '10:56:00', 'fin' => '11:00:00', 'comp' => 0, 'prin' => 0],

        // 11:00 Tomar el almuerzo (pendiente)
        ['act' => 11, 'ini' => '11:00:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 12, 'ini' => '11:00:00', 'fin' => '11:05:00', 'comp' => 0, 'prin' => 0],
        ['act' => 13, 'ini' => '11:05:00', 'fin' => '11:25:00', 'comp' => 0, 'prin' => 0],
        ['act' => 14, 'ini' => '11:25:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],

        // 13:45 Preparar mochila para casa (pendiente)
        ['act' => 19, 'ini' => '13:45:00', 'fin' => '14:00:00', 'comp' => 0, 'prin' => 1],
        ['act' => 20, 'ini' => '13:45:00', 'fin' => '13:50:00', 'comp' => 0, 'prin' => 0],
        ['act' => 21, 'ini' => '13:50:00', 'fin' => '13:55:00', 'comp' => 0, 'prin' => 0],
        ['act' => 22, 'ini' => '13:55:00', 'fin' => '14:00:00', 'comp' => 0, 'prin' => 0],
    ];

    $planAlumnos = [
        ['usr' => 5, 'fecha' => $hoy,    'mantenerProgreso' => true],
        ['usr' => 6, 'fecha' => $hoy,    'mantenerProgreso' => true],
        ['usr' => 7, 'fecha' => $manana, 'mantenerProgreso' => false],
        ['usr' => 8, 'fecha' => $manana, 'mantenerProgreso' => false],
    ];

    foreach ($planAlumnos as $plan) {
        foreach ($jornadaBase as $item) {
            $stmtAsig->execute([
                'usr'   => $plan['usr'],
                'act'   => $item['act'],
                'fecha' => $plan['fecha'],
                'ini'   => $item['ini'],
                'fin'   => $item['fin'],
                'comp'  => $plan['mantenerProgreso'] ? $item['comp'] : 0,
                'prin'  => $item['prin'],
            ]);
        }
    }

    echo "\nOK: Base de datos 'agenda' sembrada.\n";
    echo "Claves de acceso de prueba:\n";
    echo " - daniel  -> 1-2-3-4 (Sol - Estrella - Manzana - Perro)\n";
    echo " - kirsten -> 2-4-1-3 (Estrella - Perro - Sol - Manzana)\n";
    echo " - lucas   -> 3-1-5-2 (Manzana - Sol - Casa - Estrella)\n";
    echo " - sofia   -> 4-6-2-1 (Perro - Pelota - Estrella - Sol)\n";

} catch (PDOException $e) {
    echo "ERROR SQL: " . $e->getMessage() . "\n";
}