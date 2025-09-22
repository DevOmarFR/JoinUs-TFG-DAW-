<?php
/**
 * Controlador para Solicitar Unirse a un Grupo - Join Us
 *
 * Este controlador maneja el proceso de solicitud para unirse a un grupo privado.
 * Los usuarios pueden enviar solicitudes para unirse a grupos que no son públicos,
 * y estas solicitudes deben ser aprobadas por los administradores del grupo.
 *
 * El controlador realiza varias comprobaciones antes de crear la solicitud:
 * 1. Verifica que el grupo exista y sea privado
 * 2. Verifica que el usuario no haya enviado ya una solicitud pendiente
 * 3. Verifica que el usuario no sea ya miembro del grupo
 *
 * Además, crea notificaciones para todos los administradores del grupo
 * informándoles sobre la nueva solicitud.
 */

/**
 * Inicialización de la sesión
 * 
 * Se inicia la sesión si no está activa para acceder a los datos del usuario
 * y almacenar mensajes de retroalimentación
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario haya iniciado sesión antes de permitir
 * el envío de solicitudes. Si no está autenticado, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario
 * 
 * Se verifica que la solicitud sea de tipo POST y que incluya el ID del grupo
 * al que el usuario desea unirse
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grupo_id'])) {
    try {
        /**
         * Carga de dependencias
         * 
         * Se incluyen los archivos necesarios para la conexión a la base de datos
         * y los modelos que se utilizarán para procesar la solicitud
         */
        require_once __DIR__ . '/../Config/Database.php';
        require_once __DIR__ . '/../Modelo/Grupo.php';
        require_once __DIR__ . '/../Modelo/Notificacion.php';
        
        /**
         * Conexión a la base de datos
         * 
         * Se establece la conexión con la base de datos para realizar
         * las operaciones necesarias para procesar la solicitud
         */
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Inicialización de los modelos
         * 
         * Se crean instancias de los modelos Grupo y Notificacion que se
         * utilizarán para obtener información y crear notificaciones
         */
        $grupo = new \Modelo\Grupo($db);
        $notificacion = new \Modelo\Notificacion($db);
        
        /**
         * Obtención de datos del formulario y sesión
         * 
         * Se recupera el ID del grupo del formulario y el ID del usuario
         * de la sesión actual para procesar la solicitud
         */
        $grupo_id = $_POST['grupo_id'];
        $usuario_id = $_SESSION['usuario']['id'];
        
        /**
         * Verificación de la existencia del grupo
         * 
         * Se comprueba que el grupo exista en la base de datos.
         * Si no existe, se muestra un mensaje de error y se redirige al usuario.
         */
        $grupo_info = $grupo->obtenerPorId($grupo_id);
        if (!$grupo_info) {
            $_SESSION['mensaje'] = "El grupo no existe.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=grupos-publicos');
            exit();
        }
        
        /**
         * Obtención del nombre del grupo
         * 
         * Se consulta directamente la base de datos para obtener el nombre
         * del grupo, que se utilizará en las notificaciones
         */
        $query_grupo = "SELECT nombre FROM grupos WHERE id = :grupo_id";
        $stmt_grupo = $db->prepare($query_grupo);
        $stmt_grupo->bindParam(':grupo_id', $grupo_id);
        $stmt_grupo->execute();
        $grupo_data = $stmt_grupo->fetch(PDO::FETCH_ASSOC);
        $nombre_grupo = $grupo_data['nombre'];
        
        /**
         * Actualización del objeto grupo
         * 
         * Se asignan los datos obtenidos al objeto grupo para
         * asegurar que tenga toda la información necesaria
         */
        $grupo->id = $grupo_id;
        $grupo->nombre = $nombre_grupo;
        
        /**
         * Verificación del tipo de grupo
         * 
         * Se comprueba si el grupo es público, en cuyo caso no es necesario
         * enviar una solicitud para unirse (se puede unir directamente)
         */
        if ($grupo_info['es_publico'] == 1) {
            $_SESSION['mensaje'] = "No es necesario solicitar unirse a un grupo público.";
            $_SESSION['mensaje_tipo'] = "warning";
            header('Location: index.php?page=grupos-publicos');
            exit();
        }
        
        /**
         * Verificación de solicitud pendiente
         * 
         * Se comprueba si el usuario ya ha enviado una solicitud pendiente
         * para unirse a este grupo, evitando solicitudes duplicadas
         */
        $query = "SELECT * FROM solicitudes_grupo 
                 WHERE usuario_id = :usuario_id 
                 AND grupo_id = :grupo_id 
                 AND estado = 'pendiente'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->execute();
        
        /**
         * Manejo de solicitud duplicada
         * 
         * Si ya existe una solicitud pendiente, se informa al usuario
         * y se redirige a la página de grupos públicos
         */
        if ($stmt->rowCount() > 0) {
            $_SESSION['mensaje'] = "Ya has enviado una solicitud para unirte a este grupo.";
            $_SESSION['mensaje_tipo'] = "warning";
            header('Location: index.php?page=grupos-publicos');
            exit();
        }
        
        /**
         * Verificación de membresía existente
         * 
         * Se comprueba si el usuario ya es miembro del grupo,
         * en cuyo caso no es necesario enviar una solicitud
         */
        $query = "SELECT * FROM usuario_grupo 
                 WHERE usuario_id = :usuario_id 
                 AND grupo_id = :grupo_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->execute();
        
        /**
         * Manejo de membresía existente
         * 
         * Si el usuario ya es miembro del grupo, se le informa
         * y se redirige a la página de grupos públicos
         */
        if ($stmt->rowCount() > 0) {
            $_SESSION['mensaje'] = "Ya eres miembro de este grupo.";
            $_SESSION['mensaje_tipo'] = "warning";
            header('Location: index.php?page=grupos-publicos');
            exit();
        }
        
        /**
         * Creación de la solicitud en la base de datos
         * 
         * Se inserta un nuevo registro en la tabla solicitudes_grupo con
         * el estado 'pendiente' para que los administradores la procesen
         */
        $query = "INSERT INTO solicitudes_grupo (usuario_id, grupo_id, fecha_solicitud, estado) 
                 VALUES (:usuario_id, :grupo_id, NOW(), 'pendiente')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->execute();
        $solicitud_id = $db->lastInsertId();
        
        /**
         * Obtención de información del usuario solicitante
         * 
         * Se consulta el nombre completo del usuario que realiza la solicitud
         * para incluirlo en las notificaciones a los administradores
         */
        $query = "SELECT nombre_completo FROM usuarios WHERE id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        /**
         * Obtención de los administradores del grupo
         * 
         * Se consultan todos los usuarios que tienen el rol de administrador
         * en el grupo para enviarles notificaciones sobre la solicitud
         */
        $query = "SELECT u.id FROM usuarios u
                 JOIN usuario_grupo ug ON u.id = ug.usuario_id
                 WHERE ug.grupo_id = :grupo_id AND ug.es_administrador = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->execute();
        $administradores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        /**
         * Creación de notificaciones para los administradores
         * 
         * Se crea una notificación para cada administrador del grupo
         * informándoles sobre la nueva solicitud de unión
         */
        foreach ($administradores as $admin) {
            /**
             * Configuración de la notificación
             * 
             * Se establecen los datos de la notificación: destinatario, tipo,
             * referencia (ID de la solicitud) y mensaje personalizado
             */
            $notificacion->usuario_id = $admin['id'];
            $notificacion->tipo = 'solicitud_grupo';
            $notificacion->referencia_id = $solicitud_id;
            $notificacion->mensaje = $usuario['nombre_completo'] . ' ha solicitado unirse al grupo "' . $nombre_grupo . '"';
            $notificacion->crear();
            
            /**
             * Registro de información para depuración
             * 
             * Se registran datos relevantes en el log para facilitar
             * la depuración en caso de problemas
             */
            error_log("Nombre del grupo: " . $nombre_grupo);
            error_log("Mensaje de notificación: " . $notificacion->mensaje);
        }
        
        /**
         * Mensaje de confirmación para el usuario
         * 
         * Se prepara un mensaje de éxito informando al usuario que su solicitud
         * ha sido enviada y que recibirá una notificación cuando sea procesada
         */
        $_SESSION['mensaje'] = "Tu solicitud para unirte al grupo ha sido enviada. Recibirás una notificación cuando sea procesada.";
        $_SESSION['mensaje_tipo'] = "success";
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones de la base de datos
         * 
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante las operaciones con la base de datos
         */
        error_log("Error al procesar la solicitud: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico para el usuario, ocultando
         * los detalles técnicos del error por razones de seguridad
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar tu solicitud.";
        $_SESSION['mensaje_tipo'] = "danger";
    }
    
    /**
     * Redirección final
     * 
     * Se redirige al usuario a la página de grupos públicos donde
     * podrá ver el mensaje de éxito o error
     */
    header('Location: index.php?page=grupos-publicos');
    exit();
} else {
    /**
     * Manejo de acceso directo al controlador
     * 
     * Si se intenta acceder al controlador sin enviar el formulario correctamente,
     * se redirige al usuario a la página de grupos públicos
     */
    header('Location: index.php?page=grupos-publicos');
    exit();
}
