<?php
/**
 * Controlador de Eliminación de Notificaciones - Join Us
 *
 * Este controlador maneja la eliminación de todas las notificaciones que ya han sido
 * leídas por el usuario actual. Proporciona una forma de limpiar la bandeja de notificaciones
 * manteniendo solo las no leídas, lo que mejora la experiencia del usuario al reducir el
 * desorden en su interfaz.
 *
 * El controlador soporta tanto solicitudes AJAX como solicitudes web estándar,
 * devolviendo respuestas en el formato adecuado según el tipo de solicitud.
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
 * la eliminación de notificaciones. Si no está autenticado, se devuelve
 * un error o se redirige según el tipo de solicitud.
 */
if (!isset($_SESSION['usuario'])) {
    /**
     * Manejo de solicitudes AJAX no autenticadas
     * 
     * Si la solicitud es AJAX, se devuelve una respuesta JSON con un mensaje
     * de error indicando que el usuario no está autenticado
     */
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
        exit();
    }
    
    /**
     * Manejo de solicitudes web no autenticadas
     * 
     * Si es una solicitud web normal, se redirige al usuario a la página
     * de inicio de sesión
     */
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y el modelo de Notificacion que se utilizará para eliminar las notificaciones
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Notificacion.php';

try {
    /**
     * Conexión a la base de datos
     * 
     * Se establece la conexión con la base de datos para realizar
     * las operaciones necesarias de eliminación de notificaciones
     */
    $database = new Database();
    $db = $database->connect();
    
    /**
     * Inicialización del modelo de notificaciones
     * 
     * Se crea una instancia del modelo Notificacion para acceder a
     * los métodos que permiten gestionar las notificaciones en la base de datos
     */
    $notificacion = new \Modelo\Notificacion($db);
    
    /**
     * Eliminación de notificaciones leídas
     * 
     * Se llama al método eliminarTodasLeidas del modelo Notificacion,
     * pasando el ID del usuario actual para eliminar solo sus notificaciones
     * que ya han sido marcadas como leídas
     */
    $resultado = $notificacion->eliminarTodasLeidas($_SESSION['usuario']['id']);
    
    /**
     * Manejo de respuesta para solicitudes AJAX
     * 
     * Si la solicitud se realizó mediante AJAX, se devuelve una respuesta
     * en formato JSON con el resultado de la operación
     */
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        if ($resultado) {
            /**
             * Respuesta exitosa para AJAX
             * 
             * Si la eliminación fue exitosa, se devuelve un objeto JSON
             * con success=true y un mensaje de confirmación
             */
            echo json_encode(['success' => true, 'message' => 'Notificaciones leídas eliminadas correctamente']);
        } else {
            /**
             * Respuesta de error para AJAX
             * 
             * Si hubo un error en la eliminación, se devuelve un objeto JSON
             * con success=false y un mensaje de error
             */
            echo json_encode(['success' => false, 'message' => 'Error al eliminar las notificaciones leídas']);
        }
        exit();
    }
    
    /**
     * Manejo de respuesta para solicitudes web estándar
     * 
     * Si no es una solicitud AJAX, se prepara un mensaje para mostrar
     * al usuario después de la redirección
     */
    if ($resultado) {
        /**
         * Mensaje de éxito para solicitud web
         * 
         * Si la eliminación fue exitosa, se guarda un mensaje de éxito
         * en la sesión para mostrarlo en la página de destino
         */
        $_SESSION['mensaje'] = [
            'tipo' => 'success',
            'texto' => 'Notificaciones leídas eliminadas correctamente'
        ];
    } else {
        /**
         * Mensaje de error para solicitud web
         * 
         * Si hubo un error en la eliminación, se guarda un mensaje de error
         * en la sesión para mostrarlo en la página de destino
         */
        $_SESSION['mensaje'] = [
            'tipo' => 'danger',
            'texto' => 'Error al eliminar las notificaciones leídas'
        ];
    }
    
    /**
     * Redirección a la página de notificaciones
     * 
     * Se redirige al usuario a la página de notificaciones donde
     * podrá ver el resultado de la operación
     */
    header('Location: index.php?page=notificaciones');
    exit();
    
} catch (PDOException $e) {
    /**
     * Manejo de excepciones de la base de datos
     * 
     * Se capturan y gestionan las excepciones que puedan ocurrir
     * durante las operaciones con la base de datos
     */
    error_log("Error al eliminar notificaciones leídas: " . $e->getMessage());
    
    /**
     * Manejo de errores para solicitudes AJAX
     * 
     * Si la solicitud se realizó mediante AJAX, se devuelve una respuesta
     * de error en formato JSON
     */
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        /**
         * Respuesta de error para AJAX
         * 
         * Se establece el encabezado Content-Type a application/json y
         * se devuelve un objeto JSON con success=false y un mensaje de error
         */
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error al procesar la solicitud']);
        exit();
    }
    
    /**
     * Manejo de errores para solicitudes web estándar
     * 
     * Si no es una solicitud AJAX, se prepara un mensaje de error
     * para mostrar al usuario después de la redirección
     */
    $_SESSION['mensaje'] = [
        'tipo' => 'danger',
        'texto' => 'Error al procesar la solicitud'
    ];
    
    /**
     * Redirección en caso de error
     * 
     * Se redirige al usuario a la página de notificaciones donde
     * podrá ver el mensaje de error
     */
    header('Location: index.php?page=notificaciones');
    exit();
}
