<?php
/**
 * Controlador de Procesamiento de Solicitudes - Join Us
 *
 * Este controlador maneja el proceso de aprobación o rechazo de solicitudes de usuarios
 * para unirse a un grupo. Solo los administradores del grupo pueden procesar estas solicitudes.
 *
 * El flujo principal incluye:
 * 1. Verificación de autenticación del usuario
 * 2. Verificación de que el usuario sea administrador del grupo
 * 3. Procesamiento de la solicitud (aprobar o rechazar)
 * 4. Creación de notificaciones para el solicitante
 * 5. Eliminación de la solicitud procesada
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
 * Se comprueba que el usuario haya iniciado sesión antes de procesar
 * cualquier solicitud. Si no está autenticado, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario
 * 
 * Se verifica que se haya enviado el formulario correctamente con los
 * parámetros necesarios: ID de la solicitud y acción a realizar
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitud_id']) && isset($_POST['accion'])) {
    try {
        /**
         * Carga de dependencias
         * 
         * Se incluyen los archivos necesarios para la conexión a la base de datos
         * y los modelos que se utilizarán durante el proceso
         */
        require_once __DIR__ . '/../Config/Database.php';
        require_once __DIR__ . '/../Modelo/Grupo.php';
        require_once __DIR__ . '/../Modelo/Notificacion.php';
        
        /**
         * Conexión a la base de datos
         * 
         * Se establece la conexión con la base de datos para realizar
         * las operaciones necesarias durante el proceso
         */
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Obtención de datos del formulario
         * 
         * Se extraen los datos necesarios del formulario POST y de la sesión:
         * - ID de la solicitud a procesar
         * - Acción a realizar (aprobar o rechazar)
         * - ID del usuario administrador que está procesando la solicitud
         */
        $solicitud_id = $_POST['solicitud_id'];
        $accion = $_POST['accion']; // 'aprobar' o 'rechazar'
        $usuario_id = $_SESSION['usuario']['id'];
        
        /**
         * Verificación de la existencia de la solicitud
         * 
         * Se consulta la base de datos para obtener los detalles de la solicitud,
         * incluyendo información sobre el grupo y el usuario solicitante.
         * Solo se consideran válidas las solicitudes en estado 'pendiente'.
         */
        $query = "SELECT s.*, g.id as grupo_id, g.nombre as nombre_grupo, u.nombre_completo as nombre_solicitante 
                 FROM solicitudes_grupo s
                 JOIN grupos g ON s.grupo_id = g.id
                 JOIN usuarios u ON s.usuario_id = u.id
                 WHERE s.id = :solicitud_id AND s.estado = 'pendiente'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':solicitud_id', $solicitud_id);
        $stmt->execute();
        
        /**
         * Validación de la solicitud
         * 
         * Si la solicitud no existe o ya ha sido procesada, se informa al usuario
         * y se redirige a la página de invitaciones pendientes
         */
        if ($stmt->rowCount() === 0) {
            $_SESSION['mensaje'] = "La solicitud no existe o ya ha sido procesada.";
            $_SESSION['mensaje_tipo'] = "warning";
            header('Location: index.php?page=invitaciones-pendientes');
            exit();
        }
        
        /**
         * Obtención de datos de la solicitud
         * 
         * Se recuperan todos los datos de la solicitud para su procesamiento
         */
        $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);
        
        /**
         * Verificación de permisos de administrador
         * 
         * Se comprueba que el usuario que está procesando la solicitud
         * sea administrador del grupo al que se quiere unir el solicitante
         */
        $query = "SELECT * FROM usuario_grupo 
                 WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND es_administrador = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':grupo_id', $solicitud['grupo_id']);
        $stmt->execute();
        
        /**
         * Validación de permisos
         * 
         * Si el usuario no es administrador del grupo, se le informa
         * que no tiene permisos para procesar la solicitud y se le redirige
         */
        if ($stmt->rowCount() === 0) {
            $_SESSION['mensaje'] = "No tienes permisos para procesar esta solicitud.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=invitaciones-pendientes');
            exit();
        }
        
        /**
         * Procesamiento de la solicitud
         * 
         * En lugar de simplemente actualizar el estado de la solicitud en la base de datos,
         * se procesa completamente (aprobando o rechazando) y luego se elimina.
         * El estado se guarda temporalmente solo para el registro en el log.
         */
        
        /**
         * Determinación del estado de la solicitud
         * 
         * Se establece el estado de la solicitud basado en la acción seleccionada
         * por el administrador (aprobar o rechazar)
         */
        if ($accion === 'aprobar') {
            $nuevo_estado = 'aceptada';
        } else {
            $nuevo_estado = 'rechazada';
        }
        
        /**
         * Registro de la acción
         * 
         * Se registra en el log la acción realizada, incluyendo el ID de la solicitud,
         * el nuevo estado y el usuario que ha procesado la solicitud
         */
        error_log("Solicitud ID {$solicitud_id} {$nuevo_estado} por el usuario {$usuario_id}");
        
        /**
         * Inicialización de la notificación
         * 
         * Se crea una nueva instancia de Notificacion para informar al usuario
         * solicitante sobre el resultado de su solicitud
         */
        $notificacion = new \Modelo\Notificacion($db);
        $notificacion->usuario_id = $solicitud['usuario_id'];
        
        /**
         * Procesamiento según la acción seleccionada
         * 
         * Dependiendo de si la solicitud ha sido aprobada o rechazada,
         * se realizan diferentes acciones
         */
        if ($accion === 'aprobar') {
            /**
             * Aprobación de la solicitud
             * 
             * Si la solicitud es aprobada, se añade al usuario como miembro del grupo
             * mediante la inserción de un registro en la tabla usuario_grupo
             */
            $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id) 
                     VALUES (:usuario_id, :grupo_id) 
                     ON DUPLICATE KEY UPDATE fecha_union = CURRENT_TIMESTAMP";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':usuario_id', $solicitud['usuario_id']);
            $stmt->bindParam(':grupo_id', $solicitud['grupo_id']);
            $stmt->execute();
            
            /**
             * Creación de notificación de aprobación
             * 
             * Se crea una notificación para informar al usuario que su solicitud
             * ha sido aprobada y ahora es miembro del grupo
             */
            $notificacion->tipo = 'solicitud_aceptada';
            $notificacion->referencia_id = $solicitud['grupo_id'];
            $notificacion->mensaje = "Tu solicitud para unirte al grupo \"" . $solicitud['nombre_grupo'] . "\" ha sido aprobada.";
            $notificacion->crear();
            
            /**
             * Mensaje de confirmación para el administrador
             * 
             * Se prepara un mensaje informando al administrador que ha aprobado
             * correctamente la solicitud del usuario
             */
            $_SESSION['mensaje'] = "Has aprobado la solicitud de " . $solicitud['nombre_solicitante'] . " para unirse al grupo.";
            $_SESSION['mensaje_tipo'] = "success";
        } else {
            /**
             * Rechazo de la solicitud
             * 
             * Si la solicitud es rechazada, no se realiza ninguna acción en la tabla usuario_grupo,
             * simplemente se notifica al usuario solicitante
             */
            
            /**
             * Creación de notificación de rechazo
             * 
             * Se crea una notificación para informar al usuario que su solicitud
             * ha sido rechazada y no ha sido añadido al grupo
             */
            $notificacion->tipo = 'solicitud_rechazada';
            $notificacion->referencia_id = $solicitud['grupo_id'];
            $notificacion->mensaje = "Tu solicitud para unirte al grupo \"" . $solicitud['nombre_grupo'] . "\" ha sido rechazada.";
            $notificacion->crear();
            
            /**
             * Mensaje de confirmación para el administrador
             * 
             * Se prepara un mensaje informando al administrador que ha rechazado
             * la solicitud del usuario
             */
            $_SESSION['mensaje'] = "Has rechazado la solicitud de " . $solicitud['nombre_solicitante'] . " para unirse al grupo.";
            $_SESSION['mensaje_tipo'] = "info";
        }
        
        /**
         * Eliminación de la solicitud procesada
         * 
         * Una vez que la solicitud ha sido procesada (aprobada o rechazada),
         * se elimina de la base de datos para mantener la limpieza
         */
        $query = "DELETE FROM solicitudes_grupo WHERE id = :solicitud_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':solicitud_id', $solicitud_id);
        $stmt->execute();
        
        /**
         * Registro de la eliminación
         * 
         * Se registra en el log que la solicitud ha sido eliminada
         * después de ser procesada, junto con su estado final
         */
        error_log("Solicitud ID {$solicitud_id} eliminada después de ser {$nuevo_estado}");
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones
         * 
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante el procesamiento de la solicitud
         */
        error_log("Error al procesar la solicitud: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico informando que ha ocurrido
         * un error al procesar la solicitud
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar la solicitud.";
        $_SESSION['mensaje_tipo'] = "danger";
    }
    
    /**
     * Redirección final
     * 
     * Independientemente del resultado, se redirige al usuario
     * a la página de invitaciones pendientes
     */
    header('Location: index.php?page=invitaciones-pendientes');
    exit();
} else {
    /**
     * Manejo de acceso incorrecto
     * 
     * Si se intenta acceder al controlador sin enviar el formulario
     * correctamente, se redirige al usuario a la página de invitaciones pendientes
     */
    header('Location: index.php?page=invitaciones-pendientes');
    exit();
}
