<?php
/**
 * Controlador de Procesamiento de Invitaciones - Join Us
 *
 * Este controlador maneja el proceso de envío de invitaciones a usuarios para unirse a un grupo.
 * Solo los administradores de un grupo pueden enviar invitaciones a otros usuarios.
 * El controlador verifica los permisos del usuario, procesa las invitaciones para cada usuario
 * seleccionado y proporciona retroalimentación sobre el resultado del proceso.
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
 * el envío de invitaciones. Si no está autenticado, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica que
 * se ha enviado el formulario de invitación a usuarios
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Carga de dependencias
     * 
     * Se incluyen los archivos necesarios para la conexión a la base de datos
     * y el modelo de Grupo que se utilizará para procesar las invitaciones
     */
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Obtención y validación de datos del formulario
     * 
     * Se extraen y procesan los datos enviados por el usuario a través
     * del formulario de invitación
     */
    
    /**
     * Obtención del ID del grupo
     * 
     * Se recupera el ID del grupo al que se invitarán los usuarios y se convierte a entero
     * para asegurar que sea un valor numérico válido
     */
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)$_POST['grupo_id'];
    } else {
        $grupo_id = 0; // Valor por defecto inválido que generará un error
    }
    
    /**
     * Obtención de los usuarios seleccionados
     * 
     * Se recupera la lista de IDs de usuarios que han sido seleccionados
     * para ser invitados al grupo
     */
    if (isset($_POST['usuarios'])) {
        $usuarios = $_POST['usuarios'];
    } else {
        $usuarios = []; // Array vacío que generará un error de validación
    }
    
    /**
     * Validación del ID del grupo
     * 
     * Se verifica que el ID del grupo sea un valor válido (mayor que cero).
     * Si no es válido, se muestra un mensaje de error y se redirige al usuario.
     */
    if ($grupo_id <= 0) {
        $_SESSION['mensaje'] = "ID de grupo inválido.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=principal');
        exit();
    }
    
    /**
     * Validación de la lista de usuarios
     * 
     * Se verifica que se haya seleccionado al menos un usuario para invitar.
     * Si la lista está vacía, se muestra un mensaje de advertencia y se redirige al usuario.
     */
    if (empty($usuarios)) {
        $_SESSION['mensaje'] = "No se seleccionaron usuarios para invitar.";
        $_SESSION['mensaje_tipo'] = "warning";
        header('Location: index.php?page=invitar-usuarios&grupo_id=' . $grupo_id);
        exit();
    }
    
    try {
        /**
         * Conexión a la base de datos
         * 
         * Se establece la conexión con la base de datos para realizar
         * las operaciones necesarias para el envío de invitaciones
         */
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Inicialización del modelo de grupo
         * 
         * Se crea una instancia del modelo Grupo y se carga la información
         * del grupo al que se invitarán los usuarios
         */
        $grupo = new \Modelo\Grupo($db);
        $grupo->obtenerPorId($grupo_id);
        
        /**
         * Verificación de la existencia del grupo
         * 
         * Se comprueba que el grupo exista en la base de datos.
         * Si no existe, se muestra un mensaje de error y se redirige al usuario.
         */
        if (!$grupo->id) {
            $_SESSION['mensaje'] = "El grupo no existe.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=principal');
            exit();
        }
        
        /**
         * Verificación de permisos de administrador
         * 
         * Se comprueba que el usuario actual sea administrador del grupo.
         * Solo los administradores pueden enviar invitaciones a otros usuarios.
         */
        if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
            $_SESSION['mensaje'] = "No tienes permisos para invitar usuarios a este grupo.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=principal');
            exit();
        }
        
        /**
         * Inicialización de contadores y arrays para el seguimiento
         * 
         * Se preparan variables para llevar un registro de las invitaciones
         * enviadas correctamente y los errores que puedan ocurrir
         */
        $invitaciones_enviadas = 0;
        $errores = [];
        
        /**
         * Procesamiento de invitaciones para cada usuario
         * 
         * Se recorre la lista de usuarios seleccionados y se intenta enviar
         * una invitación a cada uno de ellos
         */
        foreach ($usuarios as $usuario_id) {
            /**
             * Envío de invitación individual
             * 
             * Se llama al método invitarUsuario del modelo Grupo, pasando el ID
             * del usuario a invitar y el ID del usuario que envía la invitación
             */
            $resultado = $grupo->invitarUsuario((int)$usuario_id, $_SESSION['usuario']['id']);
            
            /**
             * Registro del resultado de la invitación
             * 
             * Se incrementa el contador de invitaciones exitosas o se guarda
             * el mensaje de error, según corresponda
             */
            if ($resultado['success']) {
                $invitaciones_enviadas++;
            } else {
                $errores[] = $resultado['message'];
            }
        }
        
        /**
         * Preparación del mensaje de resultado
         * 
         * Se genera un mensaje informativo basado en el número de invitaciones
         * enviadas correctamente y los errores que hayan ocurrido
         */
        if ($invitaciones_enviadas > 0) {
            /**
             * Caso de éxito (al menos una invitación enviada)
             * 
             * Se informa al usuario cuántas invitaciones se enviaron correctamente
             */
            $_SESSION['mensaje'] = "Se han enviado $invitaciones_enviadas invitaciones correctamente.";
            $_SESSION['mensaje_tipo'] = "success";
            
            /**
             * Inclusión de errores parciales
             * 
             * Si hubo algunos errores pero también invitaciones exitosas,
             * se incluyen los mensajes de error en la notificación
             */
            if (!empty($errores)) {
                $_SESSION['mensaje'] .= " Sin embargo, hubo algunos errores: " . implode(", ", $errores);
                $_SESSION['mensaje_tipo'] = "warning";
            }
        } else {
            /**
             * Caso de fallo total (ninguna invitación enviada)
             * 
             * Se informa al usuario que no se pudo enviar ninguna invitación
             * y se incluyen todos los mensajes de error
             */
            $_SESSION['mensaje'] = "No se pudo enviar ninguna invitación. " . implode(", ", $errores);
            $_SESSION['mensaje_tipo'] = "danger";
        }
        
        /**
         * Redirección a la página de detalle del grupo
         * 
         * Se redirige al usuario a la página de detalle del grupo donde
         * podrá ver el resultado de la operación
         */
        header('Location: index.php?page=detalle-grupo&id=' . $grupo_id);
        exit();
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones de la base de datos
         * 
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante las operaciones con la base de datos
         */
        error_log("Error al procesar invitaciones: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico para el usuario, ocultando
         * los detalles técnicos del error por razones de seguridad
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar las invitaciones. Por favor, inténtalo de nuevo más tarde.";
        $_SESSION['mensaje_tipo'] = "danger";
        
        /**
         * Redirección en caso de error
         * 
         * Se redirige al usuario de vuelta al formulario de invitación
         * con el mensaje de error
         */
        header('Location: index.php?page=invitar-usuarios&grupo_id=' . $grupo_id);
        exit();
    }
} else {
    /**
     * Manejo de acceso directo al controlador
     * 
     * Si se intenta acceder al controlador sin enviar el formulario por POST,
     * se redirige al usuario a la página principal
     */
    header('Location: index.php?page=principal');
    exit();
}
?>
