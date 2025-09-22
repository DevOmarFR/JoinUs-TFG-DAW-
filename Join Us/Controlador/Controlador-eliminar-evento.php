<?php
/**
 * Controlador de Eliminación de Eventos - Join Us
 *
 * Este controlador maneja el proceso de eliminación de eventos existentes.
 * Permite a los administradores de grupos eliminar eventos que pertenecen
 * a sus grupos. Realiza las siguientes operaciones:
 * 1. Verificación de autenticación del usuario
 * 2. Validación del ID del evento a eliminar
 * 3. Verificación de permisos (solo administradores pueden eliminar eventos)
 * 4. Eliminación del evento de la base de datos
 * 5. Manejo de errores y redirección apropiada
 */

/**
 * Inclusión de dependencias
 * 
 * Se cargan los archivos necesarios para la conexión a la base de datos
 * y el modelo de Evento que contiene la lógica de negocio para gestionar
 * los eventos
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Evento.php';

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario esté autenticado antes de permitir
 * eliminar un evento. Si no hay sesión activa, se redirige
 * a la página de inicio de sesión.
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Obtención y validación del ID del evento
 * 
 * Se extrae el ID del evento a eliminar desde la URL (GET)
 * y se valida que sea un valor numérico válido
 */
if (isset($_GET['id'])) {
    $evento_id = (int)$_GET['id']; // Conversión explícita a entero para seguridad
} else {
    $evento_id = 0; // Valor inválido por defecto
}

/**
 * Validación del ID del evento
 * 
 * Se verifica que el ID sea un número positivo válido
 * Si no es válido, se muestra un mensaje de error y se redirige al perfil
 */
if ($evento_id <= 0) {
    $_SESSION['error'] = "ID de evento no válido.";
    header('Location: index.php?page=perfil');
    exit();
}

/**
 * Procesamiento de la eliminación del evento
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
     * Creación de instancia del modelo Evento
     * 
     * Se inicializa el modelo con la conexión a la base de datos
     * para poder acceder a los métodos de gestión de eventos
     */
    $evento = new \Modelo\Evento($db);
    
    /**
     * Verificación de existencia del evento
     * 
     * Se comprueba que el evento exista en la base de datos
     * antes de intentar eliminarlo
     */
    if (!$evento->obtenerPorId($evento_id)) {
        $_SESSION['error'] = "El evento no existe o ha sido eliminado.";
        header('Location: index.php?page=perfil');
        exit();
    }
    
    /**
     * Verificación de permisos de administrador
     * 
     * Se comprueba que el usuario actual sea administrador del grupo
     * al que pertenece el evento, ya que solo los administradores
     * pueden eliminar eventos
     */
    $usuario_id = $_SESSION['usuario']['id']; // ID del usuario actual
    $grupo_id = $evento->grupo_id; // ID del grupo al que pertenece el evento
    
    /**
     * Consulta a la base de datos para verificar rol de administrador
     * 
     * Se consulta directamente la tabla usuario_grupo para comprobar
     * si el usuario actual tiene el rol de administrador en el grupo
     * 
     * Nota: La tabla usuario_grupo contiene la relación entre usuarios y grupos,
     * incluyendo el campo es_administrador que indica si el usuario es admin
     */
    $query = "SELECT es_administrador FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuario_id);
    $stmt->bindParam(':grupo_id', $grupo_id);
    $stmt->execute();
    
    /**
     * Evaluación del resultado de la consulta
     * 
     * Se determina si el usuario es administrador basado en el
     * valor del campo es_administrador en la tabla usuario_grupo
     */
    $es_admin = false;
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $es_admin = (bool)$row['es_administrador']; // Conversión explícita a booleano
    }
    
    /**
     * Verificación final de permisos
     * 
     * Si el usuario no es administrador, se muestra un mensaje de error
     * y se redirige a la página de detalles del evento
     */
    if (!$es_admin) {
        $_SESSION['error'] = "No tienes permiso para eliminar este evento. Solo los administradores del grupo pueden eliminarlo.";
        header('Location: index.php?page=evento&id=' . $evento_id);
        exit();
    }
    
    /**
     * Eliminación del evento
     * 
     * Se llama al método eliminar() del modelo Evento para borrar
     * el evento de la base de datos
     */
    if ($evento->eliminar()) {
        // Eliminación exitosa
        $_SESSION['exito'] = "El evento ha sido eliminado correctamente.";
        header('Location: index.php?page=perfil'); // Redirigir al perfil del usuario
        exit();
    } else {
        // Error en la eliminación
        $_SESSION['error'] = "Ha ocurrido un error al eliminar el evento. Por favor, inténtalo de nuevo.";
        header('Location: index.php?page=evento&id=' . $evento_id); // Redirigir a la página del evento
        exit();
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
     * Se almacena el mensaje de error en la sesión para mostrarlo al usuario
     * Nota: En un entorno de producción, sería recomendable no mostrar el mensaje
     * de error exacto de la base de datos al usuario por razones de seguridad
     */
    $_SESSION['error'] = "Error en la base de datos: " . $e->getMessage();
    
    /**
     * Redirección en caso de error
     * 
     * Se redirige al usuario a la página del evento para que pueda
     * ver el mensaje de error y decidir qué hacer a continuación
     */
    header('Location: index.php?page=evento&id=' . $evento_id);
    exit();
}
?>
