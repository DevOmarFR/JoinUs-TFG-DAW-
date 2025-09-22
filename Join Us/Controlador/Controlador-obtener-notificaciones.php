<?php
/**
 * Controlador para Obtener Notificaciones - Join Us
 *
 * Este controlador maneja la obtención de las notificaciones de un usuario.
 * Está diseñado para funcionar exclusivamente con solicitudes AJAX, devolviendo
 * las notificaciones en formato JSON para su visualización en la interfaz de usuario.
 *
 * El controlador proporciona tanto la lista de notificaciones del usuario como
 * el contador de notificaciones no leídas, lo que permite actualizar la interfaz
 * de usuario en tiempo real sin necesidad de recargar la página completa.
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
 * la obtención de notificaciones. Si no está autenticado, se devuelve
 * un error en formato JSON.
 */
if (!isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y el modelo de Notificacion que se utilizará para obtener las notificaciones
 */
require_once '../Config/Database.php';
require_once '../Modelo/Notificacion.php';

/**
 * Conexión a la base de datos
 * 
 * Se establece la conexión con la base de datos para realizar
 * las consultas necesarias sobre las notificaciones
 */
$database = new Database();
$db = $database->connect();

/**
 * Inicialización del modelo de notificaciones
 * 
 * Se crea una instancia del modelo Notificacion para acceder a
 * los métodos que permiten obtener las notificaciones del usuario
 */
$notificacion = new Modelo\Notificacion($db);

/**
 * Obtención del ID del usuario
 * 
 * Se recupera el ID del usuario de la sesión para obtener
 * solo las notificaciones que le pertenecen
 */
$usuario_id = $_SESSION['usuario_id'];

/**
 * Obtención de las notificaciones
 * 
 * Se llama al método obtenerPorUsuario del modelo Notificacion,
 * pasando el ID del usuario para obtener todas sus notificaciones
 */
$notificaciones = $notificacion->obtenerPorUsuario($usuario_id);

/**
 * Obtención del contador de notificaciones no leídas
 * 
 * Se llama al método contarNoLeidas del modelo Notificacion,
 * pasando el ID del usuario para obtener la cantidad de notificaciones
 * que aún no han sido leídas
 */
$no_leidas = $notificacion->contarNoLeidas($usuario_id);

/**
 * Envío de la respuesta
 * 
 * Se establece el encabezado Content-Type a application/json y
 * se devuelve un objeto JSON con:
 * - success: indicador de éxito de la operación
 * - notificaciones: array con todas las notificaciones del usuario
 * - no_leidas: contador de notificaciones no leídas
 */
header('Content-Type: application/json');
echo json_encode([
    'success' => true, 
    'notificaciones' => $notificaciones,
    'no_leidas' => $no_leidas
]);
?>
