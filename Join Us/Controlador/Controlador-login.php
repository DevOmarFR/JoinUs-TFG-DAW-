<?php
/**
 * Controlador de Login - Join Us
 *
 * Este controlador maneja el proceso de autenticación de usuarios en la aplicación.
 * Realiza las siguientes operaciones:
 * 1. Validación de las credenciales introducidas (email y contraseña)
 * 2. Verificación de las credenciales contra la base de datos
 * 3. Creación de la sesión de usuario si la autenticación es exitosa
 * 4. Manejo de errores y redirección apropiada
 */

// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir configuración de la base de datos y modelo de usuario
// Se utilizan rutas absolutas para evitar problemas de inclusión
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Usuario.php';

/**
 * Procesamiento del formulario de login
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de inicio de sesión
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Obtención y sanitización de credenciales
     * 
     * Se extraen los datos del formulario y se aplican filtros
     * para prevenir inyecciones y otros ataques
     */
    if (isset($_POST['email'])) {
        // Sanitización del email: eliminar espacios y caracteres inválidos
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    } else {
        $email = '';
    }
    
    if (isset($_POST['password'])) {
        // La contraseña no se sanitiza para permitir caracteres especiales
        $password = $_POST['password'];
    } else {
        $password = '';
    }
    
    // Array para almacenar posibles errores de validación
    $errores = [];

    /**
     * Validación del formato de email
     * 
     * Se verifica que el email tenga un formato válido
     * antes de intentar la autenticación
     */
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Por favor, introduce un email válido.";
    }

    /**
     * Validación de la contraseña
     * 
     * Se verifica que se haya proporcionado una contraseña
     * La validación completa se realiza en el modelo
     */
    if (empty($password)) {
        $errores[] = "Por favor, introduce tu contraseña.";
    }

    /**
     * Proceso de autenticación
     * 
     * Si la validación básica de credenciales fue exitosa, se procede a:
     * 1. Verificar las credenciales contra la base de datos
     * 2. Crear la sesión de usuario si la autenticación es exitosa
     * 3. Redirigir al dashboard o mostrar mensaje de error
     */
    if (empty($errores)) {
        try {
            // Establecer conexión con la base de datos
            $database = new Database();
            $db = $database->connect();
            
            // Crear instancia del modelo de usuario para operaciones en la BD
            $usuario = new Usuario($db);
            
            /**
             * Verificación de credenciales
             * 
             * El método verificarCredenciales del modelo Usuario:
             * 1. Busca el usuario por email
             * 2. Verifica el hash de la contraseña
             * 3. Carga los datos del usuario si la autenticación es exitosa
             */
            if ($usuario->verificarCredenciales($email, $password)) {
                /**
                 * Creación de la sesión de usuario
                 * 
                 * Se almacenan los datos básicos del usuario en la sesión
                 * para mantener el estado de autenticación a través de la aplicación
                 */
                $_SESSION['usuario'] = [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre_completo,
                    'email' => $usuario->email
                ];
                
                // Redirección a la página principal (dashboard) tras login exitoso
                header('Location: index.php?page=principal');
                exit();
            } else {
                // Mensaje genérico para no revelar si el email existe o la contraseña es incorrecta
                // Esto es una medida de seguridad para prevenir ataques de enumeración
                $errores[] = "Email o contraseña incorrectos.";
            }
            
        } catch (PDOException $e) {
            // Captura y registro de excepciones de la base de datos
            error_log("Error en el login: " . $e->getMessage());
            
            // Mensaje genérico para el usuario, ocultando detalles técnicos
            $errores[] = "Error en el servidor. Por favor, inténtalo de nuevo más tarde.";
        }
    }
    
    /**
     * Manejo de errores de autenticación
     * 
     * Si ocurrieron errores durante el proceso de autenticación:
     * 1. Se almacenan los mensajes de error en la sesión
     * 2. Se guarda el email introducido para repoblar el formulario
     * 3. Se redirige de vuelta al formulario de inicio de sesión
     */
    if (!empty($errores)) {
        // Guardar mensajes de error en la sesión para mostrarlos en la vista
        $_SESSION['error_login'] = $errores;
        
        // Guardar el email para repoblar el campo en el formulario
        // Esto mejora la experiencia de usuario al no tener que reintroducir el email
        $_SESSION['email_anterior'] = $email;
    }
    
    // Redireccionar al formulario de inicio de sesión
    header('Location: index.php?page=inicio-sesion');
    exit();
} else {
    // Si se accede directamente al controlador (sin POST)
    // redirigir al formulario de inicio de sesión
    header('Location: index.php?page=inicio-sesion');
    exit();
}
