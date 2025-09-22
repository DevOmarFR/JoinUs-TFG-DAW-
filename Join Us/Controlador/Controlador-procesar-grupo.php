<?php
/**
 * Controlador de Procesamiento de Grupos - Join Us
 *
 * Este controlador maneja la creación de nuevos grupos en la aplicación.
 * Realiza las siguientes operaciones:
 * 1. Validación de los datos del formulario (nombre, descripción, tipo)
 * 2. Creación del grupo en la base de datos
 * 3. Asignación automática del creador como miembro y administrador del grupo
 * 4. Manejo de errores y redirección apropiada
 */

// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden crear grupos
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario de creación de grupo
 * 
 * Se verifica que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de creación de grupo
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Incluir la configuración de la base de datos y modelos necesarios
    // Se utilizan rutas absolutas para evitar problemas de inclusión
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Obtención y sanitización de datos del formulario
     */
    
    // Obtener y sanitizar el nombre del grupo
    if (isset($_POST['nombre'])) {
        $nombre = trim($_POST['nombre']); // Eliminar espacios innecesarios
    } else {
        $nombre = '';
    }
    
    // Obtener y sanitizar la descripción del grupo
    if (isset($_POST['descripcion'])) {
        $descripcion = trim($_POST['descripcion']);
    } else {
        $descripcion = '';
    }
    
    /**
     * Procesamiento del tipo de grupo (público o privado)
     * 
     * La tabla 'grupos' utiliza un campo 'es_publico' de tipo tinyint(1)
     * donde 1 = público y 0 = privado
     */
    if (isset($_POST['tipo'])) {
        $tipo = $_POST['tipo'];
    } else {
        $tipo = 'publico'; // Valor por defecto: público
    }
    
    // Convertir el valor de tipo (string) a es_publico (int)
    if ($tipo === 'publico') {
        $es_publico = 1; // Grupo público
    } else {
        $es_publico = 0; // Grupo privado
    }
    
    // Array para almacenar posibles errores de validación
    $errores = [];
    
    /**
     * Validación de datos del grupo
     */
    
    // Validación del nombre: debe tener al menos 3 caracteres
    if (empty($nombre) || strlen($nombre) < 3) {
        $errores[] = "El nombre del grupo debe tener al menos 3 caracteres.";
    }
    
    // Validación de la descripción: es un campo obligatorio
    if (empty($descripcion)) {
        $errores[] = "La descripción del grupo es obligatoria.";
    }
    
    /**
     * Proceso de creación del grupo
     * 
     * Si la validación de datos fue exitosa, se procede a:
     * 1. Crear el grupo en la base de datos
     * 2. Verificar que el creador sea añadido como miembro y administrador
     * 3. Redirigir a la página principal con mensaje de éxito
     */
    if (empty($errores)) {
        try {
            // Establecer conexión con la base de datos
            $database = new Database();
            $db = $database->connect();
            
            // Crear instancia del modelo de grupo con namespace completo
            // para evitar conflictos de nombres
            $grupo = new \Modelo\Grupo($db);
            
            /**
             * Asignación de datos validados al modelo
             * 
             * Se transfieren los datos del formulario a las propiedades
             * del modelo antes de realizar la operación de creación
             */
            $grupo->nombre = $nombre;
            $grupo->descripcion = $descripcion;
            $grupo->es_publico = $es_publico;
            $grupo->creador_id = $_SESSION['usuario']['id']; // ID del usuario actual como creador
            
            /**
             * Creación del grupo en la base de datos
             * 
             * El método crear() del modelo Grupo:
             * 1. Inserta el registro en la tabla 'grupos'
             * 2. Intenta añadir al creador como miembro y administrador
             * 3. Devuelve true si la operación fue exitosa
             */
            if ($grupo->crear()) {
                // Obtener el ID asignado al grupo recién creado
                $grupo_id = $grupo->id;
                
                /**
                 * Verificación de pertenencia al grupo
                 * 
                 * Se comprueba que el usuario creador haya sido añadido
                 * correctamente como miembro del grupo en la tabla usuario_grupo
                 */
                $query = "SELECT * FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':usuario_id', $_SESSION['usuario']['id']);
                $stmt->bindParam(':grupo_id', $grupo_id);
                $stmt->execute();
                
                // Verificar si se encontró algún registro
                $es_miembro = $stmt->rowCount() > 0;
                
                /**
                 * Mecanismo de respaldo para asegurar la pertenencia
                 * 
                 * Si por algún motivo el método crear() del modelo no añadió
                 * al usuario como miembro, se fuerza la inserción directamente
                 */
                if (!$es_miembro) {
                    $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id, es_administrador) VALUES (:usuario_id, :grupo_id, 1)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':usuario_id', $_SESSION['usuario']['id']);
                    $stmt->bindParam(':grupo_id', $grupo_id);
                    $stmt->execute();
                }
                
                /**
                 * Finalización exitosa del proceso
                 * 
                 * Se guarda un mensaje de éxito en la sesión para mostrarlo
                 * en la página principal y se redirige al usuario
                 */
                $_SESSION['mensaje_exito'] = "¡Grupo creado exitosamente!";
                header('Location: index.php?page=principal');
                exit();
            } else {
                // Error en la creación del grupo
                $errores[] = "Error al crear el grupo. Por favor, inténtalo de nuevo.";
            }
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registran detalles completos del error en el log del sistema
             * para facilitar la depuración y solución de problemas
             */
            error_log("Error al crear grupo: " . $e->getMessage());
            error_log("Consulta SQL: " . $query);
            error_log("Traza: " . $e->getTraceAsString());
            
            // Mensaje de error para el usuario con detalles técnicos
            // En un entorno de producción, se recomendaría mostrar un mensaje genérico
            $errores[] = "Error en el servidor: " . $e->getMessage();
        }
    }
    
    /**
     * Manejo de errores y redirección
     * 
     * Si ocurrieron errores durante el proceso de creación del grupo:
     * 1. Se almacenan los mensajes de error en la sesión
     * 2. Se guardan los datos del formulario para repoblarlo
     * 3. Se redirige de vuelta al formulario de creación
     */
    if (!empty($errores)) {
        // Guardar mensajes de error en la sesión para mostrarlos en la vista
        $_SESSION['error_grupo'] = $errores;
        
        // Guardar los datos del formulario para repoblar los campos
        // Esto mejora la experiencia de usuario al no tener que reintroducir todos los datos
        $_SESSION['form_data'] = [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'tipo' => $tipo
        ];
        
        // Redireccionar al formulario de creación de grupo
        header('Location: index.php?page=crear-grupo');
        exit();
    }
} else {
    /**
     * Acceso directo al controlador
     * 
     * Si se intenta acceder directamente al controlador (sin POST)
     * se redirige al formulario de creación de grupo
     */
    header('Location: index.php?page=crear-grupo');
    exit();
}
