<?php
/**
 * Controlador de Eliminación de Miembros - Join Us
 *
 * Este controlador maneja el proceso de eliminación de un miembro de un grupo.
 * Permite a los administradores de grupos eliminar a otros miembros del grupo.
 * Realiza las siguientes operaciones:
 * 1. Verificación de autenticación del usuario
 * 2. Validación de los datos recibidos
 * 3. Verificación de permisos (solo administradores pueden eliminar miembros)
 * 4. Protección del creador del grupo (no puede ser eliminado)
 * 5. Eliminación del miembro del grupo
 * 6. Manejo de errores y redirección apropiada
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
 * eliminar a un miembro del grupo. Si no hay sesión activa, se redirige
 * a la página de inicio de sesión.
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Validación de datos recibidos
 * 
 * Se verifica que la solicitud sea de tipo POST y que contenga
 * los parámetros necesarios: grupo_id y usuario_id
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['grupo_id']) || !isset($_POST['usuario_id'])) {
    $_SESSION['mensaje'] = "Datos incompletos para realizar la acción.";
    $_SESSION['mensaje_tipo'] = "danger";
    header('Location: index.php?page=principal');
    exit();
}

/**
 * Obtención y sanitización de los IDs
 * 
 * Se extraen los IDs del grupo y del usuario a eliminar,
 * convirtiendo explícitamente a enteros para prevenir inyección SQL
 */
$grupo_id = (int)$_POST['grupo_id']; // Conversión explícita a entero
$usuario_id = (int)$_POST['usuario_id']; // Conversión explícita a entero

/**
 * Inclusión de dependencias
 * 
 * Se cargan los archivos necesarios para la conexión a la base de datos
 * y el modelo de Grupo que contiene la lógica de negocio para gestionar
 * los miembros de un grupo
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

/**
 * Procesamiento de la eliminación del miembro
 * 
 * Se inicia un bloque try-catch para manejar posibles excepciones
 * durante la interacción con la base de datos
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
     * y se carga la información del grupo especificado
     */
    $grupo = new \Modelo\Grupo($db);
    $grupo->obtenerPorId($grupo_id);
    
    /**
     * Verificación de existencia del grupo
     * 
     * Se comprueba que el grupo exista en la base de datos
     * antes de intentar eliminar a un miembro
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
     * Se comprueba que el usuario actual sea administrador del grupo,
     * ya que solo los administradores pueden eliminar miembros
     * 
     * Nota: La función esAdministrador() verifica en la tabla usuario_grupo
     * si el usuario tiene el rol de administrador en este grupo
     */
    if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
        $_SESSION['mensaje'] = "No tienes permisos para realizar esta acción.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=detalle-grupo&id=' . $grupo_id);
        exit();
    }
    
    /**
     * Protección del creador del grupo
     * 
     * Se verifica que no se esté intentando eliminar al creador del grupo,
     * ya que el creador no puede ser eliminado por diseño
     */
    if ($grupo->creador_id == $usuario_id) {
        $_SESSION['mensaje'] = "No se puede eliminar al creador del grupo.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=detalle-grupo&id=' . $grupo_id);
        exit();
    }
    
    /**
     * Eliminación del miembro
     * 
     * Se llama al método eliminarMiembro() del modelo Grupo para eliminar
     * al usuario especificado del grupo
     * 
     * Nota: Este método elimina el registro correspondiente de la tabla
     * usuario_grupo, revocando así la membresía del usuario en el grupo
     */
    if ($grupo->eliminarMiembro($usuario_id)) {
        // Eliminación exitosa
        $_SESSION['mensaje'] = "Usuario eliminado del grupo correctamente.";
        $_SESSION['mensaje_tipo'] = "success";
    } else {
        // Error en la eliminación
        $_SESSION['mensaje'] = "Error al eliminar al usuario del grupo.";
        $_SESSION['mensaje_tipo'] = "danger";
    }
    
} catch (PDOException $e) {
    /**
     * Manejo de excepciones de la base de datos
     * 
     * Se capturan y gestionan las excepciones que puedan ocurrir
     * durante la interacción con la base de datos
     */
    
    /**
     * Registro del error
     * 
     * Se guarda el mensaje de error en el log del sistema para
     * facilitar la depuración y seguimiento de problemas
     */
    error_log("Error al eliminar miembro: " . $e->getMessage());
    
    /**
     * Mensaje de error para el usuario
     * 
     * Se prepara un mensaje genérico para el usuario, ocultando
     * los detalles técnicos del error por razones de seguridad
     */
    $_SESSION['mensaje'] = "Ha ocurrido un error al procesar la solicitud.";
    $_SESSION['mensaje_tipo'] = "danger";
}

/**
 * Redirección final
 * 
 * Independientemente del resultado (exitoso o fallido), se redirige al usuario
 * de vuelta a la página de detalles del grupo donde verá el mensaje
 * con el resultado de la operación
 */
header('Location: index.php?page=detalle-grupo&id=' . $grupo_id);
exit();
