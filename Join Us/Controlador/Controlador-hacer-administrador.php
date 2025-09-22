<?php
/**
 * Controlador de Promoción a Administrador - Join Us
 *
 * Este controlador maneja el proceso de promoción de un miembro de un grupo
 * a rol de administrador. Permite a los administradores existentes otorgar
 * privilegios de administración a otros miembros del grupo.
 * Realiza las siguientes operaciones:
 * 1. Verificación de autenticación del usuario
 * 2. Validación de los datos recibidos
 * 3. Verificación de permisos (solo administradores pueden promover a otros)
 * 4. Promoción del miembro a administrador
 * 5. Manejo de errores y redirección apropiada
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
 * promover a un miembro a administrador. Si no hay sesión activa, se redirige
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
 * Se extraen los IDs del grupo y del usuario a promover,
 * convirtiendo explícitamente a enteros para prevenir inyección SQL
 */
$grupo_id = (int)$_POST['grupo_id']; // Conversión explícita a entero
$usuario_id = (int)$_POST['usuario_id']; // Conversión explícita a entero

/**
 * Inclusión de dependencias
 * 
 * Se cargan los archivos necesarios para la conexión a la base de datos
 * y el modelo de Grupo que contiene la lógica de negocio para gestionar
 * los roles de los miembros de un grupo
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

/**
 * Procesamiento de la promoción a administrador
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
     * antes de intentar promover a un miembro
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
     * ya que solo los administradores pueden promover a otros miembros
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
     * Promoción a administrador
     * 
     * Se llama al método hacerAdministrador() del modelo Grupo para promover
     * al usuario especificado a rol de administrador
     * 
     * Nota: Este método actualiza el campo es_administrador a 1 en la tabla
     * usuario_grupo para el usuario y grupo especificados
     */
    if ($grupo->hacerAdministrador($usuario_id)) {
        // Promoción exitosa
        $_SESSION['mensaje'] = "Usuario promovido a administrador correctamente.";
        $_SESSION['mensaje_tipo'] = "success";
    } else {
        // Error en la promoción
        $_SESSION['mensaje'] = "Error al promover al usuario a administrador.";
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
    error_log("Error al hacer administrador: " . $e->getMessage());
    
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
