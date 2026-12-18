<?php
// ~/Doble-M/app/www/BDbackup/seed.php
// Seed adaptado al CEE Purísima Concepción (Fundación Purísima Concepción - Granada)
// Enfoque principal: Alumnado de etapas mayores (EBO Avanzado y PTVAL, 14-20 años)

$host = 'database';
$db   = 'agenda';
$user = 'root';
$pass = getenv('MYSQL_ROOT_PASSWORD') ?: ($_ENV['MYSQL_ROOT_PASSWORD'] ?? '');

// Imagen PNG 1x1 de respaldo por si falla la conexión o una búsqueda en ARASAAC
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
            "header"  => "User-Agent: AgendaPurisimaConcepcion/2.0\r\nAccept: application/json\r\n",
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

/**
 * Formatea la contraseña según el tipo:
 * - 'pictograma': array JSON con un password_hash() por cada ID (ej. ["$2y$...", "$2y$..."])
 * - 'texto': password_hash() estándar de la cadena completa
 */
function formatearPassword(string $plana, string $tipo = 'texto'): string
{
    if ($tipo === 'pictograma') {
        $partes = array_values(array_filter(explode('-', trim($plana)), fn($v) => $v !== ''));
        $hashes = array_map(fn($p) => password_hash($p, PASSWORD_DEFAULT), $partes);
        return json_encode($hashes);
    }

    return password_hash($plana, PASSWORD_DEFAULT);
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=3306;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "0. Verificando estructura de columnas necesarias...\n";
    $pdo->exec("ALTER TABLE usuario MODIFY COLUMN `contraseña` TEXT NOT NULL;");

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
        ('texto');
    ");

    echo "3. Descargando e insertando 8 pictogramas de inicio de sesión...\n";
    $pictogramasLogin = [
        ['id' => 1, 'nombre' => 'Sol',        'busqueda' => 'sol'],
        ['id' => 2, 'nombre' => 'Estrella',   'busqueda' => 'estrella'],
        ['id' => 3, 'nombre' => 'Llave',      'busqueda' => 'llave'],
        ['id' => 4, 'nombre' => 'Mochila',    'busqueda' => 'mochila'],
        ['id' => 5, 'nombre' => 'Casa',       'busqueda' => 'casa'],
        ['id' => 6, 'nombre' => 'Balón',      'busqueda' => 'balón'],
        ['id' => 7, 'nombre' => 'Autobús',    'busqueda' => 'autobús'],
        ['id' => 8, 'nombre' => 'Ordenador',  'busqueda' => 'ordenador'],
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
        echo "   - [{$p['id']}] {$p['nombre']} (" . strlen($binario) . " bytes)\n";
    }

    echo "4. Creando comunidad educativa CEE Purísima Concepción (14 usuarios)...\n";
    $stmtUsr = $pdo->prepare("
        INSERT INTO usuario (id_usuario, nombre_usuario, `contraseña`, categoria_usuario, estado_usuario, foto)
        VALUES (:id, :nombre, :pass, :cat, :estado, :foto)
    ");

    $usuarios = [
        // --- DIRECCIÓN Y EQUIPO DOCENTE / TÉCNICO ---
        ['id' => 1,  'nombre' => 'direccion_purisima', 'pass' => 'admin123', 'tipo_pass' => 'texto',      'cat' => 'administrador', 'estado' => 1, 'pictograma' => 'directora'],
        ['id' => 2,  'nombre' => 'tutor_jorge',        'pass' => 'profe123', 'tipo_pass' => 'texto',      'cat' => 'profesor',      'estado' => 1, 'pictograma' => 'profesor'],
        ['id' => 3,  'nombre' => 'tutora_angela',      'pass' => 'profe123', 'tipo_pass' => 'texto',      'cat' => 'profesor',      'estado' => 1, 'pictograma' => 'profesora'],
        ['id' => 4,  'nombre' => 'maestro_carlos',     'pass' => 'profe123', 'tipo_pass' => 'texto',      'cat' => 'profesor',      'estado' => 1, 'pictograma' => 'maestro'],

        // --- FAMILIAS ---
        ['id' => 5,  'nombre' => 'familia_garcia',     'pass' => 'fam123',   'tipo_pass' => 'texto',      'cat' => 'familia',       'estado' => 1, 'pictograma' => 'familia'],
        ['id' => 6,  'nombre' => 'familia_lopez',      'pass' => 'fam123',   'tipo_pass' => 'texto',      'cat' => 'familia',       'estado' => 1, 'pictograma' => 'madre'],
        ['id' => 7,  'nombre' => 'familia_martinez',   'pass' => 'fam123',   'tipo_pass' => 'texto',      'cat' => 'familia',       'estado' => 1, 'pictograma' => 'padre'],

        // --- JÓVENES Y ESTUDIANTES DE ETAPAS SUPERIORES (14-20 años) ---
        ['id' => 8,  'nombre' => 'daniel',             'pass' => '1-2',      'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'chico'],
        ['id' => 9,  'nombre' => 'kirsten',            'pass' => '2-5',      'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'chica'],
        ['id' => 10, 'nombre' => 'lucas',              'pass' => '3-4-5',    'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'joven'],
        ['id' => 11, 'nombre' => 'sofia',              'pass' => '4-6-2',    'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'alumna'],
        ['id' => 12, 'nombre' => 'mateo',              'pass' => '7-8-3-5',  'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'estudiante'],
        ['id' => 13, 'nombre' => 'valeria',            'pass' => '8-1-4-6',  'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'joven'],
        ['id' => 14, 'nombre' => 'clara',            'pass' => '1234',  'tipo_pass' => 'texto', 'cat' => 'estudiante',    'estado' => 1, 'pictograma' => 'alumna'],


        // --- CUENTA INACTIVA (para verificar bloqueo de acceso de alumnos dados de baja) ---
        ['id' => 15, 'nombre' => 'alumno_egresado',    'pass' => '1-1',      'tipo_pass' => 'pictograma', 'cat' => 'estudiante',    'estado' => 0, 'pictograma' => 'chico'],
    ];

    foreach ($usuarios as $u) {
        $fotoBin   = obtenerPictogramaArasaac($u['pictograma'], null);
        $passFinal = formatearPassword($u['pass'], $u['tipo_pass']);

        $stmtUsr->bindValue(':id', $u['id'], PDO::PARAM_INT);
        $stmtUsr->bindValue(':nombre', $u['nombre'], PDO::PARAM_STR);
        $stmtUsr->bindValue(':pass', $passFinal, PDO::PARAM_STR);
        $stmtUsr->bindValue(':cat', $u['cat'], PDO::PARAM_STR);
        $stmtUsr->bindValue(':estado', $u['estado'], PDO::PARAM_INT);
        if ($fotoBin !== null) {
            $stmtUsr->bindValue(':foto', $fotoBin, PDO::PARAM_LOB);
        } else {
            $stmtUsr->bindValue(':foto', null, PDO::PARAM_NULL);
        }
        $stmtUsr->execute();
        echo "   - [{$u['id']}] {$u['nombre']} ({$u['cat']}) -> clave: {$u['pass']}\n";
    }

    // Asociar jóvenes con sus familias y tutores responsables
    $pdo->exec("
        INSERT INTO asociado (id_estudiante, id_responsable) VALUES
        (8, 2), (8, 5),
        (9, 2), (9, 6),
        (10, 3), (10, 5),
        (11, 3), (11, 7),
        (12, 4), (12, 6),
        (13, 4), (13, 7);
    ");

    echo "5. Creando aulas/etapas (EBO Avanzado y PTVAL) y preferencias de accesibilidad...\n";
    $stmtGrupo = $pdo->prepare("
        INSERT INTO grupo (id_grupo, nombre_grupo, imagen)
        VALUES (:id, :nombre, :imagen)
    ");
    $grupos = [
        ['id' => 1, 'nombre' => 'EBO Avanzado (14-16 años)',                'pictograma' => 'instituto'],
        ['id' => 2, 'nombre' => 'PTVAL 1 - Autonomía Personal y Hogar',     'pictograma' => 'casa'],
        ['id' => 3, 'nombre' => 'PTVAL 2 - Talleres Prelaborales y Comercio', 'pictograma' => 'taller'],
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

    // Asignación de tutores y jóvenes a cada aula/taller
    $pdo->exec("
        INSERT INTO pertenece (id_usuario, id_grupo) VALUES
        (2, 1), (8, 1), (9, 1),(14,1),
        (3, 2), (10, 2), (11, 2),
        (4, 3), (12, 3), (13, 3);
    ");

    // Perfiles adaptados a jóvenes mayores (varios con texto, vista semanal y gestión del tiempo)
    $pdo->exec("
        INSERT INTO preferencia (id_preferencia, formato_visual, permite_vista_semanal, permitir_tiempo, paleta_color) VALUES
        (1, 'pictograma', 0, 1, 'azul'),
        (2, 'pictograma', 1, 1, 'amarillo'),
        (3, 'texto',      1, 1, 'verde'),
        (4, 'pictograma', 1, 1, 'rosa'),
        (5, 'texto',      1, 1, 'azul'),
        (6, 'texto',      1, 0, 'amarillo');
    ");

    $pdo->exec("
        INSERT INTO configura (id_usuario, id_preferencia) VALUES
        (8,  1),
        (9,  2),
        (10, 3),
        (11, 4),
        (12, 5),
        (13, 6),
        (14, 1);
    ");

    echo "6. Descargando pictogramas y creando 34 actividades de autonomía y vida adulta...\n";
    $stmtAct = $pdo->prepare("
        INSERT INTO actividad (id_actividad, nombre_actividad, descripcion, img)
        VALUES (:id, :nombre, :desc, :img)
    ");

    $actividades = [
        // --- RUTINA 1: ENTRADA AL CENTRO Y PLANIFICACIÓN DEL DÍA (4 pasos) ---
        ['id' => 1,  'nombre' => 'Entrada y planificación del día', 'desc' => 'Llegada al centro y revisión de tareas.',             'pictograma' => 'instituto'],
        ['id' => 2,  'nombre' => 'Guardar mochila y chaqueta',      'desc' => 'Dejar mis cosas ordenadas en mi taquilla o percha.',  'pictograma' => 'taquilla'],
        ['id' => 3,  'nombre' => 'Saludar al grupo y tutores',      'desc' => 'Dar los buenos días a compañeros y profesores.',     'pictograma' => 'saludar'],
        ['id' => 4,  'nombre' => 'Revisar mi agenda del día',       'desc' => 'Mirar las actividades y horarios de hoy.',            'pictograma' => 'agenda'],
        ['id' => 5,  'nombre' => 'Preparar material del taller',    'desc' => 'Coger el cuaderno, estuche o ropa de taller.',        'pictograma' => 'material'],

        // --- RUTINA 2: HIGIENE Y CUIDADO PERSONAL (3 pasos) ---
        ['id' => 6,  'nombre' => 'Higiene y cuidado personal',      'desc' => 'Aseo antes del desayuno o tras el taller.',           'pictograma' => 'aseo'],
        ['id' => 7,  'nombre' => 'Lavar y secar bien las manos',    'desc' => 'Usar jabón, aclarar con agua y secar con papel.',     'pictograma' => 'lavar las manos'],
        ['id' => 8,  'nombre' => 'Revisar aspecto y ropa',          'desc' => 'Mirarme en el espejo y colocar bien la ropa.',        'pictograma' => 'espejo'],
        ['id' => 9,  'nombre' => 'Dejar el baño limpio y ordenado', 'desc' => 'Cerrar el grifo y tirar el papel a la papelera.',     'pictograma' => 'papelera'],

        // --- RUTINA 3: DESAYUNO Y CAFETERÍA / COMEDOR (3 pasos) ---
        ['id' => 10, 'nombre' => 'Desayuno y descanso',             'desc' => 'Pausa de media mañana en comedor o patio.',           'pictograma' => 'desayuno'],
        ['id' => 11, 'nombre' => 'Preparar mi desayuno o bebida',   'desc' => 'Sacar mi bocadillo, fruta o pedir en barra.',         'pictograma' => 'bocadillo'],
        ['id' => 12, 'nombre' => 'Desayunar con calma y charlar',   'desc' => 'Comer sentado y conversar con los compañeros.',       'pictograma' => 'comer'],
        ['id' => 13, 'nombre' => 'Recoger bandeja y limpiar mesa',  'desc' => 'Tirar envases al contenedor correcto y limpiar.',     'pictograma' => 'reciclar'],

        // --- RUTINA 4: TALLER DE HOGAR Y COCINA (4 pasos) ---
        ['id' => 14, 'nombre' => 'Taller de hogar y cocina',        'desc' => 'Preparación básica de alimentos y servicio de mesa.', 'pictograma' => 'cocinar'],
        ['id' => 15, 'nombre' => 'Ponerse delantal y lavar manos',  'desc' => 'Equiparse antes de tocar alimentos.',                 'pictograma' => 'delantal'],
        ['id' => 16, 'nombre' => 'Seguir la receta paso a paso',    'desc' => 'Preparar los ingredientes siguiendo la guía.',        'pictograma' => 'receta'],
        ['id' => 17, 'nombre' => 'Poner la mesa completa',          'desc' => 'Colocar platos, vasos, cubiertos y servilletas.',     'pictograma' => 'poner la mesa'],
        ['id' => 18, 'nombre' => 'Fregar y recoger la cocina',      'desc' => 'Lavar utensilios y dejar la encimera limpia.',        'pictograma' => 'fregar'],

        // --- RUTINA 5: TALLER PRELABORAL DE CLASIFICACIÓN Y ENVÍOS (4 pasos) ---
        ['id' => 19, 'nombre' => 'Taller prelaboral y manipulados', 'desc' => 'Trabajo de organización, etiquetado y pedidos.',      'pictograma' => 'trabajo'],
        ['id' => 20, 'nombre' => 'Leer la hoja de pedido',          'desc' => 'Comprobar qué productos y cantidades hacen falta.',   'pictograma' => 'lista'],
        ['id' => 21, 'nombre' => 'Clasificar y contar material',    'desc' => 'Agrupar los artículos revisando que estén bien.',     'pictograma' => 'contar'],
        ['id' => 22, 'nombre' => 'Etiquetar y empaquetar cajas',    'desc' => 'Pegar cada etiqueta recta y cerrar la caja.',         'pictograma' => 'caja'],
        ['id' => 23, 'nombre' => 'Anotar trabajo terminado',        'desc' => 'Marcar el pedido como completado en la hoja.',        'pictograma' => 'revisar'],

        // --- RUTINA 6: AUTONOMÍA EN LA COMUNIDAD Y COMPRAS (4 pasos) ---
        ['id' => 24, 'nombre' => 'Salida a comprar al supermercado', 'desc' => 'Práctica de compras y manejo de dinero en el barrio.', 'pictograma' => 'supermercado'],
        ['id' => 25, 'nombre' => 'Revisar lista y llevar monedero', 'desc' => 'Comprobar que llevo la bolsa, la lista y el dinero.', 'pictograma' => 'monedero'],
        ['id' => 26, 'nombre' => 'Caminar con seguridad por la calle','desc' => 'Respetar semáforos y pasos de peatones.',          'pictograma' => 'paso de peatones'],
        ['id' => 27, 'nombre' => 'Buscar productos y pagar en caja','desc' => 'Coger lo de la lista, pagar y guardar el ticket.',    'pictograma' => 'pagar'],
        ['id' => 28, 'nombre' => 'Guardar compra en la despensa',   'desc' => 'Colocar cada producto en su estantería al volver.',   'pictograma' => 'guardar'],

        // --- RUTINA 7: COMPETENCIA DIGITAL E INFORMÁTICA (3 pasos) ---
        ['id' => 29, 'nombre' => 'Taller de informática y móvil',   'desc' => 'Uso responsable del ordenador y herramientas digitales.','pictograma' => 'ordenador'],
        ['id' => 30, 'nombre' => 'Encender equipo y abrir sesión',  'desc' => 'Iniciar el ordenador con mi usuario y contraseña.',   'pictograma' => 'contraseña'],
        ['id' => 31, 'nombre' => 'Escribir documento o buscar info','desc' => 'Realizar la actividad digital asignada.',             'pictograma' => 'escribir'],
        ['id' => 32, 'nombre' => 'Guardar archivo y apagar equipo', 'desc' => 'Cerrar programas correctamente antes de salir.',       'pictograma' => 'apagar'],

        // --- ACTIVIDADES SIMPLES (SIN SUBPASOS) ---
        ['id' => 33, 'nombre' => 'Deporte adaptado y actividad física','desc' => 'Entrenamiento y deportes de equipo en pista.',       'pictograma' => 'deporte'],
        ['id' => 34, 'nombre' => 'Asamblea y habilidades sociales', 'desc' => 'Debate en grupo, resolución de conflictos y ocio.',   'pictograma' => 'hablar'],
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
    }
    echo "   - 34 actividades y subpasos creados con sus pictogramas.\n";

    // Registrar creador de cada actividad
    $pdo->exec("
        INSERT INTO crea (id_creador, id_actividad) VALUES
        (2, 1), (2, 2), (2, 3), (2, 4), (2, 5),
        (2, 6), (2, 7), (2, 8), (2, 9),
        (2, 10), (2, 11), (2, 12), (2, 13),
        (3, 14), (3, 15), (3, 16), (3, 17), (3, 18),
        (4, 19), (4, 20), (4, 21), (4, 22), (4, 23),
        (3, 24), (3, 25), (3, 26), (3, 27), (3, 28),
        (4, 29), (4, 30), (4, 31), (4, 32),
        (2, 33), (3, 34);
    ");

    echo "7. Enlazando pasos ordenados (paso_actividad)...\n";
    $pdo->exec("
        INSERT INTO paso_actividad (id_padre, num_paso, id_paso) VALUES
        -- Entrada y planificación
        (1, 1, 2), (1, 2, 3), (1, 3, 4), (1, 4, 5),
        -- Higiene y cuidado personal
        (6, 1, 7), (6, 2, 8), (6, 3, 9),
        -- Desayuno y descanso
        (10, 1, 11), (10, 2, 12), (10, 3, 13),
        -- Taller de hogar y cocina
        (14, 1, 15), (14, 2, 16), (14, 3, 17), (14, 4, 18),
        -- Taller prelaboral y manipulados
        (19, 1, 20), (19, 2, 21), (19, 3, 22), (19, 4, 23),
        -- Salida a comprar al supermercado
        (24, 1, 25), (24, 2, 26), (24, 3, 27), (24, 4, 28),
        -- Taller de informática y móvil
        (29, 1, 30), (29, 2, 31), (29, 3, 32);
    ");

    echo "8. Asignando horarios diarios y semanales a los grupos...\n";
    $ayer    = date('Y-m-d', strtotime('-1 day'));
    $hoy     = date('Y-m-d');
    $manana  = date('Y-m-d', strtotime('+1 day'));
    $pasado  = date('Y-m-d', strtotime('+2 days'));
    $en3Dias = date('Y-m-d', strtotime('+3 days'));

    $stmtAsig = $pdo->prepare("
        INSERT INTO asignacion_actividad (id_usuario, id_actividad, fecha, hora_inicio, hora_fin, completada, principal)
        VALUES (:usr, :act, :fecha, :ini, :fin, :comp, :prin)
    ");

    // Jornada EBO Avanzado (14-16 años): planificación, informática, desayuno, deporte y habilidades sociales
    $jornadaEBO = [
        ['act' => 1,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 1],
        ['act' => 2,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 3,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 4,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 5,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],

        ['act' => 29, 'ini' => '09:20:00', 'fin' => '10:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 30, 'ini' => '09:20:00', 'fin' => '10:30:00', 'comp' => 1, 'prin' => 0],
        ['act' => 31, 'ini' => '09:20:00', 'fin' => '10:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 32, 'ini' => '09:20:00', 'fin' => '10:30:00', 'comp' => 0, 'prin' => 0],

        ['act' => 6,  'ini' => '10:30:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 7,  'ini' => '10:30:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 8,  'ini' => '10:30:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 9,  'ini' => '10:30:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],

        ['act' => 10, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 11, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 12, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 13, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],

        ['act' => 33, 'ini' => '11:30:00', 'fin' => '12:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 34, 'ini' => '12:45:00', 'fin' => '13:45:00', 'comp' => 0, 'prin' => 1],
    ];

    // Jornada PTVAL 1 (Autonomía Personal y Hogar): salidas a comprar + taller de hogar y cocina
    $jornadaPTVALHogar = [
        ['act' => 1,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 1],
        ['act' => 2,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 3,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 4,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 5,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],

        ['act' => 24, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 25, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 1, 'prin' => 0],
        ['act' => 26, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 1, 'prin' => 0],
        ['act' => 27, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 28, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],

        ['act' => 10, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 11, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 12, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 13, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],

        ['act' => 14, 'ini' => '11:30:00', 'fin' => '13:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 15, 'ini' => '11:30:00', 'fin' => '13:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 16, 'ini' => '11:30:00', 'fin' => '13:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 17, 'ini' => '11:30:00', 'fin' => '13:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 18, 'ini' => '11:30:00', 'fin' => '13:30:00', 'comp' => 0, 'prin' => 0],
    ];

    // Jornada PTVAL 2 (Talleres Prelaborales y Comercio): manipulados, pedidos e informática
    $jornadaPTVALTaller = [
        ['act' => 1,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 1],
        ['act' => 2,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 3,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 4,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],
        ['act' => 5,  'ini' => '09:00:00', 'fin' => '09:20:00', 'comp' => 1, 'prin' => 0],

        ['act' => 19, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 20, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 1, 'prin' => 0],
        ['act' => 21, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 22, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 23, 'ini' => '09:20:00', 'fin' => '10:45:00', 'comp' => 0, 'prin' => 0],

        ['act' => 10, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 1],
        ['act' => 11, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 12, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],
        ['act' => 13, 'ini' => '10:45:00', 'fin' => '11:30:00', 'comp' => 0, 'prin' => 0],

        ['act' => 29, 'ini' => '11:30:00', 'fin' => '12:45:00', 'comp' => 0, 'prin' => 1],
        ['act' => 30, 'ini' => '11:30:00', 'fin' => '12:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 31, 'ini' => '11:30:00', 'fin' => '12:45:00', 'comp' => 0, 'prin' => 0],
        ['act' => 32, 'ini' => '11:30:00', 'fin' => '12:45:00', 'comp' => 0, 'prin' => 0],

        ['act' => 6,  'ini' => '12:45:00', 'fin' => '13:05:00', 'comp' => 0, 'prin' => 1],
        ['act' => 7,  'ini' => '12:45:00', 'fin' => '13:05:00', 'comp' => 0, 'prin' => 0],
        ['act' => 8,  'ini' => '12:45:00', 'fin' => '13:05:00', 'comp' => 0, 'prin' => 0],
        ['act' => 9,  'ini' => '12:45:00', 'fin' => '13:05:00', 'comp' => 0, 'prin' => 0],
    ];

    $asignacionesPlan = [
        // Grupo 1: EBO Avanzado
        ['usr' => 8,  'fecha' => $ayer,    'jornada' => $jornadaEBO,         'modo' => 'todo_hecho'],
        ['usr' => 8,  'fecha' => $hoy,     'jornada' => $jornadaEBO,         'modo' => 'en_curso'],
        ['usr' => 8,  'fecha' => $manana,  'jornada' => $jornadaEBO,         'modo' => 'pendiente'],

        ['usr' => 9,  'fecha' => $hoy,     'jornada' => $jornadaEBO,         'modo' => 'en_curso'],
        ['usr' => 9,  'fecha' => $manana,  'jornada' => $jornadaEBO,         'modo' => 'pendiente'],
        ['usr' => 9,  'fecha' => $pasado,  'jornada' => $jornadaEBO,         'modo' => 'pendiente'],

        // Grupo 2: PTVAL 1 (Autonomía Personal y Hogar)
        ['usr' => 10, 'fecha' => $ayer,    'jornada' => $jornadaPTVALHogar,  'modo' => 'todo_hecho'],
        ['usr' => 10, 'fecha' => $hoy,     'jornada' => $jornadaPTVALHogar,  'modo' => 'en_curso'],
        ['usr' => 10, 'fecha' => $manana,  'jornada' => $jornadaPTVALHogar,  'modo' => 'pendiente'],
        ['usr' => 10, 'fecha' => $pasado,  'jornada' => $jornadaPTVALHogar,  'modo' => 'pendiente'],

        ['usr' => 11, 'fecha' => $hoy,     'jornada' => $jornadaPTVALHogar,  'modo' => 'en_curso'],
        ['usr' => 11, 'fecha' => $manana,  'jornada' => $jornadaPTVALHogar,  'modo' => 'pendiente'],
        ['usr' => 11, 'fecha' => $en3Dias, 'jornada' => $jornadaPTVALHogar,  'modo' => 'pendiente'],

        // Grupo 3: PTVAL 2 (Talleres Prelaborales y Comercio)
        ['usr' => 12, 'fecha' => $ayer,    'jornada' => $jornadaPTVALTaller, 'modo' => 'todo_hecho'],
        ['usr' => 12, 'fecha' => $hoy,     'jornada' => $jornadaPTVALTaller, 'modo' => 'en_curso'],
        ['usr' => 12, 'fecha' => $manana,  'jornada' => $jornadaPTVALTaller, 'modo' => 'pendiente'],
        ['usr' => 12, 'fecha' => $pasado,  'jornada' => $jornadaPTVALTaller, 'modo' => 'pendiente'],

        ['usr' => 13, 'fecha' => $hoy,     'jornada' => $jornadaPTVALTaller, 'modo' => 'en_curso'],
        ['usr' => 13, 'fecha' => $manana,  'jornada' => $jornadaPTVALTaller, 'modo' => 'pendiente'],
    ];

    foreach ($asignacionesPlan as $plan) {
        foreach ($plan['jornada'] as $item) {
            $completada = match ($plan['modo']) {
                'todo_hecho' => 1,
                'pendiente'  => 0,
                default      => $item['comp'],
            };

            $stmtAsig->execute([
                'usr'   => $plan['usr'],
                'act'   => $item['act'],
                'fecha' => $plan['fecha'],
                'ini'   => $item['ini'],
                'fin'   => $item['fin'],
                'comp'  => $completada,
                'prin'  => $item['prin'],
            ]);
        }
    }

    echo "\nOK: Base de datos CEE Purísima Concepción sembrada por completo.\n";
    echo "=========================================================================\n";
    echo "EQUIPO DIRECTIVO, TUTORES Y FAMILIAS (contraseña estándar):\n";
    echo " - direccion_purisima -> admin123\n";
    echo " - tutor_jorge        -> profe123 (EBO Avanzado)\n";
    echo " - tutora_angela      -> profe123 (PTVAL 1 - Autonomía y Hogar)\n";
    echo " - maestro_carlos     -> profe123 (PTVAL 2 - Talleres Prelaborales)\n";
    echo " - familia_garcia     -> fam123   (Daniel, Lucas)\n";
    echo " - familia_lopez      -> fam123   (Kirsten, Mateo)\n";
    echo " - familia_martinez   -> fam123   (Sofía, Valeria)\n";
    echo "-------------------------------------------------------------------------\n";
    echo "JÓVENES Y ESTUDIANTES (pictogramas hasheados + formato + tema):\n";
    echo " - daniel  [EBO Avanzado | picto | azul     | 2 huecos] -> 1-2     (Sol - Estrella)\n";
    echo " - kirsten [EBO Avanzado | picto | amarillo | 2 huecos] -> 2-5     (Estrella - Casa)\n";
    echo " - lucas   [PTVAL 1      | texto | verde    | 3 huecos] -> 3-4-5   (Llave - Mochila - Casa)\n";
    echo " - sofia   [PTVAL 1      | picto | rosa     | 3 huecos] -> 4-6-2   (Mochila - Balón - Estrella)\n";
    echo " - mateo   [PTVAL 2      | texto | azul     | 4 huecos] -> 7-8-3-5 (Autobús - Ordenador - Llave - Casa)\n";
    echo " - valeria [PTVAL 2      | texto | amarillo | 4 huecos] -> 8-1-4-6 (Ordenador - Sol - Mochila - Balón)\n";
    echo "=========================================================================\n";

} catch (PDOException $e) {
    echo "ERROR SQL: " . $e->getMessage() . "\n";
}