<?php
/**
 * Modelo Notificacion - Join Us
 *
 * Este archivo implementa la clase Notificacion, encargada de gestionar las operaciones
 * relacionadas con las notificaciones del sistema. Las notificaciones permiten informar a los
 * usuarios sobre acciones importantes como invitaciones, solicitudes y otras interacciones.
 *
 * La clase proporciona métodos para crear, consultar, marcar como leídas y eliminar notificaciones,
 * permitiendo mantener una comunicación eficiente y personalizada con los usuarios.
 *
 * La tabla 'notificaciones' almacena la información relevante de cada mensaje:
 * - id: identificador único de la notificación
 * - usuario_id: ID del usuario destinatario
 * - tipo: tipo de notificación (por ejemplo, invitacion_grupo, solicitud_grupo)
 * - referencia_id: ID del recurso relacionado (grupo, evento, etc.)
 * - mensaje: texto de la notificación que se muestra al usuario
 * - leida: indica si la notificación ha sido leída (1) o no (0)
 * - fecha_creacion: marca temporal en que se creó la notificación
 */
namespace Modelo;

use PDO;
use PDOException;

/**
 * Clase Notificacion
 * 
 * Esta clase gestiona las notificaciones dentro de la aplicación Join Us.
 * Las notificaciones son mensajes informativos que se muestran a los usuarios
 * sobre eventos relevantes como invitaciones a grupos, solicitudes de unión,
 * y otras actividades importantes dentro de la plataforma.
 * 
 * La clase proporciona métodos para crear, recuperar, marcar como leídas y eliminar
 * notificaciones, facilitando la comunicación asíncrona entre usuarios.
 */
class Notificacion {
    /**
     * Propiedades de la base de datos
     */
    private $conn;         // Conexión a la base de datos
    private $table = 'notificaciones';  // Nombre de la tabla en la base de datos
    
    /**
     * Propiedades del objeto que representan los campos de la tabla notificaciones
     */
    public $id;            // Identificador único de la notificación
    public $usuario_id;    // ID del usuario destinatario de la notificación
    public $tipo;          // Tipo de notificación (invitacion_grupo, solicitud_grupo, etc.)
    public $referencia_id; // ID del elemento relacionado (grupo, evento, etc.)
    public $mensaje;       // Texto descriptivo de la notificación
    public $leida;         // Estado de lectura (0=no leída, 1=leída)
    public $fecha_creacion; // Fecha y hora de creación de la notificación
    
