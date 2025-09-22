<?php
/**
 * Controlador de alaimpieza de Eventos - Join Us
 *
 * Este controlador se encarga de eliminar de la base de datos los eventos
 * que ya han pasado (cuya fecha de finalización es anterior a la fecha actual).
 * Esto ayuda a mantener la base de datos limpia y mejorar el rendimiento de la aplicación.
 *
 * Este script puede ser ejecutado de tres formas diferentes:
 * 1. Directamente desde la línea de comandos: php Controlador/limpiar-eventos-pasados.php
 * 2. Desde una URL en el navegador: index.php?page=limpiar-eventos-pasados
 * 3. Programado como una tarea periódica (cron job en Linux o tarea programada en Windows)
 */

/**
 * Detección del modo de ejecución
 * 
 * Se determina si el script se está ejecutando directamente (desde la línea de comandos
 * o como una solicitud directa al archivo) o si se está incluyendo desde el enrutador
 * principal (index.php). Esto es importante para ajustar las rutas de inclusión.
 */
$ejecutando_directo = (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__));

/**
 * Inicialización de la sesión
 * 
 * Se inicia la sesión si no está activa. Esto es necesario para acceder a
 * variables de sesión, aunque en este controlador específico no se utilizan.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Carga de dependencias
 * 
 * Se incluye el archivo de configuración de la base de datos. La ruta es la misma
 * tanto si se ejecuta directamente como desde el enrutador, pero se mantiene la
 * estructura condicional para posibles cambios futuros.
 */
if ($ejecutando_directo) {
    require_once __DIR__ . '/../Config/Database.php';
} else {
    require_once __DIR__ . '/../Config/Database.php';
}

try {
    /**
     * Conexión a la base de datos
     * 
     * Se establece la conexión con la base de datos para realizar
     * las operaciones de limpieza de eventos pasados
     */
    $database = new Database();
    $db = $database->connect();
    
    /**
     * Verificación de la estructura de la tabla eventos
     * 
     * Se obtiene la lista de columnas de la tabla eventos para determinar
     * qué campo usar para identificar la fecha de finalización de los eventos.
     * Esto proporciona compatibilidad con diferentes versiones de la base de datos.
     */
    $columnas = [];
    $query_check = "DESCRIBE eventos";
    $stmt_check = $db->prepare($query_check);
    $stmt_check->execute();
    while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
        $columnas[] = $row['Field'];
    }
    
    /**
     * Determinación de la columna de fecha de finalización
     * 
     * Se verifica si existe la columna 'fecha_fin' en la tabla eventos.
     * Si existe, se utiliza esa columna; de lo contrario, se utiliza 'fecha_hora'
     * como referencia para calcular cuándo ha finalizado un evento.
     */
    if (in_array('fecha_fin', $columnas)) {
        $columna_fecha_fin = 'fecha_fin';
    } else {
        $columna_fecha_fin = 'fecha_hora';
    }
    
    /**
     * Registro de información para depuración
     * 
     * Se registra en el log qué columna se está utilizando para verificar
     * los eventos pasados, facilitando la depuración en caso de problemas
     */
    error_log("Usando columna $columna_fecha_fin para verificar eventos pasados");
    
    /**
     * Preparación de la consulta SQL para eliminar eventos pasados
     * 
     * Se construye la consulta SQL adecuada según la columna disponible.
     * Si se usa 'fecha_fin', se eliminan los eventos cuya fecha de finalización
     * es anterior a la fecha actual. Si se usa 'fecha_hora', se asume una duración
     * estándar de 2 horas para cada evento.
     */
    if ($columna_fecha_fin === 'fecha_fin') {
        // Si existe fecha_fin, usamos esa columna directamente
        $query = "DELETE FROM eventos WHERE fecha_fin < NOW()";
    } else {
        // Si no existe fecha_fin, usamos fecha_hora y añadimos 2 horas como duración estándar
        $query = "DELETE FROM eventos WHERE DATE_ADD(fecha_hora, INTERVAL 2 HOUR) < NOW()";
    }
    
    /**
     * Ejecución de la consulta de eliminación
     * 
     * Se prepara y ejecuta la consulta SQL para eliminar los eventos pasados
     * de la base de datos
     */
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    /**
     * Conteo de eventos eliminados
     * 
     * Se obtiene el número de filas afectadas por la consulta DELETE,
     * que representa la cantidad de eventos eliminados
     */
    $eventosEliminados = $stmt->rowCount();
    
    /**
     * Registro de la acción realizada
     * 
     * Se registra en el log el número de eventos que han sido eliminados
     * para fines de auditoría y seguimiento
     */
    error_log("Se han eliminado $eventosEliminados eventos pasados de la base de datos");
    
    /**
     * Preparación del mensaje de respuesta
     * 
     * Se crea un mensaje informativo que se mostrará al usuario o se devolverá
     * como respuesta, indicando cuántos eventos se han eliminado
     */
    $mensaje = "Se han eliminado $eventosEliminados eventos pasados de la base de datos";
    
    /**
     * Envío de la respuesta según el tipo de solicitud
     * 
     * Se detecta el tipo de solicitud (AJAX, línea de comandos o web normal)
     * y se envía la respuesta en el formato adecuado
     */
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        /**
         * Respuesta para solicitudes AJAX
         * 
         * Si la solicitud se realizó mediante AJAX, se devuelve una respuesta
         * en formato JSON con un indicador de éxito y el mensaje informativo
         */
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $mensaje]);
    } else {
        if (php_sapi_name() === 'cli') {
            /**
             * Respuesta para línea de comandos
             * 
             * Si el script se ejecutó desde la línea de comandos, se muestra
             * el mensaje como texto plano seguido de un salto de línea
             */
            echo $mensaje . "\n";
        } else {
            /**
             * Respuesta para solicitudes web normales
             * 
             * Si es una solicitud web estándar, se muestra el mensaje
             * dentro de un div con clase alert-success para darle formato
             */
            echo "<div class='alert alert-success'>$mensaje</div>";
        }
    }
    
} catch (PDOException $e) {
    /**
     * Manejo de excepciones de la base de datos
     * 
     * Se capturan y gestionan las excepciones que puedan ocurrir
     * durante las operaciones con la base de datos
     */
    $error_mensaje = "Error al eliminar eventos pasados: " . $e->getMessage();
    error_log($error_mensaje);
    
    /**
     * Envío de la respuesta de error según el tipo de solicitud
     * 
     * Se detecta el tipo de solicitud y se envía la respuesta de error
     * en el formato adecuado
     */
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        /**
         * Respuesta de error para solicitudes AJAX
         * 
         * Se devuelve una respuesta JSON con un indicador de error (success=false)
         * y el mensaje de error
         */
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $error_mensaje]);
    } else {
        if (php_sapi_name() === 'cli') {
            /**
             * Respuesta de error para línea de comandos
             * 
             * Se muestra el mensaje de error como texto plano
             * seguido de un salto de línea
             */
            echo $error_mensaje . "\n";
        } else {
            /**
             * Respuesta de error para solicitudes web normales
             * 
             * Se muestra el mensaje de error dentro de un div con clase
             * alert-danger para darle formato de alerta de error
             */
            echo "<div class='alert alert-danger'>$error_mensaje</div>";
        }
    }
}
?>
