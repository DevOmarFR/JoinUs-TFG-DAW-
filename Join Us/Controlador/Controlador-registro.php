<?php
/**
 * Controlador de Registro - Join Us
 *
 * Este controlador maneja el proceso de registro de nuevos usuarios en la aplicación.
 * Realiza las siguientes operaciones:
 * 1. Validación de los datos del formulario (nombre, teléfono, email, contraseña)
 * 2. Verificación de que el email y teléfono no estén ya registrados
 * 3. Creación del nuevo usuario en la base de datos
 * 4. Inicio de sesión automático tras un registro exitoso
 * 5. Manejo de errores y redirección apropiada
 */

// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir configuración de la base de datos y modelo de usuario
// Se utilizan rutas absolutas para evitar problemas de inclusión
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Usuario.php';

// Verificar si la solicitud es de tipo POST (envío del formulario)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Registro de datos recibidos para facilitar la depuración
    error_log('Datos del formulario: ' . print_r($_POST, true));
    
    // Array para almacenar los mensajes de error durante la validación
    $errores = [];
    
    /**
     * Validación del nombre de usuario
     * - Debe existir en el formulario
     * - Se eliminan espacios en blanco al inicio y final
     * - Debe tener entre 3 y 100 caracteres
     */
    if (isset($_POST['nombre'])) {
        $nombre = trim($_POST['nombre']); // Eliminar espacios innecesarios
    } else {
        $nombre = '';
    }
    
    if (empty($nombre) || strlen($nombre) < 3 || strlen($nombre) > 100) {
        $errores[] = "El nombre de usuario debe tener entre 3 y 100 caracteres.";
    }
    
    /**
     * Validación del número de teléfono
     * - Debe existir en el formulario
     * - Se eliminan espacios en blanco
     * - Debe ser un número de 9 dígitos (formato español)
     */
    if (isset($_POST['telefono'])) {
        $telefono = trim($_POST['telefono']);
    } else {
        $telefono = '';
    }
    
    if (!preg_match('/^[0-9]{9}$/', $telefono)) {
        $errores[] = "El teléfono debe tener exactamente 9 dígitos.";
    }
    
    /**
     * Validación del correo electrónico
     * - Debe existir en el formulario
     * - Se sanitiza para eliminar caracteres no válidos en emails
     * - Se verifica que tenga un formato válido de email
     */
    if (isset($_POST['email'])) {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    } else {
        $email = '';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Por favor, introduce un email válido.";
    }
    
    /**
     * Validación de la contraseña
     * - Debe existir en el formulario
     * - Debe tener al menos 8 caracteres
     * - Debe contener al menos: una mayúscula, una minúscula y un número
     * - La confirmación debe coincidir con la contraseña original
     */
    if (isset($_POST['password'])) {
        $password = $_POST['password']; // No se hace trim() para permitir espacios en la contraseña
    } else {
        $password = '';
    }
    
    if (isset($_POST['confirm_password'])) {
        $confirm_password = $_POST['confirm_password'];
    } else {
        $confirm_password = '';
    }
    
    // Validaciones de seguridad para la contraseña
    if (strlen($password) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (!preg_match('/[A-Z]/', $password) || 
              !preg_match('/[a-z]/', $password) || 
              !preg_match('/[0-9]/', $password)) {
        $errores[] = "La contraseña debe contener al menos una mayúscula, una minúscula y un número.";
    } elseif ($password !== $confirm_password) {
        $errores[] = "Las contraseñas no coinciden.";
    }
    
    /**
     * Proceso de registro del usuario
     * 
     * Si la validación de datos fue exitosa, se procede a:
     * 1. Verificar que el email y teléfono no existan ya en la base de datos
     * 2. Crear el nuevo usuario
     * 3. Iniciar sesión automáticamente
     * 4. Redirigir al dashboard
     */
    if (empty($errores)) {
        try {
            // Establecer conexión con la base de datos
            $database = new Database();
            $db = $database->connect();
            
            // Crear instancia del modelo de usuario para operaciones en la BD
            $usuario = new Usuario($db);
            
            /**
             * Verificación de unicidad de email
             * Es crucial que cada email esté asociado a un único usuario
             * para mantener la integridad de la autenticación
             */
            if ($usuario->emailExiste($email)) {
                $errores[] = "El email ya está registrado.";
            }
            
            /**
             * Verificación de unicidad de teléfono
             * Cada teléfono debe estar asociado a un único usuario
             * para evitar duplicados y posibles problemas de seguridad
             */
            if ($usuario->telefonoExiste($telefono)) {
                $errores[] = "El teléfono ya está registrado.";
            }
            
            // Proceder con la creación del usuario si no hay errores de unicidad
            if (empty($errores)) {
                // Asignar los datos validados al modelo de usuario
                $usuario->nombre_completo = $nombre;
                $usuario->email = $email;
                $usuario->telefono = $telefono;
                $usuario->password = $password; // El modelo se encargará de hacer el hash
                
                // Intentar registrar el usuario en la base de datos
                if ($usuario->registrar()) {
                    // Registro exitoso - Guardar información para depuración
                    error_log("Usuario insertado con ID: " . $usuario->id);
                    
                    /**
                     * Inicio de sesión automático
                     * Después de un registro exitoso, se inicia sesión automáticamente
                     * para mejorar la experiencia de usuario y evitar un paso adicional
                     */
                    $_SESSION['usuario'] = [
                        'id' => $usuario->id,
                        'nombre' => $usuario->nombre_completo,
                        'email' => $usuario->email
                    ];
                    
                    // Redirección a la página principal (dashboard)
                    header('Location: index.php?page=principal');
                    exit();
                } else {
                    // Error al insertar en la base de datos
                    error_log("Error al insertar usuario");
                    $errores[] = "Error al registrar el usuario. Por favor, inténtalo de nuevo.";
                }
            }
            
        } catch (PDOException $e) {
            // Captura de excepciones de la base de datos
            error_log("Excepción al registrar usuario: " . $e->getMessage());
            $errores[] = "Error en la base de datos: " . $e->getMessage();
        }
    }
    
    /**
     * Manejo de errores y redirección
     * 
     * Si ocurrieron errores durante el proceso de registro:
     * 1. Se almacenan los mensajes de error en la sesión
     * 2. Se guardan los valores introducidos para repoblar el formulario
     * 3. Se redirige de vuelta al formulario de registro
     */
    if (!empty($errores)) {
        // Guardar mensajes de error en la sesión para mostrarlos en la vista
        $_SESSION['errores_registro'] = $errores;
        
        // Guardar los valores del formulario para repoblar los campos
        // Esto mejora la experiencia de usuario al no tener que reintroducir todos los datos
        $_SESSION['valores_registro'] = [
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono
        ];
    }
    
    // Redireccionar al formulario de registro
    header('Location: index.php?page=registro');
    exit();
} else {
    // Si se accede directamente al controlador (sin POST)
    // redirigir al formulario de registro
    header('Location: index.php?page=registro');
    exit();
}