    /**
     * Constructor de la clase
     * 
     * @param PDO $db Conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Crea una nueva notificación en la base de datos
     * 
     * Este método inserta un nuevo registro en la tabla de notificaciones con los datos
     * proporcionados en las propiedades del objeto. Los campos obligatorios son:
     * - usuario_id: El destinatario de la notificación
     * - tipo: Categoría de la notificación (ej. invitacion_grupo, solicitud_grupo)
     * - referencia_id: ID del elemento relacionado con la notificación
     * - mensaje: Texto descriptivo que se mostrará al usuario
     * 
     * Los campos 'leida' y 'fecha_creacion' se establecen automáticamente por la base de datos
     * con valores predeterminados (0 y CURRENT_TIMESTAMP respectivamente).
     * 
     * @return boolean True si la notificación se creó correctamente, False en caso contrario
     */
    public function crear() {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara la consulta INSERT para añadir una nueva notificación
             * con los campos básicos necesarios
             */
            $query = "INSERT INTO " . $this->table . " 
                    (usuario_id, tipo, referencia_id, mensaje) 
                    VALUES (:usuario_id, :tipo, :referencia_id, :mensaje)";
            
            /**
             * Preparación de la sentencia SQL
             */
            $stmt = $this->conn->prepare($query);
            
            /**
             * Sanitización de datos de entrada
             * 
             * Se limpian todos los datos para prevenir ataques XSS
             * eliminando etiquetas HTML y convirtiendo caracteres especiales
             */
            $this->usuario_id = htmlspecialchars(strip_tags($this->usuario_id));
            $this->tipo = htmlspecialchars(strip_tags($this->tipo));
            $this->referencia_id = htmlspecialchars(strip_tags($this->referencia_id));
            $this->mensaje = htmlspecialchars(strip_tags($this->mensaje));
            
            /**
             * Vinculación de parámetros
             * 
             * Se vinculan los valores sanitizados a los parámetros de la consulta
             * para prevenir inyección SQL
             */
            $stmt->bindParam(':usuario_id', $this->usuario_id);
            $stmt->bindParam(':tipo', $this->tipo);
            $stmt->bindParam(':referencia_id', $this->referencia_id);
            $stmt->bindParam(':mensaje', $this->mensaje);
            
            /**
             * Ejecución de la consulta y manejo del resultado
             * 
             * Si la inserción es exitosa, se obtiene el ID generado y se devuelve true
             */
            if($stmt->execute()) {
                $this->id = $this->conn->lastInsertId();
                return true;
            }
            
            /**
             * Si la ejecución falla, se devuelve false
             */
            return false;
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             */
            error_log("Error al crear notificación: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene las notificaciones de un usuario específico
     * 
     * Este método recupera las notificaciones asociadas a un usuario determinado,
     * ordenadas por fecha de creación (las más recientes primero). Se puede limitar
     * la cantidad de notificaciones devueltas mediante el parámetro $limit.
     * 
     * Las notificaciones se muestran independientemente de si han sido leídas o no,
     * lo que permite implementar un historial completo de notificaciones para el usuario.
     * 
     * @param int $usuario_id ID del usuario cuyas notificaciones se quieren obtener
     * @param int $limit Número máximo de notificaciones a devolver (valor predeterminado: 10)
     * @return array Array asociativo con los datos de las notificaciones o array vacío si no hay resultados
     */
    public function obtenerPorUsuario($usuario_id, $limit = 10) {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta para obtener todas las notificaciones del usuario
             * especificado, ordenadas por fecha de creación descendente (más recientes primero)
             * y limitadas a un número máximo definido por el parámetro $limit
             */
            $query = "SELECT * FROM " . $this->table . " 
                    WHERE usuario_id = :usuario_id 
                    ORDER BY fecha_creacion DESC 
                    LIMIT :limit";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con los parámetros adecuados y se ejecuta
             * para obtener las notificaciones del usuario
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            /**
             * Devolución de resultados
             * 
             * Se retorna un array con todas las notificaciones encontradas
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve un array vacío
             * para evitar que el error afecte al resto de la aplicación
             */
            error_log("Error al obtener notificaciones: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Cuenta el número de notificaciones no leídas de un usuario
     * 
     * Este método calcula cuántas notificaciones pendientes de leer tiene un usuario.
     * Esta información es útil para mostrar contadores en la interfaz de usuario,
     * como un indicador numérico junto al icono de notificaciones.
     * 
     * @param int $usuario_id ID del usuario cuyas notificaciones no leídas se quieren contar
     * @return int Número de notificaciones no leídas del usuario
     */
    public function contarNoLeidas($usuario_id) {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta que cuenta el número total de notificaciones
             * no leídas (leida = 0) para el usuario especificado
             */
            $query = "SELECT COUNT(*) as total FROM " . $this->table . " 
                    WHERE usuario_id = :usuario_id AND leida = 0";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID de usuario y se ejecuta
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            /**
             * Obtención y devolución del resultado
             * 
             * Se extrae el valor del campo 'total' del resultado y se devuelve
             */
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['total'];
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve 0
             * para evitar errores en la interfaz de usuario
             */
            error_log("Error al contar notificaciones: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Marca una notificación específica como leída
     * 
     * Este método actualiza el estado de una notificación individual a 'leída' (leida = 1).
     * Se utiliza cuando el usuario visualiza o interactúa con una notificación específica.
     * 
     * La notificación a marcar debe estar previamente cargada en el objeto actual,
     * es decir, la propiedad $id debe contener el identificador de la notificación.
     * 
     * @return boolean True si la operación fue exitosa, False en caso contrario
     */
    public function marcarComoLeida() {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta UPDATE para cambiar el estado de la notificación
             * actual a 'leída' (leida = 1)
             */
            $query = "UPDATE " . $this->table . " 
                    SET leida = 1 
                    WHERE id = :id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID de la notificación actual y se ejecuta
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Devolución del resultado de la operación
             */
            return $stmt->execute();
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             */
            error_log("Error al marcar notificación como leída: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Marca todas las notificaciones de un usuario como leídas
     * 
     * Este método actualiza el estado de todas las notificaciones de un usuario
     * a 'leídas' (leida = 1). Es útil para implementar funcionalidades como
     * "Marcar todas como leídas" en la interfaz de usuario.
     * 
     * @param int $usuario_id ID del usuario cuyas notificaciones se marcarán como leídas
     * @return boolean True si la operación fue exitosa, False en caso contrario
     */
    public function marcarTodasComoLeidas($usuario_id) {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta UPDATE para cambiar el estado de todas las
             * notificaciones del usuario especificado a 'leídas' (leida = 1)
             */
            $query = "UPDATE " . $this->table . " 
                    SET leida = 1 
                    WHERE usuario_id = :usuario_id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID del usuario y se ejecuta
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            
            /**
             * Devolución del resultado de la operación
             */
            return $stmt->execute();
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             */
            error_log("Error al marcar notificaciones como leídas: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Elimina una notificación específica de la base de datos
     * 
     * Este método realiza una eliminación física de una notificación individual
     * de la base de datos. Se utiliza cuando el usuario decide eliminar una
     * notificación específica de su historial.
     * 
     * La notificación a eliminar debe estar previamente cargada en el objeto actual,
     * es decir, la propiedad $id debe contener el identificador de la notificación.
     * 
     * @return boolean True si la eliminación fue exitosa, False en caso contrario
     */
    public function eliminar() {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta DELETE para eliminar la notificación
             * actual de la base de datos
             */
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID de la notificación actual y se ejecuta
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Devolución del resultado de la operación
             */
            return $stmt->execute();
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             */
            error_log("Error al eliminar notificación: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Elimina todas las notificaciones leídas de un usuario
     * 
     * Este método realiza una eliminación física de todas las notificaciones
     * que ya han sido leídas por un usuario específico. Es útil para mantener
     * limpia la bandeja de notificaciones del usuario, conservando solo las
     * no leídas que requieren atención.
     * 
     * @param int $usuario_id ID del usuario cuyas notificaciones leídas se eliminarán
     * @return boolean True si la operación fue exitosa, False en caso contrario
     */
    public function eliminarTodasLeidas($usuario_id) {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta DELETE para eliminar todas las notificaciones
             * leídas (leida = 1) del usuario especificado
             */
            $query = "DELETE FROM " . $this->table . " 
                    WHERE usuario_id = :usuario_id AND leida = 1";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID del usuario y se ejecuta
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            
            /**
             * Ejecución de la consulta y obtención del número de filas afectadas
             * 
             * Se ejecuta la consulta y se guarda el número de notificaciones eliminadas
             * para registrarlo en el log del sistema
             */
            $result = $stmt->execute();
            $count = $stmt->rowCount();
            
            /**
             * Registro del resultado en el log del sistema
             * 
             * Se documenta la cantidad de notificaciones eliminadas para auditoría
             */
            error_log("Notificaciones leídas eliminadas: {$count}");
            
            /**
             * Devolución del resultado de la operación
             */
            return $result;
        } catch(PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             */
            error_log("Error al eliminar notificaciones leídas: " . $e->getMessage());
            return false;
        }
    }
}
?>
