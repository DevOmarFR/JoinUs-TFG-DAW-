<?php
/**
 * Controlador de Edición de Grupos - Join Us
 *
 * Este controlador maneja la actualización de la información de un grupo existente.
 * Solo los administradores del grupo pueden editar sus propiedades.
 *
 * El flujo principal incluye:
 * 1. Validación de los datos del formulario
 * 2. Verificación de permisos del usuario
 * 3. Actualización de los datos del grupo
 * 4. Redirección con mensaje de éxito o error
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
 * la edición de un grupo. Si no está autenticado, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y el modelo de Grupo que se utilizará para actualizar la información
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

/**
 * Procesamiento del formulario
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica que
 * se ha enviado el formulario de edición del grupo
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Obtención de datos del formulario
     * 
     * Se extraen y procesan los datos enviados por el usuario a través
     * del formulario de edición del grupo
     */
    
    /**
     * Obtención del ID del grupo
     * 
     * Se recupera el ID del grupo que se va a editar y se convierte a entero
     * para asegurar que sea un valor numérico válido
     */
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)$_POST['grupo_id'];
    } else {
        $grupo_id = 0; // Valor por defecto inválido que generará un error
    }
    
    /**
     * Obtención del nombre del grupo
     * 
     * Se recupera el nombre del grupo y se eliminan los espacios en blanco
     * al inicio y al final para evitar errores de formato
     */
    if (isset($_POST['nombre'])) {
        $nombre = trim($_POST['nombre']);
    } else {
        $nombre = ''; // Valor vacío que generará un error de validación
    }
    
    /**
     * Obtención de la descripción del grupo
     * 
     * Se recupera la descripción del grupo y se eliminan los espacios en blanco
     * al inicio y al final para mantener un formato consistente
     */
    if (isset($_POST['descripcion'])) {
        $descripcion = trim($_POST['descripcion']);
    } else {
        $descripcion = ''; // La descripción puede estar vacía
    }
    
    /**
     * Determinación de la visibilidad del grupo
     * 
     * Se verifica si el grupo debe ser público o privado basado en
     * si el checkbox correspondiente fue marcado
     */
    if (isset($_POST['es_publico'])) {
        $es_publico = 1; // Grupo público
    } else {
        $es_publico = 0; // Grupo privado
    }
    
    /**
     * Validación de los datos del formulario
     * 
     * Se realizan comprobaciones para asegurar que los datos cumplen
     * con los requisitos mínimos de validez
     */
    $errores = [];
    
    /**
     * Validación del ID del grupo
     * 
     * Se verifica que el ID del grupo sea un valor válido (mayor que cero)
     */
    if (empty($grupo_id)) {
        $errores[] = "ID de grupo no válido.";
    }
    
    /**
     * Validación del nombre del grupo
     * 
     * Se verifica que el nombre no esté vacío y que no exceda
     * la longitud máxima permitida
     */
    if (empty($nombre)) {
        $errores[] = "El nombre del grupo es obligatorio.";
    } elseif (strlen($nombre) > 100) {
        $errores[] = "El nombre del grupo no puede tener más de 100 caracteres.";
    }
    
    /**
     * Validación de la descripción del grupo
     * 
     * Se verifica que la descripción no exceda la longitud máxima permitida
     * (la descripción puede estar vacía)
     */
    if (strlen($descripcion) > 1000) {
        $errores[] = "La descripción no puede tener más de 1000 caracteres.";
    }
    
    /**
     * Manejo de errores de validación
     * 
     * Si se encontraron errores durante la validación, se almacenan en la sesión
     * y se redirige al usuario de vuelta al formulario con los datos ingresados
     */
    if (!empty($errores)) {
        $_SESSION['errores'] = $errores;
        $_SESSION['form_data'] = $_POST; // Conservar los datos para repoblar el formulario
        header("Location: index.php?page=editar-grupo&id={$grupo_id}");
        exit();
    }
    
    try {
        /**
         * Conexión a la base de datos
         * 
         * Se establece la conexión con la base de datos para realizar
         * las operaciones necesarias durante el proceso de actualización
         */
        $database = new Database();
        $db = $database->connect();
        
        /**
         * Inicialización del modelo de grupo
         * 
         * Se crea una instancia del modelo Grupo y se carga la información
         * del grupo que se va a editar utilizando su ID
         */
        $grupo = new \Modelo\Grupo($db);
        $grupo->obtenerPorId($grupo_id);
        
        /**
         * Verificación de la existencia del grupo
         * 
         * Se comprueba que el grupo exista en la base de datos.
         * Si no existe, se redirige al usuario a la lista de sus grupos
         * con un mensaje de error
         */
        if (!$grupo->id) {
            $_SESSION['mensaje'] = "El grupo no existe.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=mis-grupos');
            exit();
        }
        
        /**
         * Verificación de permisos de administrador
         * 
         * Se comprueba que el usuario actual sea administrador del grupo.
         * Solo los administradores pueden editar la información del grupo.
         */
        if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
            $_SESSION['mensaje'] = "No tienes permisos para editar este grupo.";
            $_SESSION['mensaje_tipo'] = "danger";
            header("Location: index.php?page=detalle-grupo&id={$grupo_id}");
            exit();
        }
        
        /**
         * Registro de datos para depuración
         * 
         * Se registran los datos recibidos en el log para facilitar
         * la depuración en caso de problemas
         */
        error_log("Datos recibidos para editar grupo ID: {$grupo_id}");
        error_log("Nombre: {$nombre}");
        error_log("Descripción: {$descripcion}");
        error_log("Es público: {$es_publico}");
        
        /**
         * Actualización de los datos del grupo
         * 
         * Se asignan los nuevos valores a las propiedades del objeto grupo
         * para su posterior actualización en la base de datos
         */
        $grupo->nombre = $nombre;
        $grupo->descripcion = $descripcion;
        $grupo->es_publico = $es_publico;
        
        /**
         * Guardado de los cambios
         * 
         * Se llama al método actualizar() del modelo Grupo para guardar
         * los cambios en la base de datos y se registra el resultado
         */
        error_log("Llamando al método actualizar() del modelo Grupo");
        $resultado = $grupo->actualizar();
        error_log("Resultado de la actualización: " . json_encode($resultado));
        
        /**
         * Procesamiento del resultado de la actualización
         * 
         * Se verifica si la actualización fue exitosa y se redirige al usuario
         * a la página correspondiente con un mensaje informativo
         */
        if (isset($resultado['success']) && $resultado['success']) {
            /**
             * Actualización exitosa
             * 
             * Se registra el éxito en el log y se redirige al usuario a la
             * página de detalle del grupo con un mensaje de confirmación
             */
            error_log("Actualización exitosa, redirigiendo a detalle-grupo");
            $_SESSION['mensaje'] = "Grupo actualizado correctamente.";
            $_SESSION['mensaje_tipo'] = "success";
            header("Location: index.php?page=detalle-grupo&id={$grupo_id}");
            exit();
        } else {
            /**
             * Actualización fallida
             * 
             * Se registra el error en el log y se redirige al usuario de vuelta
             * al formulario de edición con un mensaje de error
             */
            
            /**
             * Extracción del mensaje de error
             * 
             * Se obtiene el mensaje de error específico si está disponible,
             * o se utiliza un mensaje genérico si no lo está
             */
            $mensaje_error = '';
            if (isset($resultado['message'])) {
                $mensaje_error = $resultado['message'];
            } else {
                $mensaje_error = 'Error desconocido';
            }
            error_log("Error en la actualización: " . $mensaje_error);
            
            /**
             * Preparación del mensaje de error para el usuario
             * 
             * Se establece el mensaje de error en la sesión para mostrarlo
             * al usuario en la página de edición
             */
            if (isset($resultado['message'])) {
                $_SESSION['mensaje'] = $resultado['message'];
            } else {
                $_SESSION['mensaje'] = "Error al actualizar el grupo.";
            }
            $_SESSION['mensaje_tipo'] = "danger";
            $_SESSION['form_data'] = $_POST; // Conservar los datos para repoblar el formulario
            header("Location: index.php?page=editar-grupo&id={$grupo_id}");
            exit();
        }
        
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones de la base de datos
         * 
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante las operaciones con la base de datos
         */
        error_log("Error al editar grupo: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje genérico para el usuario, ocultando
         * los detalles técnicos del error por razones de seguridad
         */
        $_SESSION['mensaje'] = "Ha ocurrido un error al procesar tu solicitud. Por favor, inténtalo de nuevo más tarde.";
        $_SESSION['mensaje_tipo'] = "danger";
        
        /**
         * Conservación de los datos del formulario
         * 
         * Se guardan los datos enviados para repoblar el formulario
         * cuando el usuario sea redirigido de vuelta a la página de edición
         */
        $_SESSION['form_data'] = $_POST;
        
        /**
         * Redirección en caso de error
         * 
         * Se redirige al usuario de vuelta al formulario de edición
         * con el mensaje de error
         */
        header("Location: index.php?page=editar-grupo&id={$grupo_id}");
        exit();
    }
} else {
    /**
     * Manejo de acceso directo al controlador
     * 
     * Si se intenta acceder al controlador sin enviar el formulario por POST,
     * se redirige al usuario a la página de listado de sus grupos
     */
    header('Location: index.php?page=mis-grupos');
    exit();
}
