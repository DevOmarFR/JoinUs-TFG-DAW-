<?php
/**
 * Controlador de Respuesta a Solicitudes - Join Us
 *
 * Este controlador maneja el proceso de respuesta a solicitudes de usuarios para unirse a grupos.
 * Permite a los administradores de grupos aprobar o rechazar las solicitudes pendientes.
 * Realiza las siguientes operaciones:
 * 1. Validación de los datos recibidos (grupo_id, usuario_id, respuesta)
 * 2. Verificación de permisos del usuario (solo administradores pueden responder solicitudes)
 * 3. Procesamiento de la respuesta (aprobar o rechazar) a través del modelo Grupo
 * 4. Manejo de errores y redirección apropiada
 */

/**
 * Inicialización de la sesión
 * 
 * Se asegura que la sesión esté iniciada para poder acceder a los datos
 * del usuario autenticado y almacenar mensajes de retroalimentación
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario haya iniciado sesión antes de permitir
 * responder a solicitudes. Si no está autenticado, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de respuesta a solicitud
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Carga de dependencias
     * 
     * Se incluyen los archivos necesarios para la conexión a la base de datos
     * y el modelo de Grupo que contiene la lógica de negocio para gestionar
     * las solicitudes de unión a grupos
     */
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Obtención y validación de datos del formulario
     * 
     * Se extraen los parámetros necesarios para procesar la respuesta:
     * - grupo_id: ID del grupo al que se solicita unirse
     * - usuario_id: ID del usuario que envió la solicitud
     * - respuesta: 'aprobar' o 'rechazar'
     */
    
    /**
     * Obtención del ID del grupo
     * 
     * Se extrae el ID del grupo y se convierte a entero para prevenir
     * inyección SQL y asegurar que es un valor numérico
     */
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)$_POST['grupo_id']; // Conversión explícita a entero
    } else {
        $grupo_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Obtención del ID del usuario solicitante
     * 
     * Se extrae el ID del usuario que envió la solicitud y se convierte
     * a entero para prevenir inyección SQL
     */
    if (isset($_POST['usuario_id'])) {
        $usuario_id = (int)$_POST['usuario_id']; // Conversión explícita a entero
    } else {
        $usuario_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Obtención de la respuesta a la solicitud
     * 
     * Se extrae la respuesta del administrador (aprobar o rechazar)
     * que determinará la acción a realizar con la solicitud
     */
    if (isset($_POST['respuesta'])) {
        $respuesta = $_POST['respuesta'];
    } else {
        $respuesta = ''; // Valor vacío por defecto
    }
    
    /**
     * Validación de IDs
     * 
     * Se verifica que tanto el ID del grupo como el ID del usuario
     * sean valores numéricos positivos válidos
     */
    if ($grupo_id <= 0 || $usuario_id <= 0) {
        $_SESSION['mensaje'] = "Parámetros inválidos.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
    }
    
    /**
     * Validación de la respuesta
     * 
     * Se verifica que la respuesta sea una de las opciones válidas:
     * 'aprobar' o 'rechazar'. Si no es válida, se muestra un mensaje
     * de error y se interrumpe el proceso
     */
    if ($respuesta !== 'aprobar' && $respuesta !== 'rechazar') {
        $_SESSION['mensaje'] = "Respuesta inválida.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=invitaciones-pendientes');
        exit();
    }
    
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
         * Inicialización del modelo de grupo
         * 
         * Se crea una instancia del modelo Grupo y se carga la información
         * del grupo especificado usando su ID
         */
        $grupo = new \Modelo\Grupo($db);
        $grupo->obtenerPorId($grupo_id);
        
        /**
         * Verificación de existencia del grupo
         * 
         * Se comprueba que el grupo exista en la base de datos.
         * Si no existe, se muestra un mensaje de error y se redirige al usuario.
         */
        if (!$grupo->id) {
            $_SESSION['mensaje'] = "El grupo no existe.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=invitaciones-pendientes');
            exit();
        }
        
        /**
         * Verificación de permisos de administrador
         * 
         * Se comprueba que el usuario actual sea administrador del grupo.
         * Solo los administradores pueden aprobar o rechazar solicitudes.
         */
        if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
            $_SESSION['mensaje'] = "No tienes permisos para aprobar solicitudes en este grupo.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=invitaciones-pendientes');
            exit();
        }
        
        /**
         * Procesamiento de la respuesta a la solicitud
         * 
         * Se llama al método responderSolicitud del modelo Grupo, pasando:
         * 1. El ID del usuario que envió la solicitud
         * 2. Un booleano que indica si se aprueba (true) o rechaza (false) la solicitud
         * 
         * El método devuelve un array asociativo con las claves 'success' y 'message'
         */
        $resultado = $grupo->responderSolicitud($usuario_id, $respuesta === 'aprobar');
        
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
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante la interacción con la base de datos
         */
        error_log("Error al responder a la solicitud: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico para el usuario, ocultando
         * los detalles técnicos del error por razones de seguridad
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar tu respuesta. Por favor, inténtalo de nuevo más tarde.";
        $_SESSION['mensaje_tipo'] = "danger";
        
        /**
         * Redirección en caso de error
         * 
         * Se redirige al usuario a la página de invitaciones pendientes
         * donde verá el mensaje de error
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
