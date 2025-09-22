<?php
/**
 * Controlador de Procesamiento de Eventos - Join Us
 * 
 * Este controlador maneja el procesamiento del formulario de creación de eventos.
 * Se encarga de validar los datos del formulario, verificar los permisos del usuario
 * para crear eventos en un grupo específico, y realizar la inserción en la base de datos.
 */

/**
 * Gestión de sesiones
 * 
 * Se inicia la sesión si no está activa para acceder a los datos del usuario
 * y poder almacenar mensajes de error o éxito
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario haya iniciado sesión antes de permitir
 * la creación de eventos. Si no está autenticado, se redirige al
 * formulario de inicio de sesión
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Procesamiento del formulario
 * 
 * Solo se procesa la solicitud si se recibe mediante el método POST,
 * lo que indica que el formulario ha sido enviado
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Carga de dependencias
     * 
     * Se incluyen los archivos necesarios para la conexión a la base de datos
     * y los modelos que se utilizarán (Evento y Grupo)
     */
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Evento.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    /**
     * Recolección y sanitización de datos del formulario
     * 
     * Se obtienen todos los campos necesarios para crear un evento,
     * aplicando trim() para eliminar espacios en blanco innecesarios
     * y estableciendo valores por defecto para campos no proporcionados
     */
    if (isset($_POST['titulo'])) {
        $titulo = trim($_POST['titulo']);
    } else {
        $titulo = '';
    }
    
    if (isset($_POST['descripcion'])) {
        $descripcion = trim($_POST['descripcion']);
    } else {
        $descripcion = '';
    }
    
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)($_POST['grupo_id']); // Conversión a entero para seguridad
    } else {
        $grupo_id = 0;
    }
    
    if (isset($_POST['fecha_inicio'])) {
        $fecha_inicio = $_POST['fecha_inicio'];
    } else {
        $fecha_inicio = '';
    }
    
    if (isset($_POST['fecha_fin'])) {
        $fecha_fin = $_POST['fecha_fin'];
    } else {
        $fecha_fin = '';
    }
    
    if (isset($_POST['ubicacion'])) {
        $ubicacion = trim($_POST['ubicacion']);
    } else {
        $ubicacion = '';
    }
    
    /**
     * Inicialización del array de errores
     * 
     * Este array almacenará todos los mensajes de error que se generen
     * durante la validación de los datos del formulario
     */
    $errores = [];
    
    /**
     * Validación de datos del formulario
     * 
     * Se realizan diversas comprobaciones para asegurar que los datos
     * proporcionados cumplen con los requisitos mínimos para crear un evento
     */
    // Validación del título (mínimo 3 caracteres)
    if (empty($titulo) || strlen($titulo) < 3) {
        $errores[] = "El título del evento debe tener al menos 3 caracteres.";
    }
    
    // Validación de la descripción (campo obligatorio)
    if (empty($descripcion)) {
        $errores[] = "La descripción del evento es obligatoria.";
    }
    
    // Validación del grupo (debe ser un ID válido)
    if ($grupo_id <= 0) {
        $errores[] = "Debes seleccionar un grupo válido.";
    }
    
    // Validación de la fecha de inicio (formato válido)
    if (empty($fecha_inicio) || strtotime($fecha_inicio) === false) {
        $errores[] = "La fecha de inicio no es válida.";
    }
    
    // Validación de la fecha de finalización (formato válido y posterior a la fecha de inicio)
    if (empty($fecha_fin) || strtotime($fecha_fin) === false) {
        $errores[] = "La fecha de finalización no es válida.";
    } elseif (strtotime($fecha_fin) <= strtotime($fecha_inicio)) {
        $errores[] = "La fecha de finalización debe ser posterior a la fecha de inicio.";
    }
    
    // Validación de la ubicación (campo obligatorio)
    if (empty($ubicacion)) {
        $errores[] = "La ubicación es obligatoria.";
    }
    
    /**
     * Procesamiento y almacenamiento de datos
     * 
     * Si no hay errores de validación, se procede a verificar los permisos del usuario
     * y a guardar el evento en la base de datos
     */
    if (empty($errores)) {
        try {
            /**
             * Conexión a la base de datos
             * 
             * Se crea una instancia de la clase Database y se establece la conexión
             * para realizar operaciones en la base de datos
             */
            $database = new Database();
            $db = $database->connect();
            
            /**
             * Verificación del grupo
             * 
             * Se crea una instancia del modelo Grupo y se obtiene la información
             * del grupo en el que se desea crear el evento
             */
            $grupo = new \Modelo\Grupo($db);
            $grupo->obtenerPorId($grupo_id);
            
            /**
             * Registro de información de depuración
             * 
             * Se registra información del grupo y del usuario actual para facilitar
             * la depuración en caso de problemas
             */
            error_log("Información del grupo: ID={$grupo_id}, Nombre={$grupo->nombre}, Creador={$grupo->creador_id}");
            error_log("Usuario actual: ID={$_SESSION['usuario']['id']}");
            
            /**
             * Verificación de membresía en el grupo
             * 
             * Se comprueba si el usuario es miembro del grupo utilizando el método
             * esMiembro del modelo Grupo, que devuelve 'admin', 'miembro' o false
             */
            $rol = $grupo->esMiembro($_SESSION['usuario']['id']);
            $mensaje_rol = '';
            if ($rol) {
                $mensaje_rol = $rol; // 'admin' o 'miembro'
            } else {
                $mensaje_rol = "No es miembro";
            }
            error_log("Resultado de esMiembro: " . $mensaje_rol);
            
            /**
             * Verificación de rol de administrador
             * 
             * Se comprueba si el usuario es administrador del grupo utilizando
             * el método esAdministrador del modelo Grupo
             */
            $es_admin = $grupo->esAdministrador($_SESSION['usuario']['id']);
            $mensaje_admin = '';
            if ($es_admin) {
                $mensaje_admin = "Sí";
            } else {
                $mensaje_admin = "No";
            }
            error_log("¿Es administrador del grupo?: " . $mensaje_admin);
            
            /**
             * Verificación de rol de creador
             * 
             * Se comprueba si el usuario es el creador del grupo comparando
             * el ID del creador con el ID del usuario actual
             */
            $es_creador = ($grupo->creador_id == $_SESSION['usuario']['id']);
            $mensaje_creador = '';
            if ($es_creador) {
                $mensaje_creador = "Sí";
            } else {
                $mensaje_creador = "No";
            }
            error_log("¿Es creador del grupo?: " . $mensaje_creador);
            
            /**
             * Verificación directa en la base de datos
             * 
             * Como medida adicional de seguridad, se verifica directamente en la
             * tabla usuario_grupo si el usuario tiene el flag es_administrador
             * establecido a 1 (true)
             */
            $query_admin = "SELECT es_administrador FROM usuario_grupo 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt_admin = $db->prepare($query_admin);
            $stmt_admin->bindParam(':usuario_id', $_SESSION['usuario']['id']);
            $stmt_admin->bindParam(':grupo_id', $grupo_id);
            $stmt_admin->execute();
            
            $es_admin_directo = false;
            if ($row = $stmt_admin->fetch(PDO::FETCH_ASSOC)) {
                $es_admin_directo = (bool)$row['es_administrador'];
                $mensaje_admin_directo = '';
                if ($es_admin_directo) {
                    $mensaje_admin_directo = "1";
                } else {
                    $mensaje_admin_directo = "0";
                }
                error_log("Verificación directa de es_administrador: " . $mensaje_admin_directo);
            }
            
            /**
             * Verificación de permisos para crear eventos
             * 
             * Solo los administradores, el creador del grupo o los miembros con
             * el flag es_administrador=1 pueden crear eventos en el grupo
             */
            if ($es_admin || $es_creador || $es_admin_directo || $rol == 'admin') {
                /**
                 * Creación del evento
                 * 
                 * Se crea una instancia del modelo Evento y se asignan los valores
                 * obtenidos del formulario a sus propiedades
                 */
                $evento = new \Modelo\Evento($db);
                
                // Asignación de propiedades al modelo de evento
                $evento->titulo = $titulo;
                $evento->descripcion = $descripcion;
                $evento->grupo_id = $grupo_id;
                $evento->creador_id = $_SESSION['usuario']['id']; // Usuario actual como creador
                $evento->fecha_inicio = $fecha_inicio; // Se mapeará a fecha_hora en el modelo
                $evento->fecha_fin = $fecha_fin; // Fecha de finalización del evento
                $evento->ubicacion = $ubicacion;
                
                /**
                 * Persistencia del evento en la base de datos
                 * 
                 * Se llama al método crear() del modelo Evento para insertar
                 * el nuevo evento en la base de datos
                 */
                if ($evento->crear()) {
                    /**
                     * Creación exitosa
                     * 
                     * Se guarda un mensaje de éxito en la sesión y se redirige
                     * al usuario a la página principal
                     */
                    $_SESSION['mensaje_exito'] = "¡Evento creado exitosamente!";
                    header('Location: index.php?page=principal');
                    exit();
                } else {
                    /**
                     * Error en la creación
                     * 
                     * Si el método crear() devuelve false, se añade un mensaje
                     * de error genérico al array de errores
                     */
                    $errores[] = "Error al crear el evento. Por favor, inténtalo de nuevo.";
                }
            } else {
                /**
                 * Permisos insuficientes
                 * 
                 * Si el usuario no tiene los permisos necesarios para crear eventos
                 * en este grupo, se añade un mensaje de error al array de errores
                 */
                $errores[] = "No tienes permiso para crear eventos en este grupo.";
            }
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se añade un mensaje
             * de error al array de errores para mostrar al usuario
             */
            error_log("Error al crear evento: " . $e->getMessage());
            $errores[] = "Error en el servidor: " . $e->getMessage();
        }
    }
    
    /**
     * Manejo de errores y redirección
     * 
     * Si hay errores en el proceso, se guardan en la sesión junto con los datos
     * del formulario para poder mostrarlos al usuario y permitir la corrección
     */
    if (!empty($errores)) {
        $_SESSION['error_evento'] = $errores;
        $_SESSION['form_data'] = [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'grupo_id' => $grupo_id,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'ubicacion' => $ubicacion
        ];
        header('Location: index.php?page=crear-evento');
        exit();
    }
} else {
    /**
     * Acceso directo al controlador
     * 
     * Si se intenta acceder directamente a este archivo sin enviar el formulario,
     * se redirige al usuario a la página de creación de eventos
     */
    header('Location: index.php?page=crear-evento');
    exit();
}
