<?php
/**
 * Controlador para Unirse a un Grupo - Join Us
 *
 * Este controlador maneja el proceso de unión de un usuario a un grupo público.
 * Realiza las siguientes operaciones:
 * 1. Validación del ID del grupo al que el usuario desea unirse
 * 2. Verificación de que el grupo exista y esté activo
 * 3. Procesamiento de la solicitud de unión al grupo
 * 4. Manejo de respuestas y redirección apropiada
 */

// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden unirse a grupos
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento de la solicitud de unión a grupo
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de unión a grupo
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Incluir la configuración de la base de datos y modelos necesarios
    // Se utilizan rutas absolutas para evitar problemas de inclusión
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Validación del ID del grupo
     * 
     * Se obtiene el ID del grupo desde el formulario y se valida
     * que sea un número entero positivo
     */
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)$_POST['grupo_id']; // Conversión explícita a entero
    } else {
        $grupo_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Verificación de ID válido
     * 
     * Si el ID no es válido (0 o negativo), se muestra un mensaje de error
     * y se redirige a la página de grupos públicos
     */
    if ($grupo_id <= 0) {
        // Guardar mensaje de error en la sesión para mostrarlo en la vista
        $_SESSION['mensaje'] = "ID de grupo inválido.";
        $_SESSION['mensaje_tipo'] = "danger"; // Tipo de alerta Bootstrap
        
        // Redireccionar a la página de grupos públicos
        header('Location: index.php?page=grupos-publicos');
        exit();
    }
    
    /**
     * Procesamiento de la solicitud de unión al grupo
     * 
     * Se intenta unir al usuario al grupo seleccionado, manejando
     * posibles errores y respuestas del sistema
     */
    try {
        // Establecer conexión con la base de datos
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Obtención de datos del grupo
         * 
         * Se crea una instancia del modelo Grupo y se carga
         * la información del grupo a partir de su ID
         */
        $grupo = new \Modelo\Grupo($db);
        $grupo->obtenerPorId($grupo_id); // Carga los datos del grupo desde la BD
        
        /**
         * Verificación de existencia del grupo
         * 
         * Si el grupo no existe o no está activo, se muestra un mensaje
         * de error y se redirige a la página de grupos públicos
         */
        if (!$grupo->id) {
            $_SESSION['mensaje'] = "El grupo no existe.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=grupos-publicos');
            exit();
        }
        
        /**
         * Solicitud de unión al grupo
         * 
         * El método solicitarUnirse() del modelo Grupo puede:
         * 1. Unir directamente al usuario si el grupo es público
         * 2. Crear una solicitud pendiente si el grupo es privado
         * 3. Devolver un mensaje de error si ya es miembro o tiene solicitud pendiente
         * 
         * El resultado es un array asociativo con las claves 'success' y 'message'
         */
        $resultado = $grupo->solicitarUnirse($_SESSION['usuario']['id']);
        
        /**
         * Manejo de la respuesta del modelo
         * 
         * Se almacena el mensaje en la sesión con el tipo apropiado
         * para mostrarlo en la página de destino
         */
        if ($resultado['success']) {
            // Operación exitosa: unión directa o solicitud creada
            $_SESSION['mensaje'] = $resultado['message'];
            $_SESSION['mensaje_tipo'] = "success"; // Verde en Bootstrap
        } else {
            // Operación no completada: ya es miembro o tiene solicitud pendiente
            $_SESSION['mensaje'] = $resultado['message'];
            $_SESSION['mensaje_tipo'] = "warning"; // Amarillo en Bootstrap
        }
        
        /**
         * Redirección tras procesar la solicitud
         * 
         * Se redirige al usuario a la página de grupos públicos
         * donde verá el mensaje de resultado
         */
        header('Location: index.php?page=grupos-publicos');
        exit();
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones de la base de datos
         * 
         * Se registra el error en el log del sistema y se muestra
         * un mensaje genérico al usuario
         */
        error_log("Error al unirse al grupo: " . $e->getMessage());
        
        // Mensaje genérico para el usuario
        $_SESSION['mensaje'] = "Ha ocurrido un error al intentar unirse al grupo. Por favor, inténtalo de nuevo más tarde.";
        $_SESSION['mensaje_tipo'] = "danger";
        
        // Redirección a la página de grupos públicos
        header('Location: index.php?page=grupos-publicos');
        exit();
    }
} else {
    /**
     * Acceso directo al controlador
     * 
     * Si se intenta acceder directamente al controlador (sin POST)
     * se redirige a la página de grupos públicos
     * 
     * Esto previene el acceso directo a este archivo y asegura que
     * solo se procesen solicitudes válidas enviadas desde el formulario
     */
    header('Location: index.php?page=grupos-publicos');
    exit();
}
?>
