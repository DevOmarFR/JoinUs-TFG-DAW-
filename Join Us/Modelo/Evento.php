<?php
/**
 * Modelo Evento - Join Us
 *
 * Este archivo implementa la clase Evento que gestiona todas las operaciones
 * relacionadas con los eventos en la aplicación. Permite crear, modificar,
 * eliminar y consultar eventos asociados a grupos.
 *
 * La tabla 'eventos' almacena la información de cada evento:
 * - id: identificador único del evento
 * - titulo: título descriptivo del evento
 * - descripcion: descripción detallada del evento
 * - grupo_id: ID del grupo al que pertenece el evento
 * - creador_id: ID del usuario que creó el evento
 * - fecha_inicio: fecha y hora de inicio del evento
 * - fecha_fin: fecha y hora de finalización del evento (opcional)
 * - ubicacion: lugar donde se realizará el evento
 * - activo: indica si el evento está activo (1) o ha sido eliminado (0)
 * - fecha_creacion: momento en que se creó el registro del evento
 */
namespace Modelo;

// Importar clases del namespace global
use PDO;
use PDOException;

/**
 * Clase Evento
 * 
 * Implementa todas las operaciones CRUD y lógica de negocio relacionada
 * con los eventos de la aplicación. Gestiona la creación, modificación,
 * eliminación y consulta de eventos asociados a grupos.
 */
class Evento {
    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conn;
    
    /**
     * Nombre de la tabla en la base de datos
     * @var string
     */
    private $table = 'eventos';
    
    /**
     * Propiedades que mapean a las columnas de la tabla 'eventos'
     */
    public $id;              // Identificador único del evento
    public $titulo;          // Título descriptivo del evento
    public $descripcion;     // Descripción detallada del evento
    public $grupo_id;        // ID del grupo al que pertenece el evento
    public $creador_id;      // ID del usuario que creó el evento
    public $fecha_inicio;    // Fecha y hora de inicio del evento
    public $fecha_fin;       // Fecha y hora de finalización (opcional)
    public $ubicacion;       // Lugar donde se realizará el evento
    public $activo;          // Estado del evento (1=activo, 0=eliminado)
    public $fecha_creacion;  // Fecha de creación del registro
    
