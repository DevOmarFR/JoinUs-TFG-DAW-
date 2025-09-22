<?php
/**
 * Controlador de Edición de Eventos - Join Us
 *
 * Este controlador maneja el proceso de edición de eventos existentes.
 * Permite a los administradores de grupos modificar los detalles de eventos
 * que pertenecen a sus grupos. Realiza las siguientes operaciones:
 * 1. Validación de los datos del formulario de edición
 * 2. Verificación de permisos (solo administradores pueden editar eventos)
 * 3. Actualización de la información del evento en la base de datos
 * 4. Manejo de errores y redirección apropiada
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
 * Verificación del método de solicitud
 * 
 * Se asegura que la solicitud sea de tipo POST, lo que indica
 * que se ha enviado el formulario de edición de evento
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /**
     * Obtención y sanitización de datos del formulario
     * 
     * Se extraen los datos enviados por el usuario y se aplican
     * operaciones de sanitización básicas para prevenir inyección SQL
     */
    
    /**
     * Obtención del ID del evento
     * 
     * Se extrae el ID del evento a editar y se convierte a entero
     * para prevenir inyección SQL
     */
    if (isset($_POST['evento_id'])) {
        $evento_id = (int)$_POST['evento_id']; // Conversión explícita a entero
    } else {
        $evento_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Obtención del título del evento
     * 
     * Se extrae el título y se eliminan espacios en blanco al inicio y final
     */
    if (isset($_POST['titulo'])) {
        $titulo = trim($_POST['titulo']); // Eliminar espacios en blanco
    } else {
        $titulo = ''; // Valor vacío por defecto
    }
    
    /**
     * Obtención de la descripción del evento
     * 
     * Se extrae la descripción y se eliminan espacios en blanco al inicio y final
     */
    if (isset($_POST['descripcion'])) {
        $descripcion = trim($_POST['descripcion']); // Eliminar espacios en blanco
    } else {
        $descripcion = ''; // Valor vacío por defecto
    }
    
    /**
     * Obtención del ID del grupo
     * 
     * Se extrae el ID del grupo al que pertenece el evento
     * y se convierte a entero para prevenir inyección SQL
     */
    if (isset($_POST['grupo_id'])) {
        $grupo_id = (int)$_POST['grupo_id']; // Conversión explícita a entero
    } else {
        $grupo_id = 0; // Valor inválido por defecto
    }
    
    /**
     * Obtención de la fecha y hora de inicio
     * 
     * Se extrae la fecha y hora de inicio del evento
     */
    if (isset($_POST['fecha_hora'])) {
        $fecha_hora = $_POST['fecha_hora'];
    } else {
        $fecha_hora = ''; // Valor vacío por defecto
    }
    
    /**
     * Obtención de la fecha y hora de finalización (opcional)
     * 
     * Se extrae la fecha y hora de finalización si existe
     */
    if (isset($_POST['fecha_fin']) && !empty($_POST['fecha_fin'])) {
        $fecha_fin = $_POST['fecha_fin'];
    } else {
        $fecha_fin = null; // Valor nulo por defecto
    }
    
    /**
     * Obtención de la ubicación del evento
     * 
     * Se extrae la ubicación y se eliminan espacios en blanco al inicio y final
     */
    if (isset($_POST['ubicacion'])) {
        $ubicacion = trim($_POST['ubicacion']); // Eliminar espacios en blanco
    } else {
        $ubicacion = ''; // Valor vacío por defecto
    }
    
    /**
     * Validación de los datos del formulario
     * 
     * Se realizan comprobaciones para asegurar que los datos enviados
     * cumplen con los requisitos mínimos y restricciones de formato
     */
    $errores = []; // Array para almacenar los mensajes de error
    
    /**
     * Validación del ID del evento
     * 
     * Se verifica que el ID del evento sea un valor válido (mayor que cero)
     * para asegurar que estamos editando un evento existente
     */
    if (empty($evento_id)) {
        $errores[] = "ID de evento no válido.";
    }
    
    /**
     * Validación del título del evento
     * 
     * Se comprueba que el título no esté vacío y que no exceda
     * la longitud máxima permitida en la base de datos
     */
    if (empty($titulo)) {
        $errores[] = "El título del evento es obligatorio.";
    } elseif (strlen($titulo) > 100) {
        $errores[] = "El título del evento no puede tener más de 100 caracteres.";
    }
    
    /**
     * Validación de la descripción del evento
     * 
     * Se verifica que la descripción no exceda la longitud máxima
     * permitida en la base de datos. La descripción puede estar vacía.
     */
    if (strlen($descripcion) > 1000) {
        $errores[] = "La descripción no puede tener más de 1000 caracteres.";
    }
    
    /**
     * Validación del ID del grupo
     * 
     * Se comprueba que se haya seleccionado un grupo válido para el evento
     */
    if (empty($grupo_id)) {
        $errores[] = "Debes seleccionar un grupo para el evento.";
    }
    
    /**
     * Validación de la fecha y hora de inicio
     * 
     * Se verifica que se haya proporcionado una fecha y hora de inicio válidas
     */
    if (empty($fecha_hora)) {
        $errores[] = "La fecha y hora de inicio son obligatorias.";
    }
    
    /**
     * Manejo de errores de validación
     * 
     * Si se encontraron errores durante la validación, se almacenan en la sesión
     * junto con los datos del formulario para mostrarlos al usuario y se redirige
     * de vuelta al formulario de edición
     */
    if (!empty($errores)) {
        $_SESSION['errores'] = $errores; // Almacenar mensajes de error
        $_SESSION['form_data'] = $_POST; // Almacenar datos del formulario para repoblar
        header("Location: index.php?page=editar-evento&id={$evento_id}");
        exit();
    }
    
    /**
     * Procesamiento de la actualización del evento
     * 
     * Una vez validados los datos, se procede a actualizar el evento
     * en la base de datos, verificando primero que el usuario tenga permisos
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
         * antes de intentar actualizarlo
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
         * pueden editar eventos
         */
        $usuario_id = $_SESSION['usuario']['id']; // ID del usuario actual
        $grupo_id = $evento->grupo_id; // ID del grupo al que pertenece el evento
        
        /**
         * Consulta a la base de datos para verificar rol de administrador
         * 
         * Se consulta directamente la tabla usuario_grupo para comprobar
         * si el usuario actual tiene el rol de administrador en el grupo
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
            $_SESSION['error'] = "No tienes permiso para editar este evento. Solo los administradores del grupo pueden editarlo.";
            header('Location: index.php?page=evento&id=' . $evento_id);
            exit();
        }
        
        /**
         * Preparación de datos para la actualización
         * 
         * Se asignan los valores validados a las propiedades del objeto evento
         * para su posterior actualización en la base de datos
         */
        $evento->id = $evento_id;
        $evento->titulo = $titulo;
        $evento->descripcion = $descripcion;
        $evento->grupo_id = $grupo_id;
        
        /**
         * Formateo de la fecha y hora de inicio
         * 
         * Se convierte la fecha y hora de inicio al formato esperado por la base de datos
         */
        $evento->fecha_inicio = date('Y-m-d H:i:s', strtotime($fecha_hora));
        
        /**
         * Formateo de la fecha y hora de finalización (si existe)
         * 
         * Si se proporcionó una fecha de finalización, se convierte al formato
         * esperado por la base de datos; de lo contrario, se establece como null
         */
        if ($fecha_fin) {
            $evento->fecha_fin = date('Y-m-d H:i:s', strtotime($fecha_fin));
        } else {
            $evento->fecha_fin = null; // Sin fecha de finalización
        }
        
        $evento->ubicacion = $ubicacion;
        
        /**
         * Actualización del evento en la base de datos
         * 
         * Se llama al método actualizar() del modelo Evento para guardar
         * los cambios en la base de datos
         */
        if ($evento->actualizar()) {
            // Actualización exitosa
            $_SESSION['exito'] = "El evento ha sido actualizado correctamente.";
            header('Location: index.php?page=evento&id=' . $evento_id); // Redirigir a la página de detalles
            exit();
        } else {
            // Error en la actualización
            $_SESSION['error'] = "Ha ocurrido un error al actualizar el evento. Por favor, inténtalo de nuevo.";
            header('Location: index.php?page=editar-evento&id=' . $evento_id); // Redirigir al formulario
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
         * Se redirige al usuario de vuelta al formulario de edición
         * para que pueda corregir los datos o intentarlo nuevamente
         */
        header('Location: index.php?page=editar-evento&id=' . $evento_id);
        exit();
    }
} else {
    /**
     * Manejo de acceso directo al controlador
     * 
     * Si se intenta acceder directamente al controlador sin enviar el formulario
     * (método distinto a POST), se redirige al usuario a su perfil
     * 
     * Esto previene el acceso no autorizado y asegura que solo se procesen
     * solicitudes válidas enviadas desde el formulario de edición
     */
    header('Location: index.php?page=perfil');
    exit();
}
?>
