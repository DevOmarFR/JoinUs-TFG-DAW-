<?php
/**
 * Controlador de Cambio de Contraseña - Join Us
 *
 * Este controlador maneja el proceso de cambio de contraseña para usuarios autenticados.
 * Realiza las siguientes operaciones:
 * 1. Validación de la contraseña actual del usuario
 * 2. Validación de la nueva contraseña (longitud, complejidad, coincidencia)
 * 3. Actualización de la contraseña en la base de datos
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
 * el cambio de contraseña. Si no hay sesión activa, se redirige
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
 * que se ha enviado el formulario de cambio de contraseña.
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
 * Obtención de datos del formulario
 * 
 * Se extraen los datos enviados por el usuario desde el formulario
 * de cambio de contraseña
 */
// Obtener la contraseña actual
if (isset($_POST['password_actual'])) {
    $password_actual = $_POST['password_actual']; // No se aplica trim() para permitir espacios en la contraseña
} else {
    $password_actual = '';
}

// Obtener la nueva contraseña
if (isset($_POST['nueva_password'])) {
    $nueva_password = $_POST['nueva_password']; // No se aplica trim() para permitir espacios en la contraseña
} else {
    $nueva_password = '';
}

// Obtener la confirmación de la nueva contraseña
if (isset($_POST['confirmar_password'])) {
    $confirmar_password = $_POST['confirmar_password']; // No se aplica trim() para permitir espacios en la contraseña
} else {
    $confirmar_password = '';
}

/**
 * Validación de datos
 * 
 * Se realizan comprobaciones para asegurar que los datos
 * cumplen con los requisitos de seguridad antes de proceder
 * con el cambio de contraseña
 */
$errores = [];

// Validación de la contraseña actual (campo obligatorio)
if (empty($password_actual)) {
    $errores[] = "La contraseña actual es obligatoria.";
}

// Validación de la nueva contraseña (campo obligatorio y criterios de seguridad)
if (empty($nueva_password)) {
    $errores[] = "La nueva contraseña es obligatoria.";
} elseif (strlen($nueva_password) < 8) {
    // Verificación de longitud mínima para mayor seguridad
    $errores[] = "La nueva contraseña debe tener al menos 8 caracteres.";
} elseif (!preg_match('/[A-Z]/', $nueva_password) || 
          !preg_match('/[a-z]/', $nueva_password) || 
          !preg_match('/[0-9]/', $nueva_password)) {
    // Verificación de complejidad (mayúsculas, minúsculas y números)
    $errores[] = "La nueva contraseña debe contener al menos una mayúscula, una minúscula y un número.";
}

// Verificación de coincidencia entre la nueva contraseña y su confirmación
if ($nueva_password !== $confirmar_password) {
    $errores[] = "Las contraseñas no coinciden.";
}

/**
 * Manejo de errores de validación
 * 
 * Si se detectaron errores en la validación, se almacenan en la sesión
 * y se redirige al usuario de vuelta al formulario de cambio de contraseña
 * para que pueda corregir los datos introducidos
 */
if (!empty($errores)) {
    $_SESSION['errores_password'] = $errores;
    // Se redirige a la pestaña de configuración del perfil donde está el formulario de cambio de contraseña
    header('Location: index.php?page=perfil#configuracion');
    exit();
}

/**
 * Proceso de cambio de contraseña
 * 
 * Si la validación de datos fue exitosa, se procede a verificar
 * la contraseña actual y actualizar la contraseña en la base de datos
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
     * Verificación de la contraseña actual
     * 
     * Se comprueba que la contraseña actual proporcionada coincida
     * con la almacenada en la base de datos para el usuario. Esta
     * verificación es crucial como medida de seguridad antes de
     * permitir el cambio de contraseña.
     */
    if (!$usuario->verificarPassword($password_actual)) {
        // Si la contraseña actual es incorrecta, se notifica al usuario
        $_SESSION['errores_password'] = ["La contraseña actual es incorrecta."];
        header('Location: index.php?page=perfil#configuracion');
        exit();
    }
    
    /**
     * Actualización de la contraseña
     * 
     * Una vez verificada la contraseña actual, se procede a actualizar
     * la contraseña en la base de datos con el nuevo valor proporcionado.
     * El modelo Usuario se encarga de generar el hash seguro de la nueva contraseña.
     */
    if ($usuario->cambiarPassword($nueva_password)) {
        /**
         * Mensaje de éxito
         * 
         * Si la actualización fue exitosa, se prepara un mensaje de éxito
         * para mostrar al usuario en la página de perfil
         */
        $_SESSION['mensaje_password'] = [
            'tipo' => 'success',
            'texto' => 'Contraseña actualizada correctamente.'
        ];
    } else {
        /**
         * Mensaje de error
         * 
         * Si la actualización falló, se prepara un mensaje de error
         * para informar al usuario
         */
        $_SESSION['mensaje_password'] = [
            'tipo' => 'danger',
            'texto' => 'Error al actualizar la contraseña. Por favor, inténtalo de nuevo.'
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
    $_SESSION['mensaje_password'] = [
        'tipo' => 'danger',
        'texto' => 'Error en la base de datos: ' . $e->getMessage()
    ];
}

/**
 * Redirección final
 * 
 * Una vez completado el proceso (exitoso o no), se redirige al usuario
 * de vuelta a la página de perfil con la pestaña de configuración activa
 * para que pueda ver el resultado de la operación
 */
$_SESSION['active_tab'] = 'configuracion';
header('Location: index.php?page=perfil');
exit();
