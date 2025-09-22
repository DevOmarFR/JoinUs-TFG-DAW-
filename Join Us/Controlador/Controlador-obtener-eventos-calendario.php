<?php
/**
 * Controlador para obtener eventos del calendario - Join Us
 * 
 * Este controlador se encarga de recuperar todos los eventos asociados a los grupos
 * a los que pertenece el usuario actual y formatearlos para su visualización en
 * un calendario utilizando la biblioteca FullCalendar.
 */

/**
 * Gestión de la sesión de usuario
 * 
 * Se inicia la sesión si no está activa para poder acceder a los datos del usuario
 * autenticado y verificar sus permisos de acceso a los eventos
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que exista una sesión de usuario activa.
 * Si el usuario no está autenticado, se devuelve un array JSON vacío
 * y se finaliza la ejecución del script.
 */
if (!isset($_SESSION['usuario'])) {
    // Si no está autenticado, devolver un array vacío como respuesta
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y los modelos que gestionan los eventos y grupos
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Evento.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

try {
    /**
     * Inicialización de la conexión a la base de datos
     * 
     * Se crea una instancia de la clase Database y se establece
     * la conexión con la base de datos MySQL
     */
    $database = new Database();
    $db = $database->connect();
    
    /**
     * Creación de instancia del modelo de eventos
     * 
     * Se inicializa el modelo que contiene la lógica de negocio
     * para recuperar los eventos de la base de datos
     */
    $evento = new \Modelo\Evento($db);
    
    /**
     * Registro de actividad para depuración
     * 
     * Se guarda en el log del sistema información sobre la solicitud
     * de eventos para facilitar la depuración
     */
    error_log("Obteniendo eventos para el calendario del usuario {$_SESSION['usuario']['id']}");
    
    /**
     * Obtención de eventos del calendario
     * 
     * Se recuperan todos los eventos asociados a los grupos a los que
     * pertenece el usuario actual utilizando su ID de usuario
     */
    $eventos = $evento->obtenerEventosCalendario($_SESSION['usuario']['id']);
    
    /**
     * Verificación de resultados
     * 
     * Si no se encontraron eventos, se devuelve un array JSON vacío
     * y se registra esta información en el log del sistema
     */
    if (empty($eventos)) {
        error_log("No se encontraron eventos para el usuario {$_SESSION['usuario']['id']}");
        header('Content-Type: application/json');
        echo json_encode([]);
        exit;
    }
    
    // Registro del número de eventos encontrados
    error_log("Se encontraron " . count($eventos) . " eventos para el usuario {$_SESSION['usuario']['id']}");
    
    /**
     * Formateo de eventos para FullCalendar
     * 
     * Se transforman los datos de los eventos recuperados de la base de datos
     * al formato esperado por la biblioteca FullCalendar en el frontend
     */
    $eventosFormateados = [];
    foreach ($eventos as $evento) {
        /**
         * Validación de campos obligatorios
         * 
         * Se verifica que cada evento tenga al menos los campos requeridos:
         * id, title y start (fecha de inicio)
         */
        if (isset($evento['id']) && isset($evento['title']) && isset($evento['start'])) {
            /**
             * Asignación de colores según visibilidad del grupo
             * 
             * Se establece un color diferente para los eventos según
             * si pertenecen a un grupo público o privado
             */
            $color = null;
            if (isset($evento['isPublic'])) {
                /**
                 * Asignación de colores por tipo de grupo
                 * 
                 * Se utiliza un esquema de colores para diferenciar visualmente
                 * los eventos según la visibilidad del grupo al que pertenecen:
                 * - Verde (#28a745): Grupos públicos
                 * - Gris (#6c757d): Grupos privados
                 */
                if ($evento['isPublic'] == 1) {
                    $color = '#28a745'; // Verde para grupos públicos
                } else {
                    $color = '#6c757d'; // Gris para grupos privados
                }
            }
            
            /**
             * Registro detallado para depuración
             * 
             * Se guarda información específica de cada evento en el log
             * para facilitar el seguimiento y depuración
             */
            error_log("Formateando evento: ID={$evento['id']}, Título={$evento['title']}, Grupo={$evento['groupName']}, Es público=" . ($evento['isPublic'] ? 'Sí' : 'No'));
            
            /**
             * Construcción del objeto de evento formateado
             * 
             * Se crea un array asociativo con la estructura esperada por FullCalendar,
             * incluyendo propiedades básicas y extendidas para cada evento
             */
            $eventosFormateados[] = [
                // Propiedades básicas requeridas por FullCalendar
                'id' => $evento['id'],
                'title' => $evento['title'],
                'start' => $evento['start'],
                
                /**
                 * Fecha de finalización (opcional)
                 * 
                 * Se utiliza una función anónima para manejar el caso en que
                 * el evento no tenga fecha de finalización definida
                 */
                'end' => (function() use ($evento) {
                    if (isset($evento['end'])) {
                        return $evento['end'];
                    } else {
                        return null;
                    }
                })(),
                
                // Color del evento basado en la visibilidad del grupo
                'color' => $color,
                
                /**
                 * Propiedades extendidas para información adicional
                 * 
                 * Estas propiedades personalizadas permiten almacenar datos
                 * adicionales que pueden ser utilizados en el frontend para
                 * mostrar más detalles sobre el evento
                 */
                'extendedProps' => [
                    // Descripción detallada del evento
                    'description' => (function() use ($evento) {
                        if (isset($evento['description'])) {
                            return $evento['description'];
                        } else {
                            return '';
                        }
                    })(),
                    
                    // Ubicación donde se realizará el evento
                    'location' => (function() use ($evento) {
                        if (isset($evento['location'])) {
                            return $evento['location'];
                        } else {
                            return '';
                        }
                    })(),
                    
                    // Nombre del grupo al que pertenece el evento
                    'groupName' => (function() use ($evento) {
                        if (isset($evento['groupName'])) {
                            return $evento['groupName'];
                        } else {
                            return '';
                        }
                    })(),
                    
                    // Indicador de si el grupo es público o privado
                    'isPublic' => (function() use ($evento) {
                        if (isset($evento['isPublic'])) {
                            return (bool)$evento['isPublic']; // Conversión explícita a booleano
                        } else {
                            return false;
                        }
                    })(),
                    
                    // Rol del usuario actual en el grupo del evento
                    'role' => (function() use ($evento) {
                        if (isset($evento['role'])) {
                            return $evento['role'];
                        } else {
                            return '';
                        }
                    })()
                ]
            ];
        }
    }
    
    /**
     * Envío de respuesta JSON
     * 
     * Se establece la cabecera de tipo de contenido como application/json
     * y se codifica el array de eventos formateados como una cadena JSON
     */
    header('Content-Type: application/json');
    echo json_encode($eventosFormateados);
    
} catch (Exception $e) {
    /**
     * Manejo de excepciones
     * 
     * Se capturan todas las posibles excepciones que puedan ocurrir durante
     * la ejecución del controlador para evitar que la aplicación falle
     */
    
    /**
     * Registro del error
     * 
     * Se guarda información detallada sobre la excepción en el log del sistema
     * para facilitar la identificación y solución de problemas
     */
    error_log("Error al obtener eventos para calendario: " . $e->getMessage());
    
    /**
     * Respuesta en caso de error
     * 
     * Se devuelve un array JSON vacío para que el cliente pueda seguir
     * funcionando sin mostrar mensajes de error técnicos al usuario final
     */
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>
