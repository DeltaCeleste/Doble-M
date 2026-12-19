<?php

    require_once __DIR__ . "/../services/bd_manager.php"; 
    require_once __DIR__ . "/../services/sesion_manager.php";

//IMPORTANTE
// Las variables y funciones utilizan el formato camelCase.
// Las clases utilizan el formato PascalCase.
// Las constantes utilizan el formato UPPER_SNAKE_CASE.

// Consultas ================================================================================================================
    // Usuario --------------------------------------------------------------------------------------
    // Consulta el mayor id de usuario en la BD y lo devuelve incrementado
    function getNextUserID(){
        $conn = connect();

        $stmt = "SELECT MAX(id_usuario) FROM agenda.usuario;";
        $result = $conn->query($stmt);
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idusr = $row["MAX(id_usuario)"];
        }
        $result->close();
        $idusr++;

        disconnect($conn);

        return $idusr;
    }

    // Consulta el id de un usuario dado su nombre. Si no existe devuelve -1
    function getUserID($name){
        $conn = connect();

        $stmt = "SELECT id_usuario FROM agenda.usuario WHERE nombre_usuario=?;";
        $prepare = $conn->prepare($stmt);

        $prepare->bind_param("s", $name);
        $prepare->execute();
        $result = $prepare->get_result();
        $prepare->close();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idusr = $row["id_usuario"];
        }
        else $idusr = -1;

        disconnect($conn);

        return $idusr;
    }

    // Consulta la categoría del usuario de nombre proporcionado. Si no existe devuelve -1
    function getUserCategory($name){
        return getUserCategoryByID(getUserID($name));
    }

    // Consulta la categoría del usuario de nombre proporcionado. Si no existe devuelve -1
    function getUserCategoryById($id){
        $conn = connect();

        $stmt = "SELECT categoria_usuario FROM agenda.usuario WHERE id_usuario=?;";
        $prepare = $conn->prepare($stmt);

        $prepare->bind_param("i", $id);
        $prepare->execute();
        $result = $prepare->get_result();
        $prepare->close();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $cat = $row["categoria_usuario"];
        }
        else $cat = -1;

        disconnect($conn);

        return $cat;
    }

    // Obtiene todos los usuarios de una categoría dada (o en general si no se da una) que estén activos
    function getUsers($category = 'all'){
        $conn = connect();

        if($category != 'all'){
            $stmt = "SELECT id_usuario, nombre_usuario, categoria_usuario FROM agenda.usuario WHERE categoria_usuario=? and estado_usuario=1;";
            $prepare = $conn->prepare($stmt);

            $prepare->bind_param("s", $category);
            $prepare->execute();
            $result = $prepare->get_result();
            $prepare->close();
        }
        else{
            $stmt = "SELECT id_usuario, nombre_usuario, categoria_usuario FROM agenda.usuario WHERE estado_usuario=1;";
            $result = $conn->query($stmt);
        }
        
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()){
                $list[] = array(
                    'id' => $row["id_usuario"],
                    'name' => $row["nombre_usuario"],
                    'category' => $row["categoria_usuario"]
                );
            }
        }
        else $list = -1;
        $result->close();

        disconnect($conn);

        return $list;
    }

    // Obtiene todos los profesores que estén activos en el sistema
    function getTeachers(){
        return getUsers("profesor");
    }

    // Obtiene todos los estudiantes que estén activos en el sistema
    function getStudents(){
        return getUsers("estudiante");
    }

    // Obtiene todos los estudiantes que estén activos en el sistema
    function getRelatives(){
        return getUsers("familia");
    }

    // Obtiene el perfil completo de un estudiante activo por su ID
    function getStudentProfileById($studentId) {
        $conn = connect();

        $stmt = "SELECT 
                    u.id_usuario, 
                    u.nombre_usuario, 
                    u.estado_usuario,
                    TO_BASE64(u.foto) AS foto
                 FROM agenda.usuario u
                 WHERE u.id_usuario = ? 
                   AND u.categoria_usuario = 'estudiante' 
                   AND u.estado_usuario = 1;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $studentId);
        $prepare->execute();
        $result = $prepare->get_result();

        $profile = null;
        if ($result && $result->num_rows > 0) {
            $profile = $result->fetch_assoc();
            $profile['id_usuario']     = (int)$profile['id_usuario'];
            $profile['estado_usuario'] = (int)$profile['estado_usuario'];
            $profile['nombre_usuario'] = $profile['nombre_usuario'];
            $profile['foto']           = $profile['foto'];
            $profile['preferencias']   = getStudentPreferences((int)$studentId);
        }

        $prepare->close();
        disconnect($conn);

        return $profile;
    }

    // Comprueba si un usuario existe (true) o no (false)
    function userExists($name){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.usuario WHERE nombre_usuario=?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("s", $name);
        $prepare->execute();
        $result = $prepare->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row["count(*)"];
        }
        $prepare->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }

    // Comprueba si un usuario existe y está activo (true) o no (false)
    function userExistsAndAvaliable($name){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.usuario WHERE nombre_usuario=? and estado_usuario=1;";
        $result = $conn->prepare($stmt);
        $result->bind_param("s", $name);
        $result->execute();
        $result_name = $result->get_result();
        if ($result_name->num_rows > 0) {
            $row = $result_name->fetch_assoc();
            $count = $row["count(*)"];
        }
        $result->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }

    // Obtiene los datos de autenticación de un usuario por su nombre
    function getUserAuthData($name) {
        $conn = connect();

        $stmt = "SELECT id_usuario, nombre_usuario, contraseña, categoria_usuario, estado_usuario 
                 FROM agenda.usuario 
                 WHERE nombre_usuario = ?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("s", $name);
        $prepare->execute();
        $result = $prepare->get_result();

        $userData = null;
        if ($result->num_rows > 0) {
            $userData = $result->fetch_assoc();
        }

        $prepare->close();
        disconnect($conn);

        return $userData;
    }

    // Autentica a cualquier usuario (estudiante, profesor, familia, admin) y gestiona su sesión
    // Única función con las comprobaciones y los errores
   function loginUser($username, $password, $expectedCategory = null) {
        $username = trim((string)$username);
        $password = trim((string)$password);

        if (empty($username) || empty($password)) {
            return ["success" => false, "code" => 100, "message" => "Faltan credenciales por ingresar."];
        }

        $user = getUserAuthData($username);

        if (!$user) {
            return ["success" => false, "code" => 300, "message" => "El usuario no existe."];
        }

        if ($expectedCategory !== null && $user['categoria_usuario'] !== $expectedCategory) {
            return ["success" => false, "code" => 400, "message" => "El usuario no pertenece a esta categoría."];
        }

        if (isset($user['estado_usuario']) && $user['estado_usuario'] == 0) {
            return ["success" => false, "code" => 401, "message" => "La cuenta está inactiva."];
        }

        $storedPassword = (string)($user['contraseña'] ?? '');
        $passwordValida = false;
        $estadoPicto = []; // Solo se rellena si es contraseña de pictogramas

        if (str_starts_with($storedPassword, '[')) {
            // 1. Contraseña de pictogramas: array JSON de hashes individuales ["$2y$...", "$2y$..."]
            $hashes = json_decode($storedPassword, true);
            $intento = array_values(array_filter(explode('-', $password), fn($v) => $v !== ''));

            if (is_array($hashes) && !empty($hashes) && count($hashes) === count($intento)) {
                $passwordValida = true;
                $usados = array_fill(0, count($hashes), false);
                $estadoPicto = array_fill(0, count($intento), 'incorrecto');

                // Primera pasada: exactos (VERDE)
                foreach ($hashes as $i => $hash) {
                    if (password_verify($intento[$i], $hash)) {
                        $estadoPicto[$i] = 'correcto';
                        $usados[$i] = true;
                    } else {
                        $passwordValida = false;
                    }
                }

                // Segunda pasada: existen en otra posición (NARANJA)
                foreach ($intento as $i => $valor) {
                    if ($estadoPicto[$i] === 'correcto') continue;

                    foreach ($hashes as $j => $hash) {
                        if (!$usados[$j] && password_verify($valor, $hash)) {
                            $estadoPicto[$i] = 'mal_colocado';
                            $usados[$j] = true;
                            break;
                        }
                    }
                }
            }
        } else {
            // 2. Compatibilidad con prefijo "<longitud>:$2y$..." si quedara alguno en la BD
            if (strpos($storedPassword, ':') !== false) {
                [$prefix, $possibleHash] = explode(':', $storedPassword, 2);
                if (ctype_digit($prefix) && str_starts_with($possibleHash, '$2')) {
                    $storedPassword = $possibleHash;
                }
            }

            // 3. Contraseña normal de texto (o texto plano antiguo)
            $passwordValida = password_verify($password, $storedPassword) || ($password === $storedPassword);
        }

        if (!$passwordValida) {
            $errorResp = ["success" => false, "code" => 203, "message" => "Contraseña incorrecta."];
            if (!empty($estadoPicto) && $user['categoria_usuario'] === 'estudiante') {
                $errorResp["estados"] = $estadoPicto;
            }
            return $errorResp;
        }

        iniciarSesionUsuario($user);

        $response = [
            "success" => true,
            "code"    => 0,
            "message" => "Acceso concedido.",
            "usuario" => [
                "id_usuario"        => (int)$user['id_usuario'],
                "nombre_usuario"    => $user['nombre_usuario'],
                "categoria_usuario" => $user['categoria_usuario']
            ]
        ];

        if ($user['categoria_usuario'] === 'estudiante') {
            $response["preferences"] = getStudentPreferences((int)$user['id_usuario']);
        }

        return $response;
    }

    // Recicla loginUser() al 100% y solo añade "user" para la vista de Pedro
    function loginStudentUser($name, $pass) {
        $res = loginUser($name, $pass, 'estudiante');

        if ($res['success']) {
            $res['user'] = [
                "id"   => $res['usuario']['id_usuario'],
                "name" => $res['usuario']['nombre_usuario'],
                "role" => $res['usuario']['categoria_usuario']
            ];
        }

        return $res;
    }

    // Comprueba si existe un estudiante activo por su ID
    function studentExistsById($userId) {
        $conn = connect();

        $stmt = "SELECT COUNT(*) AS total 
                 FROM agenda.usuario 
                 WHERE id_usuario = ? AND categoria_usuario = 'estudiante';";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $userId);
        $prepare->execute();
        $result = $prepare->get_result();

        $count = 0;
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = (int)$row["total"];
        }

        $prepare->close();
        disconnect($conn);

        return $count > 0;
    }

    // Convierte BLOB binario o cadena Base64 de la BD en una data URI válida para <img>
    function construirDataUriImagen($valorBd, string $mimePorDefecto = 'image/png'): string
    {
        if ($valorBd === null || $valorBd === false) {
            return '';
        }
        if (is_resource($valorBd)) {
            $valorBd = stream_get_contents($valorBd);
            if ($valorBd === false) return '';
        }
        $raw = (string) $valorBd;
        if (trim($raw) === '') return '';
        if (str_starts_with(trim($raw), 'data:image/')) return trim($raw);

        if (str_starts_with($raw, "\x89PNG") || str_starts_with($raw, "\xFF\xD8\xFF")) {
            $mime = str_starts_with($raw, "\x89PNG") ? 'image/png' : 'image/jpeg';
            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }

        $base64 = preg_replace('/\s+/', '', trim($raw)) ?? '';
        if ($base64 === '') return '';

        $mime = $mimePorDefecto;
        if (str_starts_with($base64, 'iVBORw0KGgo')) $mime = 'image/png';
        elseif (str_starts_with($base64, '/9j/')) $mime = 'image/jpeg';
        elseif (str_starts_with($base64, 'R0lGOD')) $mime = 'image/gif';
        elseif (str_starts_with($base64, 'UklGR')) $mime = 'image/webp';

        return 'data:' . $mime . ';base64,' . $base64;
    }

    // Grupo --------------------------------------------------------------------------------------
    // Consulta el mayor id de grupo en la BD y lo devuelve incrementado
    function getNextGroupID(){
        $conn = connect();

        $stmt = "SELECT MAX(id_grupo) FROM agenda.grupo;";
        $result = $conn->query($stmt);
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idgrp = $row["MAX(id_grupo)"];
        }
        $result->close();
        $idgrp++;

        disconnect($conn);

        return $idgrp;
    }

    // Consulta el id de un grupo dado su nombre. Si no existe devuelve -1
    function getGroupID($name){
        $conn = connect();

        $stmt = "SELECT id_grupo FROM agenda.grupo WHERE nombre_grupo=?;";
        $prepare = $conn->prepare($stmt);

        $prepare->bind_param("s", $name);
        $prepare->execute();
        $result = $prepare->get_result();
        $prepare->close();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idgrp = $row["id_grupo"];
        }
        else $idgrp = -1;
        

        disconnect($conn);

        return $idgrp;
    }

    // Consulta todos los grupos para el desplegable del profesor
    function getAllGroups(){
        $conn = connect();

        $stmt = "SELECT id_grupo, nombre_grupo, TO_BASE64(imagen) AS imagen FROM agenda.grupo ORDER BY nombre_grupo ASC;";
        $result = $conn->query($stmt);

        $groups = array();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $groups[] = $row;
            }
        }

        $result->close();
        disconnect($conn);

        return $groups;
    }

    // Comprueba si un grupo existe (true) o no (false)
    function groupExists($name){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.grupo WHERE nombre_grupo=?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("s", $name);
        $prepare->execute();
        $result = $prepare->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row["count(*)"];
        }
        $prepare->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }
    // Busca un profesor por su nombre_usuario
    // Busca un profesor activo por su nombre_usuario
    function getTeacherByUsername($username) {
        $conn = connect();

        $stmt = "SELECT id_usuario, nombre_usuario, contraseña, categoria_usuario, estado_usuario 
                FROM agenda.usuario 
                WHERE nombre_usuario = ? AND categoria_usuario = 'profesor'
                LIMIT 1;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("s", $username);
        $prepare->execute();
        $result = $prepare->get_result();

        $teacher = null;
        if ($result && $result->num_rows > 0) {
            $teacher = $result->fetch_assoc();
        }

        $prepare->close();
        disconnect($conn);

        return $teacher;
    }
    // Relación pertenece --------------------------------------------------------------------------
    // Comprueba si existe la asignación "usuario pertenece a grupo" existe para el usuario y grupo de los ids proporcionados
    function belongsToExists($idusr, $idgrp){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.pertenece WHERE id_usuario=? AND id_grupo=?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("ii", $idusr, $idgrp);
        $prepare->execute();
        $result = $prepare->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row["count(*)"];
        }
        $prepare->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }

    // Consulta los estudiantes activos que pertenecen a un grupo concreto
    function getStudentsByGroup($groupId){
    $conn = connect();

    $stmt = "SELECT u.id_usuario, u.nombre_usuario, TO_BASE64(u.foto) AS foto 
             FROM agenda.usuario u 
             JOIN agenda.pertenece p ON u.id_usuario = p.id_usuario 
             WHERE p.id_grupo=? AND u.categoria_usuario='estudiante' AND u.estado_usuario=1 
             ORDER BY u.nombre_usuario ASC;";
    $prepare = $conn->prepare($stmt);
    $prepare->bind_param("i", $groupId);
    $prepare->execute();
    $result = $prepare->get_result();

    $students = array();
    while ($row = $result->fetch_assoc()) {
        $row['foto_uri'] = construirDataUriImagen($row['foto'] ?? null);
        $students[] = $row;
    }

    $prepare->close();
    disconnect($conn);

    return $students;
}

    // Relación asociación --------------------------------------------------------------------------
    // Comprueba si existe la asignación "usuario asociado a usuario" existe para los usuarios proporcionados
    function assocToExists($idstd, $idotr){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.asociado WHERE id_estudiante=? AND id_responsable=?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("ii", $idstd, $idotr);
        $prepare->execute();
        $result = $prepare->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row["count(*)"];
        }
        $prepare->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }

    // Consulta los estudiantes activos asociados a un responsable (familia o profesor)
    function getStudentsByResponsible($responsibleId) {
        $conn = connect();

        $stmt = "SELECT 
                    u.id_usuario, 
                    u.nombre_usuario, 
                    TO_BASE64(u.foto) AS foto
                 FROM agenda.usuario u
                 INNER JOIN agenda.asociado a ON u.id_usuario = a.id_estudiante
                 WHERE a.id_responsable = ? 
                   AND u.categoria_usuario = 'estudiante' 
                   AND u.estado_usuario = 1
                 ORDER BY u.nombre_usuario ASC;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $responsibleId);
        $prepare->execute();
        $result = $prepare->get_result();

        $students = array();
        while ($row = $result->fetch_assoc()) {
            $row['id_usuario'] = (int)$row['id_usuario'];
            $students[] = $row;
        }

        $prepare->close();
        disconnect($conn);

        return $students;
    }

    // Categoría --------------------------------------------------------------------------------------
    // Comprueba si una categoria existe (true) o no (false)
    function categoryExists($category){
        $conn = connect();

        $stmt = "SELECT count(*) FROM agenda.categoria_usr WHERE tipo=?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("s", $category);
        $prepare->execute();
        $result = $prepare->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = $row["count(*)"];
        }
        $prepare->close();
        
        disconnect($conn);

        if($count == 0){
            return false;
        }
        return true;
    }

    // Consulta todas las categorías de la BD
    function getAllCategories(){
        $conn = connect();

        $stmt = "SELECT tipo FROM agenda.categoria_usr;";
        $result = $conn->query($stmt);

        $categories = array();
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row["tipo"];
        }
        $result->close();
        
        disconnect($conn);

        return $categories;
    }

    // Actividades ------------------------------------------------------------------------------------
    // Consulta las actividades programadas entre dos fechas
   function getActivitiesByDateRange($startDate, $endDate, $creatorId = null) {
        $conn = connect();

        if ($creatorId !== null) {
            $stmt = "SELECT 
                        aa.id_usuario, 
                        aa.id_actividad, 
                        a.nombre_actividad, 
                        a.descripcion, 
                        aa.fecha, 
                        aa.hora_inicio, 
                        aa.hora_fin
                    FROM agenda.asignacion_actividad aa
                    INNER JOIN agenda.actividad a ON aa.id_actividad = a.id_actividad
                    INNER JOIN agenda.crea c ON a.id_actividad = c.id_actividad
                    WHERE aa.fecha BETWEEN ? AND ?
                      AND c.id_usuario = ?
                    ORDER BY aa.fecha ASC, aa.hora_inicio ASC;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("ssi", $startDate, $endDate, $creatorId);
        } else {
            $stmt = "SELECT 
                        aa.id_usuario, 
                        aa.id_actividad, 
                        a.nombre_actividad, 
                        a.descripcion, 
                        aa.fecha, 
                        aa.hora_inicio, 
                        aa.hora_fin
                    FROM agenda.asignacion_actividad aa
                    INNER JOIN agenda.actividad a ON aa.id_actividad = a.id_actividad
                    WHERE aa.fecha BETWEEN ? AND ?
                    ORDER BY aa.fecha ASC, aa.hora_inicio ASC;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("ss", $startDate, $endDate);
        }

        $prepare->execute();
        $result = $prepare->get_result();

        $activities = array();
        while ($row = $result->fetch_assoc()) {
            $activities[] = $row;
        }

        $prepare->close();
        disconnect($conn);

        return $activities;
    }

   // Consulta los detalles de una actividad dado su id (y opcionalmente el creador)
    function getActivityDetail($activityId, $creatorId = null) {
        $conn = connect();

        if ($creatorId !== null) {
            $stmt = "SELECT a.id_actividad, a.nombre_actividad, a.descripcion, TO_BASE64(a.img) AS img 
                    FROM agenda.actividad a
                    INNER JOIN agenda.crea c ON a.id_actividad = c.id_actividad
                    WHERE a.id_actividad = ? AND c.id_usuario = ?;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("ii", $activityId, $creatorId);
        } else {
            $stmt = "SELECT id_actividad, nombre_actividad, descripcion, TO_BASE64(img) AS img 
                    FROM agenda.actividad 
                    WHERE id_actividad=?;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("i", $activityId);
        }

        $prepare->execute();
        $result = $prepare->get_result();

        $activity = null;
        if ($result->num_rows > 0) {
            $activity = $result->fetch_assoc();
        }

        $prepare->close();
        disconnect($conn);

        return $activity;
    }

    // Obtiene los detalles de una actividad asignada a un estudiante específico
    function getStudentActivityDetails($userId, $activityId) {
        $conn = connect();

        $stmt = "SELECT 
                    a.id_actividad, 
                    a.nombre_actividad, 
                    a.descripcion, 
                    TO_BASE64(a.img) AS img,
                    aa.fecha, 
                    aa.hora_inicio, 
                    aa.hora_fin
                FROM agenda.actividad a
                INNER JOIN agenda.asignacion_actividad aa ON a.id_actividad = aa.id_actividad
                WHERE aa.id_usuario = ? AND a.id_actividad = ?;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("ii", $userId, $activityId);
        $prepare->execute();
        $result = $prepare->get_result();

        $activity = null;
        if ($result->num_rows > 0) {
            $activity = $result->fetch_assoc();
        }

        $prepare->close();
        disconnect($conn);

        return $activity;
    }

    function getActivityById($activityId) {
        $conn = connect();
        $prepare = $conn->prepare("SELECT id_actividad, nombre_actividad, descripcion, img FROM agenda.actividad WHERE id_actividad = ?;");
        $prepare->bind_param("i", $activityId);
        $prepare->execute();
        $row = $prepare->get_result()->fetch_assoc();
        $prepare->close();
        disconnect($conn);
        return $row ?: null;
    }
   // Consulta los pasos (subactividades) de una actividad ordenados secuencialmente a falta de arreglar la relacion en la bd
    function getActivitySteps($activityId) {
        $conn = connect();

        $stmt = "SELECT 
                    num_paso,
                    id_padre,
                    id_paso
                FROM agenda.paso_actividad
                WHERE id_padre = ?
                ORDER BY num_paso ASC;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $activityId);
        $prepare->execute();
        $result = $prepare->get_result();

        $steps = array();
        while ($row = $result->fetch_assoc()) {
            $row['num_paso'] = (int)$row['num_paso'];
            $row['id_padre'] = (int)$row['id_padre'];
            $row['id_paso']  = (int)$row['id_paso'];
            $steps[] = $row;
        }

        $prepare->close();
        disconnect($conn);

        return $steps;
    }

    function getLastStep($idParent){
        $conn = connect();

        $stmt = "SELECT 
                    MAX(num_paso) as lst
                FROM agenda.paso_actividad
                WHERE id_padre = ?;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $idParent);
        $prepare->execute();
        $result = $prepare->get_result();

        $step = -1;
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $step = $row['lst'];
        }
        
        $prepare->close();
        disconnect($conn);
        return $step;
    }

    // Comprueba si el id de la tarea paso es el último paso del padre
    function isLastStep($idParent, $idStep){
        $conn = connect();

        $stmt = "SELECT 
                    num_paso
                FROM agenda.paso_actividad
                WHERE id_padre = ? AND id_paso = ?";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("ii", $idParent, $idStep);
        $prepare->execute();
        $result = $prepare->get_result();

        $step = -1;
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $step = $row['num_paso'];
        }

        $prepare->close();
        disconnect($conn);

        return $step == getLastStep($idParent);
    }
    
   // Consulta todas las actividades para el desplegable del profesor
    function getAllActivities(bool $soloConPrincipal = false): array {
        $conn = connect();

        if ($soloConPrincipal) {
            $stmt = "SELECT DISTINCT a.id_actividad, a.nombre_actividad, a.descripcion 
                    FROM agenda.actividad a
                    INNER JOIN agenda.asignacion_actividad aa ON a.id_actividad = aa.id_actividad
                    WHERE aa.principal = 1 
                    ORDER BY a.nombre_actividad ASC;";
        } else {
            $stmt = "SELECT id_actividad, nombre_actividad, descripcion 
                    FROM agenda.actividad 
                    ORDER BY nombre_actividad ASC;";
        }

        $result = $conn->query($stmt);

        $activities = array();
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $activities[] = $row;
            }
        }

        if ($result) {
            $result->close();
        }
        disconnect($conn);

        return $activities;
    }

    function getActivitiesByCreator($creatorId, $onlyMain = false) {
        $conn = connect();

        if ($onlyMain) {
            $stmt = "SELECT a.id_actividad, a.nombre_actividad
                     FROM agenda.actividad a
                     INNER JOIN agenda.crea c ON a.id_actividad = c.id_actividad
                     WHERE c.id_creador = ?
                       AND a.id_actividad NOT IN (
                           SELECT id_paso FROM agenda.paso_actividad WHERE id_paso IS NOT NULL
                       )
                     ORDER BY a.nombre_actividad ASC;";
        } else {
            $stmt = "SELECT a.id_actividad, a.nombre_actividad
                     FROM agenda.actividad a
                     INNER JOIN agenda.crea c ON a.id_actividad = c.id_actividad
                     WHERE c.id_creador = ?
                     ORDER BY a.nombre_actividad ASC;";
        }

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $creatorId);
        $prepare->execute();
        $result = $prepare->get_result();

        $activities = array();
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $activities[] = $row;
            }
        }

        if ($result) {
            $result->close();
        }
        $prepare->close();
        disconnect($conn);

        return $activities;
    }

    // Comprueba si existe una actividad por su ID
    function activityExistsById($activityId) {
        $conn = connect();

        $stmt = "SELECT COUNT(*) AS total 
                 FROM agenda.actividad 
                 WHERE id_actividad = ?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $activityId);
        $prepare->execute();
        $result = $prepare->get_result();

        $count = 0;
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = (int)$row["total"];
        }

        $prepare->close();
        disconnect($conn);

        return $count > 0;
    }

    // Asignación actividad -------------------------------------------------------------------------------
   
    
    
    // Obtiene los estudiantes asignados a una actividad (filtros opcionales de fecha y rango horario).
    function getActivityStudents(int $activityId, ?string $date = null, ?string $startTime = null, ?string $endTime = null, bool $soloPrincipales = true): array {
        $conn = connect();
        $sql = "SELECT DISTINCT u.id_usuario, u.nombre_usuario, aa.principal
                FROM agenda.usuario u
                INNER JOIN agenda.asignacion_actividad aa ON u.id_usuario = aa.id_usuario
                WHERE aa.id_actividad = ? 
                AND u.categoria_usuario = 'estudiante'";
        $types = "i";
        $params = [$activityId];

        // Si $soloPrincipales es true, añade la condición para traer solo las principales
        if ($soloPrincipales) {
            $sql .= " AND aa.principal = 1";
        }

        if ($date) {
            $sql .= " AND aa.fecha = ?";
            $types .= "s";
            $params[] = $date;
        }
        if ($startTime && $endTime) {
            $sql .= " AND aa.hora_inicio >= ? AND aa.hora_fin <= ?";
            $types .= "ss";
            $params[] = $startTime;
            $params[] = $endTime;
        }

        $prepare = $conn->prepare($sql . " ORDER BY u.nombre_usuario ASC;");
        $prepare->bind_param($types, ...$params);
        $prepare->execute();
        $result = $prepare->get_result();

        $students = [];
        while ($row = $result->fetch_assoc()) {
            $row['id_usuario'] = (int) $row['id_usuario'];
            if (isset($row['principal'])) {
                $row['principal'] = (int) $row['principal'];
            }
            $students[] = $row;
        }

        $prepare->close();
        disconnect($conn);
        return $students;
    }
    // Consulta las actividades asignadas a un estudiante en un intervalo de fechas (diario o semanal)
    function getStudentActivitiesByDateRange($userId, $startDate, $endDate) {
        $conn = connect();

        $stmt = "SELECT 
                    a.id_actividad, 
                    a.nombre_actividad, 
                    a.descripcion, 
                    TO_BASE64(a.img) AS img,
                    aa.fecha, 
                    aa.hora_inicio, 
                    aa.hora_fin
                FROM agenda.actividad a
                INNER JOIN agenda.asignacion_actividad aa ON a.id_actividad = aa.id_actividad
                WHERE aa.id_usuario = ? AND aa.fecha BETWEEN ? AND ?
                ORDER BY aa.fecha ASC, aa.hora_inicio ASC;";

        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("iss", $userId, $startDate, $endDate);
        $prepare->execute();
        $result = $prepare->get_result();

        $activities = array();
        while ($row = $result->fetch_assoc()) {
            $row['id_actividad'] = (int)$row['id_actividad'];
            $activities[] = $row;
        }
        

        $prepare->close();
        disconnect($conn);

        return $activities;
    }

    // Comprueba si esa asignación exacta (usuario, actividad, fecha y hora) ya existe
    function assignmentExists($userId, $activityId, $date, $startTime) {
        $conn = connect();
        
        $stmt = "SELECT COUNT(*) AS total 
                FROM agenda.asignacion_actividad 
                WHERE id_usuario = ? AND id_actividad = ? AND fecha = ? AND hora_inicio = ?;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("iiss", $userId, $activityId, $date, $startTime);
        $prepare->execute();
        $result = $prepare->get_result();

        $count = 0;
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $count = (int)$row["total"];
        }

        $prepare->close();
        disconnect($conn);

        return $count > 0;
    }

    // Obtiene las tareas asignadas a un estudiante en una fecha concreta
    function getStudentActivitiesDetailsByDate($userId, $date){
        $conn = connect();
        
        $stmt = "SELECT id_actividad, hora_inicio, hora_fin, completada
                FROM agenda.asignacion_actividad 
                WHERE id_usuario = ? AND fecha=? AND principal=1
                ORDER BY hora_inicio ASC;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("is", $userId, $date);
        $prepare->execute();
        $result = $prepare->get_result();

        $activitiesPre = array();
        while ($row = $result->fetch_assoc()) {
            $activitiesPre[] = array(
                'id' => $row["id_actividad"],
                'fecha' => $date,
                'hora_inicio' => $row["hora_inicio"],
                'hora_fin' => $row["hora_fin"],
                'completada' => $row["completada"]
            );
        }

        $prepare->close();
        disconnect($conn);

        $activities = array();
        foreach ($activitiesPre as $a){
            $activities[] = array_merge($a, getActivityDetail($a['id']));
        }

        return $activities;
    }
    function getLoginPictograms() {
    $conn = connect();

    $sql = "SELECT id_pictograma, nombre, imagen FROM agenda.pictograma_login ORDER BY id_pictograma ASC";
    $result = $conn->query($sql);

    $pictogramas = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $pictogramas[] = [
                'id_pictograma' => (int) $row['id_pictograma'],
                'nombre'        => $row['nombre'],
                'imagen'        => !empty($row['imagen']) ? construirDataUriImagen($row['imagen']) : ''
            ];
        }
    }

    disconnect($conn);
    return $pictogramas;
}

