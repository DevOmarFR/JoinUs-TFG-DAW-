<?php
/**
 * Controlador de Actualización de Perfil - Join Us
 *
 * Este controlador maneja la actualización de la información personal del usuario en la aplicación.
 * Realiza las siguientes operaciones:
 * 1. Validación de los datos del formulario (nombre completo y teléfono)
 * 2. Verificación de que el teléfono no esté ya registrado por otro usuario
 * 3. Actualización de los datos del usuario en la base de datos
 * 4. Actualización de la información en la sesión actual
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
 * la actualización del perfil. Si no hay sesión activa, se redirige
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
 * que se ha enviado el formulario de actualización de perfil.
 * Si se intenta acceder directamente al controlador, se redirige
 * a la página de perfil.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=perfil');
    exit();
}

/**
 * Inclusión de dependencias
 * 
 * Se cargan los archivos necesarios para la conexión a la base de datos
 * y el modelo de Usuario que contiene la lógica de negocio
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Usuario.php';

/**
 * Obtención y sanitización de datos del formulario
 * 
 * Se extraen los datos enviados por el usuario y se aplican
 * filtros básicos como la eliminación de espacios en blanco
 * innecesarios al inicio y final de las cadenas
 */
// Obtener y sanitizar el nombre completo
if (isset($_POST['nombre_completo'])) {
    $nombre_completo = trim($_POST['nombre_completo']);
} else {
    $nombre_completo = '';
}

// Obtener y sanitizar el teléfono
if (isset($_POST['telefono'])) {
    $telefono = trim($_POST['telefono']);
} else {
    $telefono = '';
}

/**
 * Validación de datos
 * 
 * Se realizan comprobaciones para asegurar que los datos
 * cumplen con los requisitos mínimos antes de proceder
 * con la actualización en la base de datos
 */
$errores = [];

// Validación del nombre completo (campo obligatorio)
if (empty($nombre_completo)) {
    $errores[] = "El nombre de usuario es obligatorio.";
}

// Validación del teléfono (campo obligatorio y formato específico)
if (empty($telefono)) {
    $errores[] = "El teléfono es obligatorio.";
} elseif (!preg_match('/^[0-9]{9}$/', $telefono)) {
    // Verificación de que el teléfono tenga exactamente 9 dígitos numéricos (formato español)
    $errores[] = "El teléfono debe tener 9 dígitos numéricos.";
}

/**
 * Manejo de errores de validación
 * 
 * Si se detectaron errores en la validación, se almacenan en la sesión
 * y se redirige al usuario de vuelta al formulario de perfil para que
 * pueda corregir los datos introducidos
 */
if (!empty($errores)) {
    $_SESSION['errores_perfil'] = $errores;
    header('Location: index.php?page=perfil');
    exit();
}

/**
 * Proceso de actualización del perfil
 * 
 * Si la validación de datos fue exitosa, se procede a actualizar
 * la información del usuario en la base de datos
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
     * Creación de instancia del modelo Usuario
     * 
     * Se inicializa el modelo con la conexión a la base de datos
     * y se establece el ID del usuario actual desde la sesión
     */
    $usuario = new Usuario($db);
    $usuario->id = $_SESSION['usuario']['id'];
    
    /**
     * Verificación de unicidad del teléfono
     * 
     * Se comprueba que el teléfono proporcionado no esté siendo utilizado
     * por otro usuario diferente al actual. Esta verificación es crucial
     * para mantener la integridad de los datos y evitar duplicados.
     */
    $query = "SELECT id FROM usuarios WHERE telefono = :telefono AND id != :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':telefono', $telefono);
    $stmt->bindParam(':id', $usuario->id);
    $stmt->execute();
    
    /**
     * Manejo de conflicto de teléfono
     * 
     * Si el teléfono ya está siendo utilizado por otro usuario,
     * se notifica al usuario y se interrumpe el proceso de actualización
     */
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['errores_perfil'] = ["El número de teléfono ya está registrado por otro usuario."];
        header('Location: index.php?page=perfil');
        exit();
    }
    
    /**
     * Asignación de nuevos valores al modelo
     * 
     * Se establecen los nuevos valores validados en las propiedades
     * del modelo Usuario para su posterior actualización en la base de datos
     */
    $usuario->nombre_completo = $nombre_completo;
    $usuario->telefono = $telefono;
    
    /**
     * Actualización del perfil en la base de datos
     * 
     * Se ejecuta el método actualizarPerfil() del modelo Usuario
     * que realiza la actualización en la base de datos
     */
    if ($usuario->actualizarPerfil()) {
        /**
         * Actualización de datos en la sesión
         * 
         * Si la actualización en la base de datos fue exitosa,
         * se actualizan también los datos en la sesión actual
         * para reflejar los cambios inmediatamente
         */
        $_SESSION['usuario']['nombre'] = $nombre_completo;
        
        /**
         * Mensaje de éxito
         * 
         * Se prepara un mensaje de éxito para mostrar al usuario
         * en la página de perfil
         */
        $_SESSION['mensaje'] = [
            'tipo' => 'success',
            'texto' => 'Perfil actualizado correctamente.'
        ];
    } else {
        /**
         * Mensaje de error
         * 
         * Si la actualización falló, se prepara un mensaje de error
         * para informar al usuario
         */
        $_SESSION['mensaje'] = [
            'tipo' => 'danger',
            'texto' => 'Error al actualizar el perfil. Por favor, inténtalo de nuevo.'
        ];
    }
} catch (PDOException $e) {
    /**
     * Manejo de excepciones de la base de datos
     * 
     * Se capturan y registran las excepciones que puedan ocurrir
     * durante la interacción con la base de datos, y se prepara
     * un mensaje de error para el usuario
     */
    $_SESSION['mensaje'] = [
        'tipo' => 'danger',
        'texto' => 'Error en la base de datos: ' . $e->getMessage()
    ];
}

/**
 * Redirección final
 * 
 * Una vez completado el proceso (exitoso o no), se redirige al usuario
 * de vuelta a la página de perfil donde podrá ver el resultado
 * de la operación
 */
header('Location: index.php?page=perfil');
exit();
