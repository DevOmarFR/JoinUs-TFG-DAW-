<?php
/**
 * Controlador de Marcar las Notificaciones como Leidas - Join Us
 *
 * Este controlador maneja el proceso de marcar una notificación como leída o
 * marcar todas las notificaciones de un usuario como leídas. Está diseñado para
 * funcionar exclusivamente con solicitudes AJAX, devolviendo respuestas en formato JSON.
 *
 * El controlador soporta dos modos de operación:
 * 1. Marcar una notificación específica como leída (cuando se proporciona notificacion_id)
 * 2. Marcar todas las notificaciones del usuario como leídas (cuando se proporciona todas=1)
 */

/**
 * Inicialización de la sesión
 * 
 * Se inicia la sesión para acceder a los datos del usuario autenticado
 */
session_start();

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario haya iniciado sesión antes de permitir
 * marcar notificaciones como leídas. Si no está autenticado, se devuelve
 * un error en formato JSON.
 */
if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

/**
 * Validación de parámetros
 * 
 * Se verifica que se haya recibido al menos uno de los parámetros necesarios:
 * - notificacion_id: para marcar una notificación específica
 * - todas: para marcar todas las notificaciones del usuario
 */
if (!isset($_POST['notificacion_id']) && !isset($_POST['todas'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Parámetros insuficientes']);
    exit;
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y el modelo de Notificacion que se utilizará para marcar las notificaciones
 */
require_once '../Config/Database.php';
require_once '../Modelo/Notificacion.php';

/**
 * Conexión a la base de datos
 * 
 * Se establece la conexión con la base de datos para realizar
 * las operaciones necesarias sobre las notificaciones
 */
$database = new Database();
$db = $database->connect();

/**
 * Inicialización del modelo de notificaciones
 * 
 * Se crea una instancia del modelo Notificacion para acceder a
 * los métodos que permiten gestionar las notificaciones en la base de datos
 */
$notificacion = new Modelo\Notificacion($db);

/**
 * Obtención del ID del usuario
 * 
 * Se recupera el ID del usuario de la sesión para asegurar que
 * solo se modifican las notificaciones que le pertenecen
 */
$usuario_id = $_SESSION['usuario_id'];

/**
 * Procesamiento de la solicitud
 * 
 * Se determina qué acción realizar según los parámetros recibidos:
 * marcar todas las notificaciones o solo una específica
 */
if (isset($_POST['todas']) && $_POST['todas'] == 1) {
    /**
     * Marcar todas las notificaciones como leídas
     * 
     * Se llama al método marcarTodasComoLeidas del modelo Notificacion,
     * pasando el ID del usuario para marcar solo sus notificaciones
     */
    $resultado = $notificacion->marcarTodasComoLeidas($usuario_id);
    $mensaje = 'Todas las notificaciones marcadas como leídas';
} else {
    /**
     * Marcar una notificación específica como leída
     * 
     * Se asigna el ID de la notificación al modelo y se llama al
     * método marcarComoLeida para actualizar su estado
     */
    $notificacion->id = $_POST['notificacion_id'];
    $resultado = $notificacion->marcarComoLeida();
    $mensaje = 'Notificación marcada como leída';
}

/**
 * Envío de la respuesta
 * 
 * Se establece el encabezado Content-Type a application/json y
 * se devuelve un objeto JSON con el resultado de la operación
 * y un mensaje informativo
 */
header('Content-Type: application/json');
echo json_encode([
    'success' => $resultado, 
    'message' => (function() use ($resultado, $mensaje) {
        /**
         * Determinación del mensaje de respuesta
         * 
         * Se utiliza una función anónima para determinar el mensaje
         * según el resultado de la operación
         */
        if ($resultado) {
            return $mensaje;
        } else {
            return 'Error al marcar la notificación';
        }
    })()
]);
?>