function getStudentPasswordSequence($studentId) {
    $conn = connect();

    $stmt = $conn->prepare("SELECT contraseña FROM agenda.usuario WHERE id_usuario = ? AND categoria_usuario = 'estudiante' LIMIT 1");
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    $secuencia = [];
    if ($result && $row = $result->fetch_assoc()) {
        $pass = trim((string) ($row['contraseña'] ?? ''));
        if ($pass !== '') {
            $secuencia = array_values(array_filter(explode('-', $pass), fn($v) => $v !== ''));
        }
    }

    $stmt->close();
    disconnect($conn);
    return $secuencia;
}
    function getStudentPasswordLength($studentId) {
        $conn = connect();

        $stmt = $conn->prepare("SELECT contraseña FROM agenda.usuario WHERE id_usuario = ? AND categoria_usuario = 'estudiante' LIMIT 1");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();

        $longitud = 3; // valor por defecto
        if ($result && $row = $result->fetch_assoc()) {
            $pass = trim((string) ($row['contraseña'] ?? ''));
            if ($pass !== '') {
                if (str_starts_with($pass, '[')) {
                    
                    $hashes = json_decode($pass, true);
                    if (is_array($hashes) && !empty($hashes)) {
                        $longitud = count($hashes);
                    }
                } elseif (strpos($pass, ':') !== false) {
                    
                    [$len] = explode(':', $pass, 2);
                    if (ctype_digit($len)) {
                        $longitud = max(1, (int)$len);
                    }
                } elseif (!str_starts_with($pass, '$2')) {
                  
                    $partes = array_filter(explode('-', $pass), fn($v) => $v !== '');
                    $longitud = max(1, count($partes));
                }
            }
        }

        $stmt->close();
        disconnect($conn);
        return $longitud;
    }
    // valida si la fecha y horas de una actividad se solapan con la de una ya asignada
    function validTime($userId, $date, $startTime, $endTime){
        $conn = connect();
        
        $stmt = "SELECT hora_inicio, hora_fin  
                FROM agenda.asignacion_actividad 
                WHERE id_usuario = ? AND fecha=? AND principal=1;";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("is", $userId, $date);
        $prepare->execute();
        $result = $prepare->get_result();

        $times = array();
        while ($row = $result->fetch_assoc()) {
            $times[] = array(
                'start' => $row["hora_inicio"],
                'end' => $row["hora_fin"]
            );
        }

        $prepare->close();
        disconnect($conn);

        foreach ($times as $time){
            $start = timeToSeconds($time['start']);
            $end   = timeToSeconds($time['end']);
            $newStart = timeToSeconds($startTime);
            $newEnd   = timeToSeconds($endTime);

            if($start < $newStart && $newStart < $end){
                return false;
            } else if($start < $newEnd && $newEnd < $end){
                return false;
            } else if($newStart < $start && $end < $newEnd){
                return false;
            } else if($newStart == $start || $end == $newEnd){
                return false;
            }
        }

        return true;
    }

    // Función auxiliar para pasar una marca de tiempo a segundos
    function timeToSeconds($time){
        sscanf($time, "%d:%d:%d", $h, $m, $s);
        return ($h * 3600) + ($m * 60) + $s;
    }

    // Preferencias ---------------------------------------------------------------------------------------
    // Consulta las preferencias de un estudiante dado su ID
    function getStudentPreferences($userId) {
        $conn = connect();

        $stmt = "SELECT p.id_preferencia, p.formato_visual, p.permite_vista_semanal, p.permitir_tiempo, p.paleta_color 
                 FROM agenda.preferencia p 
                 INNER JOIN agenda.configura c ON p.id_preferencia = c.id_preferencia 
                 WHERE c.id_usuario = ?;";
        
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("i", $userId);
        $prepare->execute();
        $result = $prepare->get_result();

        $preferences = null;
        if ($result->num_rows > 0) {
            $preferences = $result->fetch_assoc();
            $preferences['id_preferencia']        = (int)$preferences['id_preferencia'];
            $preferences['permite_vista_semanal'] = (int)$preferences['permite_vista_semanal'];
            $preferences['permitir_tiempo']       = (int)$preferences['permitir_tiempo'];
            $preferences['paleta_color']          = $preferences['paleta_color'] !== null ? (string)$preferences['paleta_color'] : null;
        }

        $prepare->close();
        disconnect($conn);

        return $preferences;
    }

    // Devuelve el Id de una preferencia si esta existe, si no, devuelve -1
    function getPreferenceId($visualFormat, $allowWeeklyView = 1, $allowTime = 0, $colorPalette = 'azul'){
        $conn = connect();

        if($colorPalette === null){
            $stmt = "SELECT id_preferencia 
                    FROM agenda.preferencia   
                    WHERE formato_visual = ? and permite_vista_semanal = ? and permitir_tiempo = ?;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("sii", $visualFormat, $allowWeeklyView, $allowTime);
        } else {
            $stmt = "SELECT id_preferencia 
                    FROM agenda.preferencia   
                    WHERE formato_visual = ? and permite_vista_semanal = ? and permitir_tiempo = ? and paleta_color = ?;";
            $prepare = $conn->prepare($stmt);
            $prepare->bind_param("siis", $visualFormat, $allowWeeklyView, $allowTime, $colorPalette);
        }
        
        $prepare->execute();
        $result = $prepare->get_result();

        $preferenceId = -1;
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $preferenceId = $row['id_preferencia'];   
        }

        $prepare->close();
        disconnect($conn);

        return $preferenceId;
    }

    function getNextPreferenceId(){
        $conn = connect();

        $stmt = "SELECT MAX(id_preferencia) FROM agenda.preferencia;";
        $result = $conn->query($stmt);
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $idusr = $row["MAX(id_preferencia)"];
        }
        $result->close();
        $idusr++;

        disconnect($conn);

        return $idusr;
    }

    // Devuelve las paletas de color
    function getAllColorPalettes() {
        $conn = connect();
        $palettes = [];

        $sql = 'SELECT DISTINCT paleta_color FROM agenda.preferencia WHERE paleta_color IS NOT NULL AND paleta_color != "" ORDER BY paleta_color ASC;';
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $palettes[] = (string) $row['paleta_color'];
            }
            $result->free();
        }

        disconnect($conn);

        return $palettes;
    }

    // Formato visual --------------------------------------------------------------------------------------
    // Obtiene todos los formatos disponibles en la BD
    function getAllFormats(){
        $conn = connect();

        $stmt = "SELECT tipo FROM agenda.formato_visual;";
        $result = $conn->query($stmt);

        $formats = array();
        while ($row = $result->fetch_assoc()) {
            $formats[] = $row["tipo"];
        }
        $result->close();
        
        disconnect($conn);

        return $formats;
    }


