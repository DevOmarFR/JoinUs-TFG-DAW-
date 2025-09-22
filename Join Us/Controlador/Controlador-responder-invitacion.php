<?php
/**
 * Controlador de Respuesta a Invitación - Join Us
 *
 * Este controlador maneja el proceso de respuesta a invitaciones de grupos.
 * Permite a los usuarios aceptar o rechazar invitaciones recibidas para unirse a grupos.
 * Realiza las siguientes operaciones:
 * 1. Validación de los datos de la invitación y la respuesta
 * 2. Procesamiento de la respuesta (aceptar o rechazar) a través del modelo Grupo
 * 3. Actualización de la relación usuario-grupo en caso de aceptación
 * 4. Manejo de errores y redirección apropiada
 */

/**
 * Inicialización de la sesión
 * 
 * Se asegura que la sesión esté iniciada para poder acceder y modificar
 * las variables de sesión durante el proceso
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario esté autenticado antes de permitir
 * responder a una invitación. Si no hay sesión activa, se redirige
 * a la página de inicio de sesión.
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Verificación del método de solicitud
 * 
 * Se asegura que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de respuesta a invitación.
 * Si se intenta acceder directamente al controlador, se redirige
 * a la página de invitaciones pendientes.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Inclusión de dependencias
     * 
     * Se cargan los archivos necesarios para la conexión a la base de datos
     * y el modelo de Grupo que contiene la lógica de negocio para gestionar
     * las invitaciones a grupos
     */
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Obtención y validación de datos del formulario
     * 
     * Se extraen los datos necesarios del formulario POST y se validan
     * para asegurar que son correctos antes de procesarlos
     */
    
    /**
     * Obtención del ID de la invitación
     * 
     * Se extrae el ID de la invitación a la que se está respondiendo
     * y se convierte explícitamente a entero para evitar inyección SQL
     */
    if (isset($_POST['invitacion_id'])) {
        $invitacion_id = (int)$_POST['invitacion_id']; // Conversión explícita a entero
    } else {
        $invitacion_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Obtención de la respuesta a la invitación
     * 
     * Se extrae la respuesta del usuario (aceptar o rechazar)
     * que determinará la acción a realizar con la invitación
     */
    if (isset($_POST['respuesta'])) {
        $respuesta = $_POST['respuesta'];
    } else {
        $respuesta = ''; // Valor vacío por defecto
    }
    
    /**
     * Validación del ID de la invitación
     * 
     * Se verifica que el ID sea un número entero positivo válido
     * Si no es válido, se muestra un mensaje de error y se interrumpe el proceso
     */
    if ($invitacion_id <= 0) {
        $_SESSION['mensaje'] = "ID de invitación inválido.";
        $_SESSION['mensaje_tipo'] = "danger"; // Tipo de alerta Bootstrap
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
    }
    
    /**
     * Validación de la respuesta
     * 
     * Se verifica que la respuesta sea una de las opciones válidas:
     * 'aceptar' o 'rechazar'. Si no es válida, se muestra un mensaje
     * de error y se interrumpe el proceso
     */
    if ($respuesta !== 'aceptar' && $respuesta !== 'rechazar') {
        $_SESSION['mensaje'] = "Respuesta inválida.";
        $_SESSION['mensaje_tipo'] = "danger"; // Tipo de alerta Bootstrap
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
    }
    
    /**
     * Procesamiento de la respuesta a la invitación
     * 
     * Una vez validados los datos, se procede a procesar la respuesta
     * a la invitación utilizando el modelo Grupo
     */
    try {
        /**
         * Establecimiento de conexión con la base de datos
         * 
         * Se crea una instancia de la clase Database y se establece
         * la conexión con la base de datos
         */
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Creación de instancia del modelo Grupo
         * 
         * Se inicializa el modelo con la conexión a la base de datos
         * para poder acceder a los métodos de gestión de invitaciones
         */
        $grupo = new \Modelo\Grupo($db);
        
        /**
         * Procesamiento de la respuesta a la invitación
         * 
         * Se llama al método responderInvitacion del modelo Grupo, pasando:
         * 1. El ID de la invitación a responder
         * 2. El ID del usuario que responde (desde la sesión)
         * 3. Un booleano que indica si se acepta (true) o rechaza (false) la invitación
         * 
         * El método devuelve un array asociativo con las claves 'success' y 'message'
         */
        $resultado = $grupo->responderInvitacion($invitacion_id, $_SESSION['usuario']['id'], $respuesta === 'aceptar');
        
        /**
         * Registro de actividad para depuración
         * 
         * Se guarda en el log del sistema información detallada sobre la operación
         * para facilitar la depuración y seguimiento de problemas
         */
        $mensaje_respuesta = ($respuesta === 'aceptar') ? 'true' : 'false';
        error_log("Respuesta a invitación ID: {$invitacion_id}, Usuario: {$_SESSION['usuario']['id']}, Aceptar: " . $mensaje_respuesta);
        error_log("Resultado: " . json_encode($resultado));
        
        /**
         * Manejo de la respuesta del modelo
         * 
         * Se almacena el mensaje devuelto por el modelo en la sesión
         * con el tipo apropiado (success o danger) para mostrarlo en la vista
         */
        if ($resultado['success']) {
            // Operación exitosa: se procesó correctamente la respuesta
            $_SESSION['mensaje'] = $resultado['message'];
            $_SESSION['mensaje_tipo'] = "success"; // Verde en Bootstrap
        } else {
            // Operación fallida: ocurrió algún error al procesar la respuesta
            $_SESSION['mensaje'] = $resultado['message'];
            $_SESSION['mensaje_tipo'] = "danger"; // Rojo en Bootstrap
        }
        
        /**
         * Redirección tras procesar la respuesta
         * 
         * Se redirige al usuario de vuelta a la página de invitaciones pendientes
         * donde verá el mensaje con el resultado de la operación
         */
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones de la base de datos
         * 
         * Se capturan y registran las excepciones que puedan ocurrir
         * durante la interacción con la base de datos
         */
        error_log("Error al responder a la invitación: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico para el usuario, ocultando
         * los detalles técnicos del error
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar tu respuesta. Por favor, inténtalo de nuevo más tarde.";
        $_SESSION['mensaje_tipo'] = "danger"; // Rojo en Bootstrap
        
        /**
         * Redirección en caso de error
         */
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
    }
} else {
    /**
     * Acceso directo al controlador
     * 
     * Si se intenta acceder directamente al controlador (sin POST)
     * se redirige a la página de invitaciones pendientes
     * 
     * Esto previene el acceso directo a este archivo y asegura que
     * solo se procesen solicitudes válidas enviadas desde el formulario
     */
    header('Location: index.php?page=invitaciones-pendientes');
    exit();
}
?>