    /**
     * Constructor de la clase
     * 
     * @param PDO $db Conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Crea un nuevo evento en la base de datos
     * 
     * Este método inserta un nuevo evento en la tabla 'eventos', asociado a un grupo
     * específico. Maneja de forma dinámica la presencia o ausencia de una fecha de
     * finalización, adaptando la consulta SQL según sea necesario. Además, realiza
     * sanitización de datos para prevenir ataques XSS.
     * 
     * @return boolean True si la creación fue exitosa, False en caso contrario
     */
    public function crear() {
        try {
            /**
             * Verificación de fecha de finalización
             * 
             * Se determina si el evento tiene una fecha de finalización definida,
             * lo que afectará la estructura de la consulta SQL a utilizar
             */
            $tieneFechaFin = isset($this->fecha_fin) && !empty($this->fecha_fin);
            
            /**
             * Construcción dinámica de la consulta SQL
             * 
             * Se preparan dos versiones diferentes de la consulta SQL:
             * - Una versión que incluye el campo fecha_fin para eventos con duración definida
             * - Una versión sin el campo fecha_fin para eventos sin duración definida
             */
            if ($tieneFechaFin) {
                $query = "INSERT INTO eventos (titulo, descripcion, grupo_id, creador_id, fecha_hora, fecha_fin, ubicacion, activo) 
                        VALUES (:titulo, :descripcion, :grupo_id, :creador_id, :fecha_hora, :fecha_fin, :ubicacion, :activo)";
            } else {
                $query = "INSERT INTO eventos (titulo, descripcion, grupo_id, creador_id, fecha_hora, ubicacion, activo) 
                        VALUES (:titulo, :descripcion, :grupo_id, :creador_id, :fecha_hora, :ubicacion, :activo)";
            }
            
            /**
             * Preparación de la sentencia SQL
             * 
             * Se prepara la consulta para su ejecución, lo que permite
             * el uso de parámetros vinculados para mayor seguridad
             */
            $stmt = $this->conn->prepare($query);
            
            /**
             * Sanitización de datos de entrada
             * 
             * Se limpian todos los datos de entrada para prevenir ataques XSS
             * eliminando etiquetas HTML y convirtiendo caracteres especiales
             */
            $this->titulo = htmlspecialchars(strip_tags($this->titulo));
            $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
            $this->grupo_id = htmlspecialchars(strip_tags($this->grupo_id));
            $this->creador_id = htmlspecialchars(strip_tags($this->creador_id));
            $this->ubicacion = htmlspecialchars(strip_tags($this->ubicacion));
            
            /**
             * Establecimiento de valores por defecto
             * 
             * Se asigna un valor por defecto al campo 'activo' si no está definido,
             * asegurando que el evento sea visible inmediatamente después de crearse
             */
            if (!isset($this->activo)) {
                $this->activo = 1; // Por defecto, los eventos se crean activos
            }
            
            /**
             * Vinculación de parámetros básicos
             * 
             * Se vinculan los parámetros comunes a ambas versiones de la consulta SQL,
             * utilizando los valores sanitizados para prevenir inyección SQL
             */
            $stmt->bindParam(':titulo', $this->titulo);
            $stmt->bindParam(':descripcion', $this->descripcion);
            $stmt->bindParam(':grupo_id', $this->grupo_id);
            $stmt->bindParam(':creador_id', $this->creador_id);
            $stmt->bindParam(':fecha_hora', $this->fecha_inicio); // Nota: fecha_inicio se mapea a fecha_hora en la BD
            $stmt->bindParam(':ubicacion', $this->ubicacion);
            $stmt->bindParam(':activo', $this->activo);
            
            /**
             * Vinculación condicional de fecha de finalización
             * 
             * Si el evento tiene una fecha de finalización definida, se vincula
             * ese parámetro adicional a la consulta SQL correspondiente
             */
            if ($tieneFechaFin) {
                $stmt->bindParam(':fecha_fin', $this->fecha_fin);
            }
            
            /**
             * Ejecución de la consulta y manejo del resultado
             * 
             * Se ejecuta la consulta preparada y se obtiene el ID del evento creado
             * si la operación fue exitosa
             */
            if($stmt->execute()) {
                $this->id = $this->conn->lastInsertId(); // Obtener el ID del evento recién creado
                return true;
            }
            
            /**
             * Manejo de error en la ejecución
             * 
             * Si la ejecución de la consulta falla, se devuelve false
             * para indicar que la creación del evento no fue exitosa
             */
            return false;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * false para indicar que la creación del evento no fue exitosa
             */
            error_log("Error al crear evento: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Recupera un evento específico por su ID y carga sus datos en el objeto actual
     * 
     * Este método obtiene todos los detalles de un evento a partir de su identificador único,
     * incluyendo información del creador. Se adapta dinámicamente a diferentes estructuras
     * de la base de datos, manejando distintos nombres de columnas para las fechas.
     * 
     * @param int $id ID del evento a recuperar
     * @return boolean True si el evento fue encontrado y cargado, False en caso contrario
     */
    public function obtenerPorId($id) {
        try {
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de la columna para la fecha de inicio
             * 
             * Se identifica qué columna usar para la fecha de inicio del evento,
             * adaptándose a la estructura real de la tabla (fecha_inicio o fecha_hora)
             */
            if (in_array('fecha_inicio', $columnas)) {
                $columna_fecha = 'fecha_inicio';
            } else {
                $columna_fecha = 'fecha_hora';
            }
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se crea una consulta que obtiene todos los datos del evento y el nombre
             * del creador mediante un JOIN con la tabla de usuarios
             */
            $query = "SELECT e.*, u.nombre_completo as creador_nombre 
                    FROM " . $this->table . " e
                    JOIN usuarios u ON e.creador_id = u.id
                    WHERE e.id = :id";
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el ID del evento como parámetro
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            /**
             * Procesamiento del resultado
             * 
             * Se obtiene la fila correspondiente al evento solicitado
             */
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            /**
             * Mapeo de datos a propiedades del objeto
             * 
             * Si se encuentra el evento, se asignan todos sus datos a las
             * propiedades del objeto actual, adaptando los nombres de columnas
             * según la estructura de la base de datos
             */
            if ($row) {
                // Asignar propiedades básicas del evento
                $this->id = $row['id'];
                $this->titulo = $row['titulo'];
                $this->descripcion = $row['descripcion'];
                $this->grupo_id = $row['grupo_id'];
                $this->creador_id = $row['creador_id'];
                $this->creador_nombre = $row['creador_nombre'];
                
                /**
                 * Asignación adaptativa de la fecha de inicio
                 * 
                 * Se asigna la fecha de inicio desde la columna correspondiente
                 * según la estructura de la tabla (fecha_inicio o fecha_hora)
                 */
                if (isset($row['fecha_inicio'])) {
                    $this->fecha_inicio = $row['fecha_inicio'];
                } else {
                    $this->fecha_inicio = $row['fecha_hora'];
                }
                
                /**
                 * Asignación condicional de la fecha de finalización
                 * 
                 * Se asigna la fecha de finalización solo si existe en la base de datos,
                 * ya que es un campo opcional
                 */
                if (isset($row['fecha_fin'])) {
                    $this->fecha_fin = $row['fecha_fin'];
                }
                
                // Asignar propiedades adicionales
                $this->ubicacion = $row['ubicacion'];
                $this->activo = $row['activo'];
                $this->fecha_creacion = $row['fecha_creacion'];
                
                return true; // Evento encontrado y cargado correctamente
            }
            
            /**
             * Manejo de evento no encontrado
             * 
             * Si no se encuentra ningún evento con el ID especificado,
             * se devuelve false para indicar que la operación falló
             */
            return false;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * false para indicar que la operación falló
             */
            error_log("Error al obtener evento por ID: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene todos los eventos activos asociados a un grupo específico
     * 
     * Este método recupera todos los eventos activos que pertenecen a un grupo
     * determinado, incluyendo información del creador del evento. Además, filtra
     * los eventos para mostrar solo aquellos que no han finalizado (eventos futuros
     * o en curso), adaptándose a diferentes estructuras de la base de datos.
     * 
     * @param int $grupo_id ID del grupo del que se quieren obtener los eventos
     * @return array Array asociativo con los datos de los eventos del grupo
     */
    public function obtenerPorGrupo($grupo_id) {
        try {
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de columnas de fechas y condiciones de filtrado
             * 
             * Se identifica qué columnas usar para las fechas de inicio y fin
             * de los eventos, adaptando la consulta a la estructura real de la tabla
             */
            
            // Determinar qué columna usar para la fecha de finalización
            if (in_array('fecha_fin', $columnas)) {
                $columna_fecha_fin = 'fecha_fin';
            } else {
                // Si no existe la columna fecha_fin, se usa fecha_hora como alternativa
                $columna_fecha_fin = 'fecha_hora';
            }
            $condicion_fecha = "";
            
            /**
             * Construcción de la condición de filtrado por fecha
             * 
             * Se crea una condición SQL para mostrar solo eventos actuales o futuros,
             * adaptándose a la estructura de la tabla:
             * - Si existe fecha_fin: muestra eventos que no han terminado
             * - Si no existe fecha_fin: asume una duración estándar de 2 horas
             */
            if ($columna_fecha_fin === 'fecha_fin') {
                // Si existe fecha_fin, filtrar eventos que no han terminado o sin fecha de fin
                $condicion_fecha = "AND (e.fecha_fin IS NULL OR e.fecha_fin >= NOW())";
            } else {
                // Si no existe fecha_fin, usar fecha_hora y añadir 2 horas como duración estándar
                $condicion_fecha = "AND DATE_ADD(e.fecha_hora, INTERVAL 2 HOUR) >= NOW()";
            }
            
            /**
             * Determinación de la columna para ordenamiento
             * 
             * Se identifica qué columna usar para ordenar los eventos cronológicamente,
             * adaptándose a la estructura de la tabla
             */
            if (in_array('fecha_inicio', $columnas)) {
                $columna_fecha = 'fecha_inicio';
            } else {
                $columna_fecha = 'fecha_hora';
            }
            
            /**
             * Construcción de la consulta SQL principal
             * 
             * Se crea una consulta que:
             * 1. Selecciona todos los datos de los eventos y el nombre del creador
             * 2. Filtra por grupo_id y eventos activos
             * 3. Aplica el filtro de fecha para mostrar solo eventos relevantes
             * 4. Ordena los resultados cronológicamente
             */
            $query = "SELECT e.*, u.nombre_completo as creador_nombre 
                    FROM " . $this->table . " e
                    JOIN usuarios u ON e.creador_id = u.id
                    WHERE e.grupo_id = :grupo_id AND e.activo = 1 $condicion_fecha
                    ORDER BY e.$columna_fecha";
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el ID del grupo como parámetro
             * para obtener solo los eventos relevantes para ese grupo
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':grupo_id', $grupo_id);
            $stmt->execute();
            
            /**
             * Devolución de resultados
             * 
             * Se retorna un array con todos los eventos encontrados,
             * o un array vacío si no hay eventos para el grupo
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la consulta, devolviendo un array vacío como
             * valor predeterminado seguro
             */
            error_log("Error al obtener eventos por grupo: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene todos los eventos relacionados con un usuario específico
     * 
     * Este método recupera dos tipos de eventos:
     * 1. Eventos creados por el usuario (donde el usuario es el creador)
     * 2. Eventos de grupos a los que pertenece el usuario (donde participa como miembro)
     * 
     * La consulta se adapta dinámicamente a la estructura de la base de datos y
     * filtra los eventos para mostrar solo aquellos que no han finalizado (eventos
     * futuros o en curso). Además, incluye información adicional como el nombre
     * del grupo y del creador, así como el rol del usuario en cada evento.
     * 
     * @param int $usuario_id ID del usuario del que se quieren obtener los eventos
     * @return array Array asociativo con los datos de los eventos relacionados con el usuario
     */
    public function obtenerPorUsuario($usuario_id) {
        try {
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de columnas de fechas y condiciones de filtrado
             * 
             * Se identifica qué columnas usar para las fechas de inicio y fin
             * de los eventos, adaptando la consulta a la estructura real de la tabla
             */
            if (in_array('fecha_fin', $columnas)) {
                $columna_fecha_fin = 'fecha_fin';
            } else {
                $columna_fecha_fin = 'fecha_hora';
            }
            $condicion_fecha = "";
            
            /**
             * Construcción de la condición de filtrado por fecha
             * 
             * Se crea una condición SQL para mostrar solo eventos actuales o futuros,
             * adaptándose a la estructura de la tabla:
             * - Si existe fecha_fin: muestra eventos que no han terminado
             * - Si no existe fecha_fin: asume una duración estándar de 2 horas
             */
            if ($columna_fecha_fin === 'fecha_fin') {
                // Si existe fecha_fin, filtrar eventos que no han terminado
                $condicion_fecha = "AND (e.fecha_fin IS NULL OR e.fecha_fin >= NOW())";
            } else {
                // Si no existe fecha_fin, usar fecha_hora y añadir 2 horas como duración estándar
                $condicion_fecha = "AND DATE_ADD(e.fecha_hora, INTERVAL 2 HOUR) >= NOW()";
            }
            
            /**
             * Determinación de la columna para ordenamiento
             * 
             * Se identifica qué columna usar para ordenar los eventos cronológicamente,
             * adaptándose a la estructura de la tabla
             */
            if (in_array('fecha_inicio', $columnas)) {
                $columna_fecha = 'fecha_inicio';
            } else {
                $columna_fecha = 'fecha_hora';
            }
            
            /**
             * Construcción de la consulta SQL principal con UNION
             * 
             * Se crea una consulta compuesta que combina dos subconsultas:
             * 1. Primera subconsulta: obtiene eventos donde el usuario es el creador
             * 2. Segunda subconsulta: obtiene eventos de grupos donde el usuario es miembro
             *    pero no es el creador del evento
             * 
             * La consulta incluye JOIN con las tablas grupos y usuarios para obtener
             * información adicional como nombres de grupos y creadores
             */
            $query = "SELECT e.*, 'creador' as rol, g.nombre as grupo_nombre, u.nombre_completo as creador_nombre
                    FROM " . $this->table . " e
                    JOIN grupos g ON e.grupo_id = g.id
                    JOIN usuarios u ON e.creador_id = u.id
                    WHERE e.creador_id = :usuario_id AND e.activo = 1 $condicion_fecha
                    
                    UNION
                    
                    SELECT e.*, 'participante' as rol, g.nombre as grupo_nombre, u.nombre_completo as creador_nombre
                    FROM " . $this->table . " e
                    JOIN grupos g ON e.grupo_id = g.id
                    JOIN usuarios u ON e.creador_id = u.id
                    JOIN usuario_grupo ug ON e.grupo_id = ug.grupo_id
                    WHERE ug.usuario_id = :usuario_id 
                    AND e.creador_id != :usuario_id 
                    AND e.activo = 1 $condicion_fecha
                    
                    ORDER BY $columna_fecha";
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el ID del usuario como parámetro
             * para obtener solo los eventos relevantes para ese usuario
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            /**
             * Devolución de resultados
             * 
             * Se retorna un array con todos los eventos encontrados,
             * o un array vacío si no hay eventos para el usuario
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la consulta, devolviendo un array vacío como
             * valor predeterminado seguro
             */
            error_log("Error al obtener eventos por usuario: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene los próximos eventos de todos los grupos
     * 
     * Este método recupera los próximos eventos programados en orden cronológico,
     * independientemente del grupo al que pertenezcan. Solo incluye eventos activos
     * y futuros (cuya fecha de inicio sea posterior a la fecha actual). La cantidad
     * de eventos retornados puede limitarse mediante el parámetro $limit.
     * 
     * Los datos devueltos incluyen información adicional como el nombre del grupo
     * al que pertenece cada evento y el nombre del creador, facilitando su
     * presentación en la interfaz de usuario sin necesidad de consultas adicionales.
     * 
     * @param int $limit Número máximo de eventos a retornar (valor predeterminado: 5)
     * @return array Array asociativo con los datos de los próximos eventos
     */
    public function obtenerProximos($limit = 5) {
        try {
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de la columna para ordenamiento
             * 
             * Se identifica qué columna usar para ordenar los eventos cronológicamente,
             * adaptándose a la estructura de la tabla (fecha_inicio o fecha_hora)
             */
            if (in_array('fecha_inicio', $columnas)) {
                $columna_fecha = 'fecha_inicio';
            } else {
                $columna_fecha = 'fecha_hora';
            }
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se crea una consulta que:
             * 1. Selecciona todos los datos de los eventos junto con nombres de grupos y creadores
             * 2. Filtra solo eventos activos y futuros (fecha >= ahora)
             * 3. Ordena los resultados cronológicamente (los más próximos primero)
             * 4. Limita la cantidad de resultados según el parámetro $limit
             */
            $query = "SELECT e.*, g.nombre as grupo_nombre, u.nombre_completo as creador_nombre
                    FROM " . $this->table . " e
                    JOIN grupos g ON e.grupo_id = g.id
                    JOIN usuarios u ON e.creador_id = u.id
                    WHERE e.activo = 1 AND e.$columna_fecha >= NOW()
                    ORDER BY e.$columna_fecha
                    LIMIT :limit";
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el límite como parámetro,
             * asegurándose de que se interprete como un entero para evitar
             * problemas de tipo de datos o inyecciones SQL
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            /**
             * Devolución de resultados
             * 
             * Se retorna un array con todos los eventos encontrados,
             * o un array vacío si no hay eventos futuros
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la consulta, devolviendo un array vacío como
             * valor predeterminado seguro
             */
            error_log("Error al obtener próximos eventos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualiza la información de un evento existente en la base de datos
     * 
     * Este método modifica los datos de un evento existente, adaptándose dinámicamente
     * a diferentes estructuras de la base de datos. Detecta automáticamente los nombres
     * de las columnas para las fechas (fecha_inicio/fecha_hora y fecha_fin) y construye
     * la consulta SQL apropiada según la estructura real de la tabla.
     * 
     * El método también sanitiza todos los datos de entrada para prevenir ataques XSS
     * y utiliza parámetros vinculados para evitar inyecciones SQL.
     * 
     * @return boolean True si la actualización fue exitosa, False en caso contrario
     */
    public function actualizar() {
        try {
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de columnas de fechas y construcción de consulta
             * 
             * Se identifica qué columnas usar para las fechas de inicio y fin
             * de los eventos, construyendo la consulta SQL apropiada según
             * la estructura real de la tabla
             */
            if (in_array('fecha_inicio', $columnas)) {
                /**
                 * Caso 1: La tabla usa 'fecha_inicio' para la fecha principal
                 * 
                 * Se construye una consulta que actualiza todos los campos del evento,
                 * incluyendo fecha_inicio y fecha_fin
                 */
                $columna_fecha = 'fecha_inicio';
                $columna_fecha_fin = 'fecha_fin';
                
                $query = "UPDATE " . $this->table . "
                        SET titulo = :titulo, 
                            descripcion = :descripcion, 
                            grupo_id = :grupo_id, 
                            fecha_inicio = :fecha_inicio, 
                            fecha_fin = :fecha_fin, 
                            ubicacion = :ubicacion
                        WHERE id = :id";
            } else {
                /**
                 * Caso 2: La tabla usa 'fecha_hora' para la fecha principal
                 * 
                 * Se determina si existe la columna fecha_fin y se construye
                 * la consulta apropiada según el caso
                 */
                $columna_fecha = 'fecha_hora';
                $columna_fecha_fin = 'fecha_fin';
                
                /**
                 * Verificación de existencia de columna fecha_fin
                 * 
                 * Se construyen diferentes consultas dependiendo de si
                 * la columna fecha_fin existe en la tabla
                 */
                if (in_array('fecha_fin', $columnas)) {
                    // Consulta con fecha_fin
                    $query = "UPDATE " . $this->table . "
                            SET titulo = :titulo, 
                                descripcion = :descripcion, 
                                grupo_id = :grupo_id, 
                                fecha_hora = :fecha_hora, 
                                fecha_fin = :fecha_fin, 
                                ubicacion = :ubicacion
                            WHERE id = :id";
                } else {
                    // Consulta sin fecha_fin
                    $query = "UPDATE " . $this->table . "
                            SET titulo = :titulo, 
                                descripcion = :descripcion, 
                                grupo_id = :grupo_id, 
                                fecha_hora = :fecha_hora, 
                                ubicacion = :ubicacion
                            WHERE id = :id";
                }
            }
            
            /**
             * Preparación de la sentencia SQL
             * 
             * Se prepara la consulta para su ejecución, lo que permite
             * el uso de parámetros vinculados para mayor seguridad
             */
            $stmt = $this->conn->prepare($query);
            
            /**
             * Sanitización de datos de entrada
             * 
             * Se limpian todos los datos de entrada para prevenir ataques XSS
             * eliminando etiquetas HTML y convirtiendo caracteres especiales
             */
            $this->titulo = htmlspecialchars(strip_tags($this->titulo));
            $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
            $this->grupo_id = htmlspecialchars(strip_tags($this->grupo_id));
            $this->ubicacion = htmlspecialchars(strip_tags($this->ubicacion));
            
            /**
             * Vinculación de parámetros básicos
             * 
             * Se vinculan los parámetros comunes a todas las versiones de la consulta SQL,
             * utilizando los valores sanitizados para prevenir inyección SQL
             */
            $stmt->bindParam(':titulo', $this->titulo);
            $stmt->bindParam(':descripcion', $this->descripcion);
            $stmt->bindParam(':grupo_id', $this->grupo_id);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Vinculación adaptativa de la fecha de inicio
             * 
             * Se vincula la fecha de inicio al parámetro correspondiente
             * según la estructura de la tabla (fecha_inicio o fecha_hora)
             */
            if ($columna_fecha === 'fecha_inicio') {
                $stmt->bindParam(':fecha_inicio', $this->fecha_inicio);
            } else {
                $stmt->bindParam(':fecha_hora', $this->fecha_inicio);
            }
            
            /**
             * Vinculación condicional de la fecha de finalización
             * 
             * Se vincula la fecha de finalización solo si existe la columna
             * correspondiente en la estructura de la tabla
             */
            if (in_array('fecha_fin', $columnas)) {
                $stmt->bindParam(':fecha_fin', $this->fecha_fin);
            }
            
            /**
             * Vinculación del parámetro de ubicación
             * 
             * Se vincula la ubicación del evento a la consulta SQL
             */
            $stmt->bindParam(':ubicacion', $this->ubicacion);
            
            /**
             * Ejecución de la consulta y manejo del resultado
             * 
             * Se ejecuta la consulta preparada y se devuelve true si fue exitosa
             * o false en caso contrario
             */
            if($stmt->execute()) {
                return true;
            }
            
            /**
             * Manejo de error en la ejecución
             * 
             * Si la ejecución de la consulta falla, se devuelve false
             * para indicar que la actualización no fue exitosa
             */
            return false;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * false para indicar que la actualización no fue exitosa
             */
            error_log("Error al actualizar evento: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Elimina permanentemente un evento de la base de datos
     * 
     * Este método realiza una eliminación física (no lógica) del evento
     * especificado por su ID. A diferencia de otros métodos que realizan
     * eliminaciones lógicas (cambiando un estado), este método elimina
     * completamente el registro de la base de datos.
     * 
     * Es importante tener en cuenta que esta operación es irreversible y
     * toda la información asociada al evento se perderá permanentemente.
     * 
     * @return boolean True si la eliminación fue exitosa, False en caso contrario
     */
    public function eliminar() {
        try {
            /**
             * Construcción de la consulta SQL de eliminación
             * 
             * Se prepara una consulta DELETE que eliminará físicamente
             * el registro del evento de la base de datos
             */
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta SQL y se vincula el ID del evento
             * como parámetro para evitar inyección SQL
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Verificación del resultado de la ejecución
             * 
             * Se ejecuta la consulta y se devuelve true si fue exitosa
             * o false en caso contrario
             */
            if($stmt->execute()) {
                return true;
            }
            
            /**
             * Manejo de error en la ejecución
             * 
             * Si la ejecución de la consulta falla, se devuelve false
             * para indicar que la eliminación no fue exitosa
             */
            return false;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * false para indicar que la eliminación no fue exitosa
             */
            error_log("Error al eliminar evento: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todos los eventos para mostrar en el calendario del usuario
     * 
     * Este método recupera todos los eventos asociados a los grupos a los que
     * pertenece el usuario, incluyendo tanto los grupos en los que es miembro
     * como los grupos que ha creado. Los eventos se formatean para ser compatibles
     * con la biblioteca FullCalendar utilizada en el frontend.
     * 
     * @param int $usuario_id ID del usuario para el que se obtienen los eventos
     * @return array Array de eventos formateados para el calendario
     */
    public function obtenerEventosCalendario($usuario_id) {
        try {
            /**
             * 1. Obtención de grupos por membresía
             * 
             * Se consultan todos los grupos activos a los que pertenece el usuario
             * a través de la tabla de relación usuario_grupo, incluyendo información
             * sobre si cada grupo es público o privado
             */
            $query_grupos = "SELECT ug.grupo_id, g.es_publico 
                           FROM usuario_grupo ug 
                           JOIN grupos g ON ug.grupo_id = g.id 
                           WHERE ug.usuario_id = :usuario_id AND g.activo = 1";
            $stmt_grupos = $this->conn->prepare($query_grupos);
            $stmt_grupos->bindParam(':usuario_id', $usuario_id);
            $stmt_grupos->execute();
            $grupos_info = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);
            
            /**
             * Clasificación de grupos por visibilidad
             * 
             * Se separan los grupos en tres categorías:
             * - Todos los grupos a los que pertenece el usuario
             * - Grupos públicos a los que pertenece
             * - Grupos privados a los que pertenece
             */
            $grupos = [];
            $grupos_publicos = [];
            $grupos_privados = [];
            
            foreach ($grupos_info as $grupo) {
                $grupos[] = $grupo['grupo_id'];
                if ($grupo['es_publico']) {
                    $grupos_publicos[] = $grupo['grupo_id'];
                } else {
                    $grupos_privados[] = $grupo['grupo_id'];
                }
            }
            
            /**
             * Registro de información para depuración
             * 
             * Se guarda en el log del sistema la lista de grupos a los que
             * pertenece el usuario, separados por visibilidad
             */
            error_log("Grupos a los que pertenece el usuario: " . implode(", ", $grupos));
            error_log("Grupos públicos: " . implode(", ", $grupos_publicos));
            error_log("Grupos privados: " . implode(", ", $grupos_privados));
            
            /**
             * 2. Obtención de grupos por creación
             * 
             * Se consultan todos los grupos activos que han sido creados por el usuario,
             * ya que el usuario debe poder ver los eventos de sus grupos creados
             * aunque no aparezca explícitamente como miembro en la tabla usuario_grupo
             */
            $query_creador = "SELECT id, es_publico FROM grupos WHERE creador_id = :creador_id AND activo = 1";
            $stmt_creador = $this->conn->prepare($query_creador);
            $stmt_creador->bindParam(':creador_id', $usuario_id);
            $stmt_creador->execute();
            $grupos_creador_info = $stmt_creador->fetchAll(PDO::FETCH_ASSOC);
            
            /**
             * Clasificación de grupos creados por visibilidad
             * 
             * Similar a la clasificación anterior, pero para los grupos
             * que el usuario ha creado
             */
            $grupos_creador = [];
            $grupos_creador_publicos = [];
            $grupos_creador_privados = [];
            
            foreach ($grupos_creador_info as $grupo) {
                $grupos_creador[] = $grupo['id'];
                if ($grupo['es_publico']) {
                    $grupos_creador_publicos[] = $grupo['id'];
                } else {
                    $grupos_creador_privados[] = $grupo['id'];
                }
            }
            
            /**
             * Registro de información para depuración
             * 
             * Se guarda en el log del sistema la lista de grupos creados por
             * el usuario, separados por visibilidad
             */
            error_log("Grupos creados por el usuario: " . implode(", ", $grupos_creador));
            error_log("Grupos creados públicos: " . implode(", ", $grupos_creador_publicos));
            error_log("Grupos creados privados: " . implode(", ", $grupos_creador_privados));
            
            /**
             * Combinación de todos los grupos relevantes
             * 
             * Se unen los grupos a los que pertenece el usuario y los grupos
             * que ha creado, eliminando duplicados con array_unique
             */
            $todos_grupos = array_unique(array_merge($grupos, $grupos_creador));
            
            /**
             * Verificación de pertenencia a grupos
             * 
             * Si el usuario no pertenece a ningún grupo ni ha creado ninguno,
             * se devuelve un array vacío ya que no hay eventos para mostrar
             */
            if (empty($todos_grupos)) {
                error_log("El usuario no pertenece a ningún grupo.");
                return [];
            }
            
            /**
             * 3. Consulta principal de eventos
             * 
             * Se prepara la consulta para obtener todos los eventos de los grupos
             * a los que pertenece el usuario, utilizando parámetros posicionales
             * para mayor seguridad y rendimiento
             */
            
            /**
             * Preparación de marcadores de posición para la cláusula IN
             * 
             * Se genera una cadena de marcadores de posición (?) para cada grupo
             * en la lista, que se usará en la cláusula WHERE ... IN (...)
             */
            $placeholders = rtrim(str_repeat('?,', count($todos_grupos)), ',');
            
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se consulta la estructura de la tabla de eventos para adaptarse
             * a posibles diferencias en los nombres de las columnas entre
             * diferentes versiones de la base de datos
             */
            $columnas = [];
            $query_check = "DESCRIBE " . $this->table;
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->execute();
            while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                $columnas[] = $row['Field'];
            }
            
            /**
             * Determinación de columnas de fechas
             * 
             * Se identifica qué columnas usar para las fechas de inicio y fin
             * de los eventos, adaptando la consulta a la estructura real de la tabla
             */
            
            // Columna para la fecha de finalización del evento
            if (in_array('fecha_fin', $columnas)) {
                $columna_fecha_fin = 'fecha_fin';
            } else {
                // Si no existe la columna fecha_fin, se usa fecha_hora como alternativa
                $columna_fecha_fin = 'fecha_hora';
            }
            
            // Columna para la fecha de inicio del evento
            if (in_array('fecha_inicio', $columnas)) {
                $columna_fecha = 'fecha_inicio';
            } else {
                // Si no existe la columna fecha_inicio, se usa fecha_hora como alternativa
                $columna_fecha = 'fecha_hora';
            }
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se crea una consulta que:
             * 1. Selecciona los datos necesarios de los eventos y sus grupos
             * 2. Determina el rol del usuario en cada evento (creador o participante)
             * 3. Filtra por los grupos relevantes y eventos activos
             * 4. Ordena los resultados por fecha de inicio
             */
            $query = "SELECT e.id, e.titulo as title, e.$columna_fecha as start, e.$columna_fecha_fin as end, 
                        e.descripcion as description, e.ubicacion as location, g.nombre as groupName,
                        g.id as grupo_id, g.es_publico as isPublic,
                        CASE 
                            WHEN e.creador_id = ? THEN 'creador'
                            ELSE 'participante'
                        END as role
                    FROM " . $this->table . " e
                    JOIN grupos g ON e.grupo_id = g.id
                    WHERE e.grupo_id IN ($placeholders) AND e.activo = 1 AND g.activo = 1
                    ORDER BY e.$columna_fecha";
            
            /**
             * Preparación y vinculación de parámetros
             * 
             * Se prepara la sentencia SQL y se vinculan los parámetros
             * para evitar inyecciones SQL y mejorar el rendimiento
             */
            $stmt = $this->conn->prepare($query);
            
            // Vincular el ID de usuario como primer parámetro (para la cláusula CASE)
            $stmt->bindValue(1, $usuario_id, PDO::PARAM_INT);
            
            /**
             * Vinculación de IDs de grupos
             * 
             * Se vinculan todos los IDs de grupos a los marcadores de posición
             * en la cláusula IN, empezando desde el índice 2 (ya que el 1 es el usuario_id)
             */
            $i = 2;
            foreach ($todos_grupos as $grupo_id) {
                $stmt->bindValue($i++, $grupo_id, PDO::PARAM_INT);
            }
            
            /**
             * Registro de información de consulta para depuración
             * 
             * Se guarda en el log del sistema la lista de grupos cuyos eventos
             * se van a consultar para facilitar el seguimiento y depuración
             */
            error_log("Consultando eventos para los grupos: " . implode(", ", $todos_grupos));
            
            /**
             * Ejecución de la consulta y obtención de resultados
             * 
             * Se ejecuta la consulta preparada y se obtienen todos los eventos
             * que cumplen con los criterios establecidos
             */
            $stmt->execute();
            $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            /**
             * Registro de resultados para depuración
             * 
             * Se guarda en el log del sistema información sobre la cantidad
             * de eventos encontrados y detalles de cada uno para facilitar
             * la identificación de posibles problemas
             */
            error_log("Se encontraron " . count($eventos) . " eventos para el usuario {$usuario_id}");
            
            // Registrar detalles de cada evento encontrado
            foreach ($eventos as $idx => $evento) {
                error_log("Evento {$idx}: ID={$evento['id']}, Título={$evento['title']}, Grupo={$evento['groupName']}, Es público={$evento['isPublic']}");
            }
            
            /**
             * Devolución de resultados
             * 
             * Se retorna el array de eventos encontrados, que será procesado
             * por el controlador para formatear los datos según las necesidades
             * de la biblioteca FullCalendar
             */
            return $eventos;
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se capturan y registran los errores que puedan ocurrir durante
             * la ejecución de las consultas SQL, devolviendo un array vacío
             * para evitar que la aplicación falle completamente
             */
            error_log("Error al obtener eventos para calendario: " . $e->getMessage());
            return [];
        }
    }
}
?>