// Inserciones =============================================================================================================

    // Usuario --------------------------------------------------------------------------------------
    // Crea un nuevo usuario de cualquier categoría en la base de datos si no existe y la categoría esta en la base de datos

    function insertUser($name, $pass, $category, $img = '', $passType = null){
        if(userExists($name)) return 200;
        if(!categoryExists($category)) return 303;

        $conn = connect();
        if($img == '') $stmt = $conn->prepare("INSERT INTO agenda.usuario(id_usuario, nombre_usuario, contraseña, categoria_usuario, estado_usuario) VALUES (?, ?, ?, ?, ?);");
        else $stmt = $conn->prepare("INSERT INTO agenda.usuario(id_usuario, nombre_usuario, contraseña, categoria_usuario, estado_usuario, foto) VALUES (?, ?, ?, ?, ?, ?);");

        $idusr = getNextUserID();

       if ($passType === 'pictograma') {
            $partes = array_values(array_filter(explode('-', trim((string)$pass)), fn($v) => $v !== ''));
            $hashes = array_map(fn($p) => password_hash($p, PASSWORD_DEFAULT), $partes);
            $pass = json_encode($hashes);
        } else {
            $pass = password_hash($pass, PASSWORD_DEFAULT);
        }

        $bool = 1;

        if($img == '') $stmt->bind_param("issss", $idusr, $name, $pass, $category, $bool);
        else $stmt->bind_param("isssss", $idusr, $name, $pass, $category, $bool, $img);

        $stmt->execute();

        $stmt->close();
        disconnect($conn);

        return 0;
    }
    // Crea un nuevo usuario de la categoría "estudiante" en la base de datos si no existe
    function insertStudent($name, $pass, $passType, $img = ''){
        $result = insertUser($name, $pass, "estudiante", $img, $passType);
        if($result === 0){
            $defaultWeeklyView = ($passType === 'pictograma') ? 0 : 1;
            $defaultAllowTime  = 0;
            $defaultColor      = 'azul';
            if(saveStudentPreferences(getUserID($name), $passType, $defaultWeeklyView, $defaultAllowTime, $defaultColor)) return 0;
            else return 100;
        } else {
            return $result;
        }
    }

    // Crea un nuevo usuario de la categoría "familia" en la base de datos si no existe
    function insertFamily($name, $pass, $img = ''){
        return insertUser($name, $pass, "familia", $img);
    }

    // Crea un nuevo usuario de la categoría "profesor" en la base de datos si no existe
    function insertTeacher($name, $pass, $img = ''){
        return insertUser($name, $pass, "profesor", $img);
    }

    // Crea un nuevo usuario de la categoría "administrador" en la base de datos si no existe
    function insertAdmin($name, $pass, $img = ''){
        return insertUser($name, $pass, "administrador", $img);
    }

    // Grupo --------------------------------------------------------------------------------------
    // Crea un nuevo grupo con el nombre dado en la base de datos si no existe
    function insertGroup($name, $img = ''){
        if(groupExists($name)) return false;

        $conn = connect();
        if($img == '') $stmt = $conn->prepare("INSERT INTO agenda.grupo(id_grupo, nombre_grupo) VALUES (?, ?);");
        else $stmt = $conn->prepare("INSERT INTO agenda.grupo(id_grupo, nombre_grupo, imagen) VALUES (?, ?, ?);");

        $idgrp = getNextGroupID();

        if($img == '') $stmt->bind_param("is", $idgrp, $name);
        else $stmt->bind_param("iss", $idgrp, $name, $img);

        $stmt->execute();

        $stmt->close();
        disconnect($conn);

        return true;
    }

    // Relación pertenece --------------------------------------------------------------------------
    // Crea una asociación usuario-grupo en la base de datos si ambos (usuario y grupo) existen y el usuario es un profesor o un estudiante
    function insertUsrBelongsToGrp($userName, $groupName){
        $idusr = getUserID($userName);
        $idgrp = getGroupID($groupName);

        return insertUsrBelongsToGrpById($idusr, $idgrp);
    }

    function insertUsrBelongsToGrpById($idusr, $idgrp){
        if($idusr < 0) return 300;                                                   // Usuario inexistente
        if($idgrp < 0) return 301;                                                   // Grupo inexistente
        if(belongsToExists($idusr, $idgrp)) return 201;                              // Relación existente
        $userCategory = getUserCategoryById($idusr);
        if($userCategory != "estudiante" && $userCategory != "profesor") return 400; // Categoría inválida

        $conn = connect();
        $stmt = $conn->prepare("INSERT INTO agenda.pertenece(id_usuario, id_grupo) VALUES (?, ?);");

        $stmt->bind_param("ii", $idusr, $idgrp);
        $stmt->execute();

        $stmt->close();
        disconnect($conn);

        return 0;
    }

    // Relación asociación --------------------------------------------------------------------------
    // Crea una asociación estudiante-responsable en la base de datos si ambos existen. El primer ID debe ser de un "estudiante" y el segundo de un "profesor" o "familia"
    function insertUsrAssoc($idstd, $idothr){
        if($idstd == $idothr) return 400;                                              // Ambos usuario son el mismo
        if($idstd < 0 || $idothr < 0) return 300;                                      // Alguno de los usuarios no existe
        if(assocToExists($idstd, $idothr)) return 202;                                 // Asociación existente
        $studentCategory = getUserCategoryById($idstd);
        if($studentCategory != "estudiante") return 400;                               // Primer id es de categoría inválida
        $otherCategory = getUserCategoryById($idothr);
        if($otherCategory != "profesor" && $otherCategory != "familia") return 400;    // Segundo id es de categoría inválida

        $conn = connect();
        $stmt = $conn->prepare("INSERT INTO agenda.asociado(id_estudiante, id_responsable) VALUES (?, ?);");

        $stmt->bind_param("ii", $idstd, $idothr);
        $stmt->execute();

        $stmt->close();
        disconnect($conn);

        return 0;
    }

    // Crea una asociación estudiante-responsable en la base de datos si ambos existen. El primer nombre debe ser de un "estudiante" y el segundo de un "profesor" o "familia"
    function insertUsrAssocByName($studentName, $otherName){
        $idstd  = getUserID($studentName);
        $idothr = getUserID($otherName);

        return insertUsrAssoc($idstd, $idothr);
    }

    // Actividades ----------------------------------------------------------------------------------
    // HU-P3: Crear actividad (Profesor)
    // Crea una nueva actividad y devuelve su id_actividad (o false si falla)
    function createActivity($activityName, $description, $image = null) {
        $conn = connect();

        $stmt = "INSERT INTO agenda.actividad (nombre_actividad, descripcion, img) VALUES (?, ?, ?);";
        $prepare = $conn->prepare($stmt);

        $null = NULL;
        $prepare->bind_param("ssb", $activityName, $description, $null);

        if ($image !== null) {
            $prepare->send_long_data(2, $image); // Índice 2 = tercer parámetro (img)
        }

        $executed = $prepare->execute();
        $newId = $executed ? $conn->insert_id : false;

        $prepare->close();
        disconnect($conn);

        return $newId;
    }

    // Asignación actividades --------------------------------------------------------------------------
    // Inserta la asignación de la actividad al alumno en una fecha y tramo horario
    function insertActivityAssignment($userId, $activityId, $date, $startTime, $endTime, $main = 0) {
    if (assignmentExists($userId, $activityId, $date, $startTime)) {
        return false;
    }

    // Comprueba solapamiento solo en la actividad principal ($main === 1)
    if ((int) $main === 1 && !validTime($userId, $activityId, $date, $startTime, $endTime)) {
        return false;
    }

    $conn = connect();

    $stmt = "INSERT INTO agenda.asignacion_actividad (id_usuario, id_actividad, fecha, hora_inicio, hora_fin, principal) 
             VALUES (?, ?, ?, ?, ?, ?);";
    $prepare = $conn->prepare($stmt);
    $prepare->bind_param("iisssi", $userId, $activityId, $date, $startTime, $endTime, $main);
    $result = $prepare->execute();

    $prepare->close();
    disconnect($conn);

    if ($result && (int) $main === 1) {
        $steps = getActivitySteps($activityId);
        foreach ($steps as $step) {
            insertActivityAssignment($userId, $step['id_paso'], $date, $startTime, $endTime, 0);
        }
    }

    return $result;
}

function insertActivityCreator($creatorId, $activityId) {
    $conn = connect();
    $prepare = $conn->prepare("INSERT INTO agenda.crea (id_creador, id_actividad) VALUES (?, ?);");
    $prepare->bind_param("ii", $creatorId, $activityId);
    $ok = $prepare->execute();
    $prepare->close();
    disconnect($conn);
    return $ok;
}

function insertActivityStep($parentId, $stepNum, $stepActivityId) {
    $conn = connect();
    $prepare = $conn->prepare("INSERT INTO agenda.paso_actividad (id_padre, num_paso, id_paso) VALUES (?, ?, ?);");
    $prepare->bind_param("iii", $parentId, $stepNum, $stepActivityId);
    $ok = $prepare->execute();
    $prepare->close();
    disconnect($conn);
    return $ok;
}

    // Marcar actividad identificada por un id, como completada para un estudiante, con una fecha y hora de inicio dadas
    function checkAssignment($userId, $activityId, $date, $startTime){
        // No puede alterar una asignación inexistente
        if (!assignmentExists($userId, $activityId, $date, $startTime)) {
            return false;
        }

        // Obtenemos sus pasos (si la tarea se completa sus pasos también)
        $pasos = getActivitySteps($activityId);
        foreach ($pasos as $paso){
            checkAssignment($userId, $paso['id_paso'], $date, $startTime);
        }

        $conn = connect();

        $stmt = "UPDATE agenda.asignacion_actividad SET completada=1 
                WHERE id_usuario=? AND id_actividad=? AND fecha=? AND hora_inicio=?;";
        $prepare = $conn->prepare($stmt);

        $prepare->bind_param("iiss", $userId, $activityId, $date, $startTime);

        $executed = $prepare->execute();

        $prepare->close();
        disconnect($conn);

        return $executed;
    }


    //Preferencias ---------------------------------------------------------------------------------------
    // Crea o actualiza las preferencias de un estudiante ('picto' o 'texto')
    function saveStudentPreferences($userId, $visualFormat, $allowWeeklyView = 1, $allowTime = 0, $colorPalette = 'azul') {
        if (!in_array($visualFormat, getAllFormats(), true)) {
            return false;
        }

        // Buscar si ya existe esa combinación exacta en el catálogo de preferencias
        $existingPreferenceId = getPreferenceId($visualFormat, $allowWeeklyView, $allowTime, $colorPalette);
        $conn = connect();

        if ($existingPreferenceId !== -1) {
            // Comprobar si el estudiante ya tiene una preferencia asignada
            $stmtCheck = "SELECT id_usuario FROM agenda.configura WHERE id_usuario = ?;";
            $prepareCheck = $conn->prepare($stmtCheck);
            $prepareCheck->bind_param("i", $userId);
            $prepareCheck->execute();
            $hasRow = $prepareCheck->get_result()->num_rows > 0;
            $prepareCheck->close();

            if ($hasRow) {
                $stmtConf = "UPDATE agenda.configura SET id_preferencia = ? WHERE id_usuario = ?;";
                $prepare = $conn->prepare($stmtConf);
                $prepare->bind_param("ii", $existingPreferenceId, $userId);
            } else {
                $stmtConf = "INSERT INTO agenda.configura (id_usuario, id_preferencia) VALUES (?, ?);";
                $prepare = $conn->prepare($stmtConf);
                $prepare->bind_param("ii", $userId, $existingPreferenceId);
            }

            $ok = $prepare->execute();
            $prepare->close();
            disconnect($conn);
            return $ok;
        }

        $newPrefId = getNextPreferenceId();
        $stmt = "INSERT INTO agenda.preferencia (id_preferencia, formato_visual, permite_vista_semanal, permitir_tiempo, paleta_color)
                VALUES (?, ?, ?, ?, ?);";
        $prepare = $conn->prepare($stmt);
        $prepare->bind_param("isiss", $newPrefId, $visualFormat, $allowWeeklyView, $allowTime, $colorPalette);
        $ok = $prepare->execute();
        $prepare->close();

        if ($ok && $newPrefId) {
            $stmtCheck = "SELECT id_usuario FROM agenda.configura WHERE id_usuario = ?;";
            $prepareCheck = $conn->prepare($stmtCheck);
            $prepareCheck->bind_param("i", $userId);
            $prepareCheck->execute();
            $hasRow = $prepareCheck->get_result()->num_rows > 0;
            $prepareCheck->close();

            if ($hasRow) {
                $stmtConf = "UPDATE agenda.configura SET id_preferencia = ? WHERE id_usuario = ?;";
                $prepareConf = $conn->prepare($stmtConf);
                $prepareConf->bind_param("ii", $newPrefId, $userId);
            } else {
                $stmtConf = "INSERT INTO agenda.configura (id_usuario, id_preferencia) VALUES (?, ?);";
                $prepareConf = $conn->prepare($stmtConf);
                $prepareConf->bind_param("ii", $userId, $newPrefId);
            }

            $ok = $prepareConf->execute();
            $prepareConf->close();
        }

        disconnect($conn);
        return $ok;
    }
    
?>
