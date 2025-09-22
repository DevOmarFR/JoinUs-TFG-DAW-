<?php
/**
 * Modelo Grupo - Join Us
 *
 * Este archivo implementa la clase Grupo que gestiona todas las operaciones
 * relacionadas con los grupos en la aplicación. Permite crear, modificar,
 * eliminar y consultar grupos, así como gestionar la pertenencia de usuarios
 * a los mismos.
 *
 * La tabla 'grupos' almacena la información básica de cada grupo:
 * - id: identificador único del grupo
 * - nombre: nombre del grupo
 * - descripcion: descripción detallada del grupo
 * - fecha_creacion: momento en que se creó el grupo
 * - creador_id: ID del usuario que creó el grupo
 * - es_publico: indica si el grupo es público (1) o privado (0)
 * - activo: indica si el grupo está activo (1) o ha sido eliminado (0)
 */
namespace Modelo;

// Importación de clases necesarias para la conexión a la base de datos
use PDO;
use PDOException;

/**
 * Clase Grupo
 * 
 * Implementa todas las operaciones CRUD y lógica de negocio relacionada
 * con los grupos de la aplicación. Gestiona tanto los datos básicos del grupo
 * como las relaciones con los usuarios (miembros, administradores).
 */
class Grupo {
    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conn;
    
    /**
     * Nombre de la tabla en la base de datos
     * @var string
     */
    private $table = 'grupos';
    
    /**
     * Propiedades que mapean a las columnas de la tabla 'grupos'
     */
    public $id;              // Identificador único del grupo
    public $nombre;          // Nombre del grupo
    public $descripcion;     // Descripción detallada
    public $fecha_creacion;  // Fecha de creación (timestamp)
    public $creador_id;      // ID del usuario creador
    public $es_publico;      // Indicador de visibilidad (1=público, 0=privado)
    public $activo;          // Estado del grupo (1=activo, 0=eliminado)
    
    /**
     * Constructor de la clase
     * 
     * @param PDO $db Conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Crea un nuevo grupo en la base de datos
     * 
     * Este método realiza las siguientes operaciones:
     * 1. Inserta un nuevo registro en la tabla 'grupos'
     * 2. Asigna automáticamente al creador como miembro y administrador del grupo
     * 3. Maneja la compatibilidad con diferentes estructuras de la tabla usuario_grupo
     * 
     * @return boolean True si la creación fue exitosa, False en caso contrario
     */
    public function crear() {
        try {
            // Consulta SQL para insertar un nuevo grupo en la tabla
            // Se especifican los campos básicos necesarios para la creación
            $query = "INSERT INTO " . $this->table . " 
                    (nombre, descripcion, creador_id, es_publico, activo) 
                    VALUES (:nombre, :descripcion, :creador_id, :es_publico, :activo)";
            
            // Preparar la consulta para evitar inyección SQL
            $stmt = $this->conn->prepare($query);
            
            // Sanitización de datos para prevenir XSS
            // Se eliminan etiquetas HTML y se convierten caracteres especiales
            $this->nombre = htmlspecialchars(strip_tags($this->nombre));
            $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
            
            // Establecer valores por defecto si no están definidos
            // Por defecto, los grupos son públicos y activos
            if (isset($this->es_publico)) {
                $this->es_publico = $this->es_publico;
            } else {
                $this->es_publico = 1; // Valor por defecto: público
            }
            if (isset($this->activo)) {
                $this->activo = $this->activo;
            } else {
                $this->activo = 1; // Valor por defecto: activo
            }
            
            // Vincular parámetros a la consulta preparada
            // Esto previene la inyección SQL al separar datos de la estructura de la consulta
            $stmt->bindParam(':nombre', $this->nombre);
            $stmt->bindParam(':descripcion', $this->descripcion);
            $stmt->bindParam(':creador_id', $this->creador_id);
            $stmt->bindParam(':es_publico', $this->es_publico);
            $stmt->bindParam(':activo', $this->activo);
            
            // Ejecutar la consulta y verificar si fue exitosa
            if($stmt->execute()) {
                // Obtener el ID del grupo recién creado
                $this->id = $this->conn->lastInsertId();
                
                // Verificación de compatibilidad con la estructura de la base de datos
                // Comprueba si la tabla usuario_grupo tiene una columna 'estado'
                $columna_existe = false;
                try {
                    $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                    $stmt_check = $this->conn->prepare($query_check);
                    $stmt_check->execute();
                    $columna_existe = $stmt_check->rowCount() > 0;
                } catch (PDOException $e) {
                    // Si ocurre un error en la consulta, se asume que la columna no existe
                    // Esto permite que el código funcione en diferentes versiones de la base de datos
                    $columna_existe = false;
                }
                
                // Asignación automática del creador como miembro y administrador
                // Se adapta la consulta según la estructura de la tabla
                if ($columna_existe) {
                    // Consulta con campo 'estado' si existe en la tabla
                    $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id, es_administrador, estado) 
                            VALUES (:usuario_id, :grupo_id, 1, 'activo')";
                } else {
                    // Consulta sin campo 'estado' para compatibilidad
                    $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id, es_administrador) 
                            VALUES (:usuario_id, :grupo_id, 1)";
                }
                
                // Preparar la consulta para la relación usuario-grupo
                $stmt = $this->conn->prepare($query);
                
                // Vincular parámetros para la relación
                // Se utiliza el ID del creador y el ID del grupo recién creado
                $stmt->bindParam(':usuario_id', $this->creador_id);
                $stmt->bindParam(':grupo_id', $this->id);
                
                // Ejecutar la consulta para establecer la relación
                // No se verifica el resultado ya que el grupo ya fue creado exitosamente
                $stmt->execute();
                
                // Retornar verdadero indicando que la creación fue exitosa
                return true;
            }
            
            // Si la ejecución de la consulta principal falló, retornar falso
            return false;
        } catch (PDOException $e) {
            // Registro del error en el log del sistema para facilitar la depuración
            // Esto permite identificar problemas en la base de datos sin exponer detalles al usuario
            error_log("Error en crear grupo: " . $e->getMessage());
            
            // Retornar falso para indicar que la operación falló
            // El controlador deberá manejar este caso y mostrar un mensaje apropiado al usuario
            return false;
        }
    }
    
    // Obtener un grupo por su ID
    public function obtenerPorId($id) {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->id = $row['id'];
                $this->nombre = $row['nombre'];
                $this->descripcion = $row['descripcion'];
                $this->fecha_creacion = $row['fecha_creacion'];
                $this->creador_id = $row['creador_id'];
                $this->es_publico = $row['es_publico'];
                $this->activo = $row['activo'];
                return true;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Error en obtenerPorId: " . $e->getMessage());
            return false;
        }
    }
    
    // Obtener todos los grupos
    public function obtenerTodos() {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE activo = 1 ORDER BY nombre";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerTodos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene todos los grupos a los que pertenece un usuario
     * 
     * Este método recupera los grupos a los que un usuario está asociado,
     * incluyendo información sobre su rol en cada grupo (administrador o miembro).
     * Solo devuelve grupos activos, ordenados alfabéticamente por nombre.
     * 
     * @param int $usuario_id ID del usuario cuyos grupos se quieren obtener
     * @return array Arreglo asociativo con los datos de los grupos y el rol del usuario en cada uno
     */
    public function obtenerPorUsuario($usuario_id) {
        try {
            // Primer paso: obtener los IDs de todos los grupos a los que pertenece el usuario
            // Esta consulta preliminar mejora el rendimiento al reducir el conjunto de datos
            $query_ids = "SELECT grupo_id FROM usuario_grupo WHERE usuario_id = :usuario_id";
            $stmt_ids = $this->conn->prepare($query_ids);
            $stmt_ids->bindParam(':usuario_id', $usuario_id);
            $stmt_ids->execute();
            
            // Extraer solo la columna de IDs de grupos
            $grupos_ids = $stmt_ids->fetchAll(PDO::FETCH_COLUMN);
            
            // Verificación de resultados: si el usuario no pertenece a ningún grupo
            // se devuelve un array vacío para evitar errores en la consulta siguiente
            if (empty($grupos_ids)) {
                return [];
            }
            
            // Preparación para la cláusula IN de SQL
            // Convierte el array de IDs en una cadena separada por comas
            $grupos_ids_str = implode(',', $grupos_ids);
            
            // Consulta principal: obtener datos completos de los grupos con información de rol
            // La expresión CASE determina el rol del usuario en cada grupo:
            // - 'admin' si es el creador del grupo
            // - 'admin' si tiene el flag es_administrador = 1
            // - 'miembro' en cualquier otro caso
            $query = "SELECT g.*, 
                    CASE 
                        WHEN g.creador_id = :usuario_id THEN 'admin' 
                        WHEN ug.es_administrador = 1 THEN 'admin' 
                        ELSE 'miembro' 
                    END as rol 
                    FROM " . $this->table . " g 
                    JOIN usuario_grupo ug ON g.id = ug.grupo_id AND ug.usuario_id = :usuario_id 
                    WHERE g.id IN (" . $grupos_ids_str . ") AND g.activo = 1 
                    ORDER BY g.nombre";
            
            // Preparar y ejecutar la consulta
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            // Devolver todos los resultados como un array asociativo
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Registro de errores para facilitar la depuración
            error_log("Error en obtenerPorUsuario: " . $e->getMessage());
            
            // En caso de error, devolver un array vacío para evitar errores en el controlador
            return [];
        }
    }
    
    // Verificar si un usuario es miembro de un grupo
    /**
     * Verifica si un usuario es miembro de este grupo y determina su rol
     * 
     * Este método comprueba si un usuario pertenece al grupo actual y,
     * en caso afirmativo, determina su rol (administrador o miembro regular).
     * Implementa varias estrategias de verificación para garantizar resultados
     * precisos incluso con diferentes estructuras de base de datos.
     * 
     * @param int $usuario_id ID del usuario a verificar
     * @return string|bool 'admin' si es administrador, 'miembro' si es miembro regular, false si no pertenece
     */
    public function esMiembro($usuario_id) {
        try {
            /**
             * Registro de información para depuración
             * 
             * Se guarda en el log del sistema información sobre la verificación
             * que se está realizando para facilitar el seguimiento de problemas
             */
            error_log("Verificando si el usuario {$usuario_id} es miembro del grupo {$this->id}");
            error_log("Creador del grupo: {$this->creador_id}");
            
            /**
             * Validación de precondiciones
             * 
             * Se verifica que exista un ID de grupo válido antes de continuar
             * con la verificación de membresía
             */
            if (!$this->id) {
                error_log("No hay ID de grupo válido");
                return false;
            }
            
            /**
             * Regla de negocio: El creador siempre es administrador
             * 
             * Si el usuario es el creador del grupo, automáticamente
             * se le considera administrador, sin necesidad de consultar
             * la tabla de relación usuario_grupo
             */
            if ($this->creador_id == $usuario_id) {
                error_log("El usuario {$usuario_id} es el creador del grupo, por lo tanto es miembro (admin)");
                return 'admin';
            }
            
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Se verifica si la tabla usuario_grupo tiene una columna 'estado'
             * para adaptar la consulta a diferentes versiones de la base de datos
             */
            $columna_existe = false;
            try {
                $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                $stmt_check = $this->conn->prepare($query_check);
                $stmt_check->execute();
                $columna_existe = $stmt_check->rowCount() > 0;
            } catch (PDOException $e) {
                // Si hay un error en la consulta, asumimos que la columna no existe
                $columna_existe = false;
            }
            
            /**
             * Construcción dinámica de la consulta SQL
             * 
             * Se adapta la consulta según la estructura de la tabla:
             * - Si existe la columna 'estado', se filtra por estado='activo'
             * - Si no existe, se usa una consulta más simple
             */
            if ($columna_existe) {
                $query = "SELECT es_administrador FROM usuario_grupo 
                        WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND estado = 'activo'";
            } else {
                $query = "SELECT es_administrador FROM usuario_grupo 
                        WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            }
            
            /**
             * Ejecución de la consulta principal
             * 
             * Se prepara y ejecuta la consulta con los parámetros adecuados
             * para verificar la membresía del usuario en el grupo
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            /**
             * Procesamiento del resultado principal
             * 
             * Si se encuentra un registro, se determina el rol del usuario
             * basado en el valor de la columna es_administrador
             */
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                // Determinar el rol del usuario según el valor de es_administrador
                if ($row['es_administrador']) {
                    $rol = 'admin';
                } else {
                    $rol = 'miembro';
                }
                error_log("El usuario {$usuario_id} es miembro del grupo con rol: {$rol}");
                return $rol;
            }
            
            /**
             * Verificación alternativa (plan B)
             * 
             * Si la primera consulta no encuentra resultados, se realiza
             * una verificación directa sin filtros adicionales como respaldo
             * para evitar falsos negativos
             */
            $query_direct = "SELECT es_administrador FROM usuario_grupo 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt_direct = $this->conn->prepare($query_direct);
            $stmt_direct->bindParam(':usuario_id', $usuario_id);
            $stmt_direct->bindParam(':grupo_id', $this->id);
            $stmt_direct->execute();
            
            /**
             * Procesamiento del resultado de la verificación alternativa
             * 
             * Similar al procesamiento anterior, pero registrando que
             * se trata de la verificación directa (plan B)
             */
            if ($stmt_direct->rowCount() > 0) {
                $row = $stmt_direct->fetch(PDO::FETCH_ASSOC);
                // Determinar el rol del usuario
                if ($row['es_administrador']) {
                    $rol = 'admin';
                } else {
                    $rol = 'miembro';
                }
                error_log("Verificación directa: El usuario {$usuario_id} es miembro del grupo con rol: {$rol}");
                return $rol;
            }
            
            /**
             * Resultado negativo
             * 
             * Si ninguna de las verificaciones anteriores encuentra al usuario
             * como miembro del grupo, se concluye que no pertenece al mismo
             */
            error_log("El usuario {$usuario_id} NO es miembro del grupo {$this->id}");
            return false; // No es miembro
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la verificación, devolviendo false como valor
             * predeterminado seguro
             */
            error_log("Error en esMiembro: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza la información de un grupo existente en la base de datos
     * 
     * Este método permite modificar las propiedades básicas de un grupo:
     * - Nombre del grupo
     * - Descripción detallada
     * - Visibilidad (público o privado)
     * 
     * Solo se actualizan estos campos específicos, manteniendo intactos otros
     * como el creador, fecha de creación, etc. El método incluye sanitización
     * de datos para prevenir ataques XSS y validación básica.
     * 
     * @return array Array asociativo con el resultado de la operación (success y message)
     */
    public function actualizar() {
        try {
            /**
             * Validación de precondiciones
             * 
             * Se verifica que exista un ID de grupo válido antes de intentar
             * realizar la actualización en la base de datos
             */
            if (!isset($this->id)) {
                return ['success' => false, 'message' => 'ID de grupo no especificado'];
            }
            
            /**
             * Registro de información para depuración
             * 
             * Se guardan en el log del sistema los datos que se van a actualizar
             * para facilitar el seguimiento en caso de problemas
             */
            error_log("Actualizando grupo ID: {$this->id}");
            error_log("Nombre: {$this->nombre}");
            error_log("Descripción: {$this->descripcion}");
            error_log("Es público: {$this->es_publico}");
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara la consulta UPDATE para modificar los campos específicos
             * del grupo identificado por su ID
             */
            $query = "UPDATE " . $this->table . " 
                    SET nombre = :nombre, descripcion = :descripcion, es_publico = :es_publico
                    WHERE id = :id";
            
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
             * Se limpian los datos para prevenir ataques XSS eliminando etiquetas HTML
             * y convirtiendo caracteres especiales en entidades HTML
             */
            $this->nombre = htmlspecialchars(strip_tags($this->nombre));
            $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
            
            /**
             * Establecimiento de valores por defecto
             * 
             * Si la propiedad es_publico no está definida, se establece
             * un valor por defecto (0 = privado) para evitar errores
             */
            if (isset($this->es_publico)) {
                $this->es_publico = $this->es_publico;
            } else {
                $this->es_publico = 0; // Por defecto, privado si no se especifica
            }
            
            /**
             * Vinculación de parámetros
             * 
             * Se vinculan los valores sanitizados a los parámetros de la consulta
             * para prevenir inyección SQL
             */
            $stmt->bindParam(':nombre', $this->nombre);
            $stmt->bindParam(':descripcion', $this->descripcion);
            $stmt->bindParam(':es_publico', $this->es_publico);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Ejecución de la consulta y manejo del resultado
             * 
             * Se ejecuta la consulta preparada y se devuelve un array asociativo
             * con el resultado de la operación
             */
            if($stmt->execute()) {
                error_log("Grupo actualizado correctamente");
                return ['success' => true, 'message' => 'Grupo actualizado correctamente'];
            }
            
            /**
             * Manejo de error en la ejecución
             * 
             * Si la ejecución de la consulta falla, se registra el error
             * y se devuelve un mensaje de error genérico
             */
            error_log("Error al actualizar grupo: No se ejecutó la consulta correctamente");
            return ['success' => false, 'message' => 'No se pudo actualizar el grupo'];
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la actualización, devolviendo un mensaje de error
             * con detalles para facilitar la depuración
             */
            error_log("Error en actualizar grupo: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al actualizar el grupo: ' . $e->getMessage()];
        }
    }
    
    /**
     * Elimina un grupo de forma lógica (marcando como inactivo)
     * 
     * Este método no elimina físicamente el registro del grupo de la base de datos,
     * sino que realiza un borrado lógico estableciendo el campo 'activo' a 0.
     * Esto permite mantener la integridad referencial y el historial de datos,
     * mientras que para la aplicación el grupo aparece como eliminado.
     * 
     * Los grupos inactivos no aparecen en las búsquedas ni listados de la aplicación,
     * pero sus datos permanecen en la base de datos para referencias históricas
     * o posible recuperación futura.
     * 
     * @return boolean True si la eliminación lógica fue exitosa, False en caso contrario
     */
    public function eliminar() {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara la consulta UPDATE para marcar el grupo como inactivo (activo = 0)
             * en lugar de eliminarlo físicamente de la base de datos
             */
            $query = "UPDATE " . $this->table . " SET activo = 0 WHERE id = :id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID del grupo como parámetro
             * y se ejecuta para realizar la eliminación lógica
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            
            /**
             * Devolución del resultado
             * 
             * Se retorna directamente el resultado de la ejecución (true o false)
             * para indicar si la operación fue exitosa
             */
            return $stmt->execute();
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             * para indicar que la operación falló
             */
            error_log("Error en eliminar grupo: " . $e->getMessage());
            return false;
        }
    }
    
    // Verificar si un usuario es administrador del grupo
    /**
     * Verifica si un usuario es administrador de este grupo
     * 
     * Este método determina si un usuario tiene privilegios de administrador
     * en el grupo actual. Implementa múltiples estrategias de verificación
     * para garantizar resultados precisos incluso con diferentes estructuras
     * de base de datos.
     * 
     * @param int $usuario_id ID del usuario a verificar
     * @return boolean True si el usuario es administrador, False en caso contrario
     */
    public function esAdministrador($usuario_id) {
        try {
            /**
             * Registro de información para depuración
             * 
             * Se guarda en el log del sistema información sobre la verificación
             * que se está realizando para facilitar el seguimiento de problemas
             */
            error_log("Verificando si el usuario {$usuario_id} es administrador del grupo {$this->id}");
            error_log("Creador del grupo: {$this->creador_id}");
            
            /**
             * Regla de negocio: El creador siempre es administrador
             * 
             * Si el usuario es el creador del grupo, automáticamente
             * se le considera administrador, sin necesidad de consultar
             * la tabla de relación usuario_grupo
             */
            if ($this->creador_id == $usuario_id) {
                error_log("El usuario {$usuario_id} es el creador del grupo, por lo tanto es administrador");
                return true;
            }
            
            /**
             * Verificación rápida directa en la base de datos
             * 
             * Primera estrategia: consulta directa y simple para verificar
             * si el usuario tiene el flag de administrador activado
             */
            $query_direct = "SELECT es_administrador FROM usuario_grupo 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt_direct = $this->conn->prepare($query_direct);
            $stmt_direct->bindParam(':usuario_id', $usuario_id);
            $stmt_direct->bindParam(':grupo_id', $this->id);
            $stmt_direct->execute();
            
            /**
             * Procesamiento del resultado de la verificación rápida
             * 
             * Si se encuentra un registro y el valor de es_administrador es true,
             * se confirma que el usuario es administrador sin necesidad de
             * realizar más consultas
             */
            if ($row = $stmt_direct->fetch(PDO::FETCH_ASSOC)) {
                $es_admin_directo = (bool)$row['es_administrador']; // Conversión explícita a booleano
                
                // Formatear mensaje para el log
                $mensaje_admin = $es_admin_directo ? "1" : "0";
                error_log("Verificación directa de es_administrador: " . $mensaje_admin);
                
                // Si es administrador, devolver true inmediatamente
                if ($es_admin_directo) {
                    return true;
                }
            }
            
            /**
             * Detección dinámica de la estructura de la tabla
             * 
             * Segunda estrategia: se verifica si la tabla usuario_grupo tiene
             * una columna 'estado' para adaptar la consulta a diferentes
             * versiones de la base de datos
             */
            $columna_existe = false;
            try {
                $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                $stmt_check = $this->conn->prepare($query_check);
                $stmt_check->execute();
                $columna_existe = $stmt_check->rowCount() > 0;
            } catch (PDOException $e) {
                // Si hay un error en la consulta, asumimos que la columna no existe
                $columna_existe = false;
            }
            
            /**
             * Construcción dinámica de la consulta SQL
             * 
             * Se adapta la consulta según la estructura de la tabla:
             * - Si existe la columna 'estado', se filtra por estado='activo'
             * - Si no existe, se usa una consulta más simple
             */
            if ($columna_existe) {
                $query = "SELECT * FROM usuario_grupo 
                        WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND es_administrador = 1 AND estado = 'activo'";
            } else {
                $query = "SELECT * FROM usuario_grupo 
                        WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND es_administrador = 1";
            }
            
            /**
             * Ejecución de la consulta principal
             * 
             * Se prepara y ejecuta la consulta con los parámetros adecuados
             * para verificar si el usuario es administrador del grupo
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            /**
             * Determinación del resultado final
             * 
             * Se considera administrador si la consulta devuelve al menos un registro
             * que cumpla con todas las condiciones establecidas
             */
            $es_admin = $stmt->rowCount() > 0;
            
            // Formatear mensaje para el log
            $mensaje_admin = $es_admin ? "Es administrador" : "No es administrador";
            error_log("Resultado de la consulta de administrador: " . $mensaje_admin);
            
            // Devolver el resultado final de la verificación
            return $es_admin;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones
             * 
             * Se capturan y registran los errores de base de datos que puedan
             * ocurrir durante la verificación, devolviendo false como valor
             * predeterminado seguro
             */
            error_log("Error en esAdministrador: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene información detallada de un grupo específico
     * 
     * Este método recupera todos los datos del grupo actual, incluyendo
     * información adicional como el nombre completo del creador mediante
     * un JOIN con la tabla de usuarios. Es útil para mostrar páginas de
     * detalles del grupo o para operaciones que requieren información
     * completa del grupo.
     * 
     * @return array|null Array asociativo con los datos completos del grupo o null si no se encuentra
     */
    public function obtenerDetalles() {
        try {
            /**
             * Validación de precondiciones
             * 
             * Se verifica que exista un ID de grupo válido antes de intentar
             * realizar la consulta en la base de datos
             */
            if (!isset($this->id)) {
                return null;
            }
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se crea una consulta que:
             * 1. Selecciona todos los campos del grupo (g.*)
             * 2. Incluye el nombre completo del creador mediante un JOIN
             * 3. Filtra por el ID del grupo actual
             */
            $query = "SELECT g.*, u.nombre_completo as creador_nombre 
                    FROM " . $this->table . " g 
                    JOIN usuarios u ON g.creador_id = u.id 
                    WHERE g.id = :id";
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el ID del grupo como parámetro
             * para obtener los detalles específicos de este grupo
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id);
            $stmt->execute();
            
            /**
             * Devolución del resultado
             * 
             * Se retorna un único registro con todos los datos del grupo,
             * o null si no se encuentra ningún grupo con el ID especificado
             */
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve null
             * para indicar que no se pudo obtener la información del grupo
             */
            error_log("Error en obtenerDetalles: " . $e->getMessage());
            return null;
        }
    }
    
    // Obtener miembros de un grupo
    /**
     * Obtiene la lista completa de miembros de un grupo
     * 
     * Este método recupera todos los usuarios que pertenecen al grupo actual,
     * incluyendo información sobre su rol (administrador o miembro regular) y
     * la fecha en que se unieron. Implementa múltiples estrategias para garantizar
     * que se obtengan todos los miembros, incluso cuando hay diferencias en la
     * estructura de la base de datos.
     * 
     * Características especiales:
     * - Se adapta dinámicamente a diferentes estructuras de la tabla usuario_grupo
     * - Garantiza que el creador del grupo siempre aparezca como miembro administrador
     * - Ordena los resultados mostrando primero a los administradores
     * 
     * @return array Array asociativo con los datos de todos los miembros del grupo
     */
    public function obtenerMiembros() {
        try {
            /**
             * Detección dinámica de la estructura de la tabla usuario_grupo
             * 
             * Se verifica si la tabla usuario_grupo tiene una columna 'estado'
             * para adaptar la consulta a diferentes versiones de la base de datos
             */
            $columna_existe = false;
            try {
                $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                $stmt_check = $this->conn->prepare($query_check);
                $stmt_check->execute();
                $columna_existe = $stmt_check->rowCount() > 0;
            } catch (PDOException $e) {
                /**
                 * Manejo de error en la verificación de estructura
                 * 
                 * Si ocurre un error al verificar la estructura de la tabla,
                 * se asume que la columna no existe para continuar con el proceso
                 */
                $columna_existe = false;
            }
            
            /**
             * Construcción dinámica de la consulta SQL principal
             * 
             * Se adapta la consulta según la estructura de la tabla:
             * - Si existe la columna 'estado', se filtra por estado='activo'
             * - Si no existe, se usa una consulta más simple
             * 
             * La consulta obtiene datos básicos de los usuarios (ID, nombre, email)
             * junto con su rol en el grupo (es_administrador) y fecha de unión
             */
            if ($columna_existe) {
                $query = "SELECT u.id, u.nombre_completo, u.email, ug.es_administrador, ug.fecha_union 
                        FROM usuarios u 
                        JOIN usuario_grupo ug ON u.id = ug.usuario_id 
                        WHERE ug.grupo_id = :grupo_id AND ug.estado = 'activo'
                        ORDER BY ug.es_administrador DESC, u.nombre_completo";
            } else {
                $query = "SELECT u.id, u.nombre_completo, u.email, ug.es_administrador, ug.fecha_union 
                        FROM usuarios u 
                        JOIN usuario_grupo ug ON u.id = ug.usuario_id 
                        WHERE ug.grupo_id = :grupo_id
                        ORDER BY ug.es_administrador DESC, u.nombre_completo";
            }
            
            /**
             * Ejecución de la consulta principal
             * 
             * Se prepara y ejecuta la consulta con el ID del grupo como parámetro
             * para obtener todos los miembros asociados a este grupo
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            $miembros = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            /**
             * Registro de información de depuración
             * 
             * Se registran detalles sobre los miembros encontrados para facilitar
             * la depuración en caso de problemas
             */
            error_log("Miembros encontrados para el grupo {$this->id}: " . count($miembros));
            foreach ($miembros as $m) {
                error_log("Miembro ID: {$m['id']}, Nombre: {$m['nombre_completo']}, Es Admin: {$m['es_administrador']}");
            }
            
            /**
             * Estrategia alternativa de búsqueda (plan B)
             * 
             * Si la primera consulta no encuentra miembros, se intenta una consulta
             * alternativa con un enfoque diferente para evitar resultados vacíos
             * debido a posibles diferencias en la estructura de la base de datos
             */
            if (empty($miembros)) {
                $query_direct = "SELECT u.id, u.nombre_completo, u.email, ug.es_administrador, ug.fecha_union 
                        FROM usuario_grupo ug 
                        JOIN usuarios u ON ug.usuario_id = u.id 
                        WHERE ug.grupo_id = :grupo_id";
                $stmt_direct = $this->conn->prepare($query_direct);
                $stmt_direct->bindParam(':grupo_id', $this->id);
                $stmt_direct->execute();
                $miembros = $stmt_direct->fetchAll(PDO::FETCH_ASSOC);
                
                error_log("Miembros encontrados con consulta directa: " . count($miembros));
            }
            
            /**
             * Verificación de inclusión del creador
             * 
             * Se asegura que el creador del grupo siempre aparezca como miembro
             * administrador, incluso si no se encuentra en la tabla usuario_grupo
             * (esto puede ocurrir en casos de inconsistencia de datos)
             */
            if (!empty($this->creador_id)) {
                // Verificar si el creador ya está en la lista de miembros
                $creador_encontrado = false;
                foreach ($miembros as $miembro) {
                    if ($miembro['id'] == $this->creador_id) {
                        $creador_encontrado = true;
                        break;
                    }
                }
                
                /**
                 * Añadir al creador si no está en la lista
                 * 
                 * Si el creador no aparece en los resultados de las consultas anteriores,
                 * se obtienen sus datos y se añade manualmente a la lista de miembros
                 */
                if (!$creador_encontrado) {
                    // Obtener datos básicos del creador desde la tabla usuarios
                    $query_creador = "SELECT id, nombre_completo, email FROM usuarios WHERE id = :creador_id";
                    $stmt_creador = $this->conn->prepare($query_creador);
                    $stmt_creador->bindParam(':creador_id', $this->creador_id);
                    $stmt_creador->execute();
                    
                    if ($creador = $stmt_creador->fetch(PDO::FETCH_ASSOC)) {
                        // Completar datos del creador como miembro administrador
                        $creador['es_administrador'] = 1; // El creador siempre es administrador
                        
                        // Usar la fecha de creación del grupo como fecha de unión del creador
                        if (isset($this->fecha_creacion)) {
                            $creador['fecha_union'] = $this->fecha_creacion;
                        } else {
                            $creador['fecha_union'] = date('Y-m-d H:i:s');
                        }
                        
                        // Añadir al creador a la lista de miembros
                        $miembros[] = $creador;
                        
                        error_log("Creador añadido manualmente a la lista de miembros");
                    }
                }
            }
            
            /**
             * Devolución de resultados
             * 
             * Se retorna el array completo con todos los miembros del grupo,
             * incluyendo tanto administradores como miembros regulares
             */
            return $miembros;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve un array vacío
             * para evitar que el error afecte al resto de la aplicación
             */
            error_log("Error en obtenerMiembros: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Asigna privilegios de administrador a un miembro del grupo
     * 
     * Este método actualiza el estado de un usuario que ya es miembro del grupo,
     * otorgándole privilegios de administrador. Los administradores tienen
     * capacidades adicionales como invitar a nuevos miembros, eliminar miembros
     * y gestionar la configuración del grupo.
     * 
     * El método no verifica si el usuario es miembro del grupo, por lo que es
     * recomendable usar primero el método esMiembro() para confirmar que el
     * usuario pertenece al grupo antes de asignarle privilegios de administrador.
     * 
     * @param int $usuario_id ID del usuario a convertir en administrador
     * @return boolean True si la operación fue exitosa, False en caso contrario
     */
    public function hacerAdministrador($usuario_id) {
        try {
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta UPDATE para cambiar el valor del campo
             * es_administrador a 1 (true) para el usuario especificado en este grupo
             */
            $query = "UPDATE usuario_grupo 
                    SET es_administrador = 1 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con los parámetros adecuados y se ejecuta
             * para actualizar el estado del usuario en la base de datos
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            
            /**
             * Devolución del resultado
             * 
             * Se retorna directamente el resultado de la ejecución (true o false)
             * para indicar si la operación fue exitosa
             */
            return $stmt->execute();
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             * para indicar que la operación falló
             */
            error_log("Error en hacerAdministrador: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Revoca los privilegios de administrador de un miembro del grupo
     * 
     * Este método actualiza el estado de un usuario que es administrador del grupo,
     * quitándole los privilegios de administración pero manteniéndolo como miembro
     * regular. Incluye una protección especial para el creador del grupo, quien
     * siempre debe mantener sus privilegios de administrador.
     * 
     * @param int $usuario_id ID del usuario al que se le revocarán los privilegios de administrador
     * @return boolean True si la operación fue exitosa, False en caso contrario o si se intentó revocar al creador
     */
    public function quitarAdministrador($usuario_id) {
        try {
            /**
             * Protección para el creador del grupo
             * 
             * Regla de negocio: El creador del grupo siempre debe mantener
             * sus privilegios de administrador, por lo que se impide
             * explícitamente quitarle este rol
             */
            if ($this->creador_id == $usuario_id) {
                error_log("Intento de quitar privilegios de administrador al creador del grupo: {$usuario_id}");
                return false;
            }
            
            /**
             * Construcción de la consulta SQL
             * 
             * Se prepara una consulta UPDATE para cambiar el valor del campo
             * es_administrador a 0 (false) para el usuario especificado en este grupo
             */
            $query = "UPDATE usuario_grupo 
                    SET es_administrador = 0 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con los parámetros adecuados y se ejecuta
             * para actualizar el estado del usuario en la base de datos
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            
            /**
             * Devolución del resultado
             * 
             * Se retorna directamente el resultado de la ejecución (true o false)
             * para indicar si la operación fue exitosa
             */
            return $stmt->execute();
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve false
             * para indicar que la operación falló
             */
            error_log("Error en quitarAdministrador: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Elimina a un usuario como miembro del grupo
     * 
     * Este método elimina completamente la relación entre un usuario y un grupo
     * en la tabla usuario_grupo, lo que resulta en que el usuario deja de ser miembro
     * del grupo. A diferencia del borrado lógico del grupo, esta es una eliminación
     * física del registro de la relación.
     * 
     * Por razones de seguridad e integridad, no se permite eliminar al creador del grupo
     * mediante este método. Para que el creador deje el grupo, debe utilizarse el
     * método salirDelGrupo(), que implementa lógica adicional para transferir la
     * propiedad del grupo o eliminarlo si es necesario.
     * 
     * @param int $usuario_id ID del usuario a eliminar del grupo
     * @return boolean True si la eliminación fue exitosa, False en caso contrario
     */
    public function eliminarMiembro($usuario_id) {
        /**
         * Validación de seguridad
         * 
         * Se verifica que el usuario a eliminar no sea el creador del grupo,
         * ya que esto podría causar problemas de integridad en los datos
         */
        if ($this->creador_id == $usuario_id) {
            return false; // No se permite eliminar al creador del grupo
        }
        
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara la consulta DELETE para eliminar físicamente la relación
         * entre el usuario y el grupo en la tabla usuario_grupo
         */
        $query = "DELETE FROM usuario_grupo 
                WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
        
        /**
         * Preparación y ejecución de la consulta
         * 
         * Se prepara la consulta con los parámetros necesarios (ID del usuario e ID del grupo)
         * y se ejecuta para eliminar al usuario del grupo
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':grupo_id', $this->id);
        
        /**
         * Devolución del resultado
         * 
         * Se retorna directamente el resultado de la ejecución (true o false)
         * para indicar si la operación fue exitosa
         */
        return $stmt->execute();
    }
    
    /**
     * Permite que un usuario abandone el grupo, incluido el creador
     * 
     * Este método maneja el proceso completo para que un usuario deje de ser miembro
     * de un grupo, eliminando su registro de la tabla usuario_grupo. A diferencia del
     * método eliminarMiembro(), este método sí permite que el creador del grupo
     * abandone el grupo, implementando la lógica necesaria para manejar este caso especial.
     * 
     * El proceso incluye:
     * 1. Verificar que el usuario sea realmente miembro del grupo
     * 2. Manejar el caso especial si el usuario es el creador del grupo
     * 3. Eliminar la relación usuario-grupo de la base de datos
     * 4. Registrar el resultado de la operación en el log del sistema
     * 
     * @param int $usuario_id ID del usuario que desea salir del grupo
     * @return boolean True si la operación fue exitosa, False en caso contrario
     */
    public function salirDelGrupo($usuario_id) {
        try {
            /**
             * Registro de la operación en el log del sistema
             * 
             * Se documenta el intento de salida del grupo para facilitar
             * la depuración y seguimiento de actividades
             */
            error_log("Intentando que el usuario {$usuario_id} salga del grupo {$this->id}");
            
            /**
             * Verificación de membresía
             * 
             * Se comprueba que el usuario realmente sea miembro del grupo
             * antes de proceder con la operación de eliminación
             */
            $query_check = "SELECT COUNT(*) FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt_check = $this->conn->prepare($query_check);
            $stmt_check->bindParam(':usuario_id', $usuario_id);
            $stmt_check->bindParam(':grupo_id', $this->id);
            $stmt_check->execute();
            $es_miembro = ($stmt_check->fetchColumn() > 0);
            
            /**
             * Validación de membresía
             * 
             * Si el usuario no es miembro del grupo, se registra el error
             * y se termina la operación devolviendo false
             */
            if (!$es_miembro) {
                error_log("El usuario {$usuario_id} no es miembro del grupo {$this->id}");
                return false;
            }
            
            /**
             * Manejo del caso especial: creador del grupo
             * 
             * Si el usuario que intenta salir es el creador del grupo,
             * se verifica si existen otros administradores que podrían
             * potencialmente asumir la propiedad del grupo
             */
            if ($this->creador_id == $usuario_id) {
                error_log("El usuario {$usuario_id} es el creador del grupo {$this->id}");
                
                /**
                 * Verificación de otros administradores
                 * 
                 * Se obtiene la lista de todos los administradores y se filtran
                 * para identificar si existen administradores diferentes al creador
                 */
                $administradores = $this->obtenerAdministradores();
                $otros_administradores = array_filter($administradores, function($admin) use ($usuario_id) {
                    return $admin['id'] != $usuario_id;
                });
                
                /**
                 * Registro del número de administradores encontrados
                 * 
                 * Esta información es útil para auditoría y depuración
                 */
                error_log("Otros administradores encontrados: " . count($otros_administradores));
                
                /**
                 * Nota: Aquí podría implementarse lógica adicional para transferir
                 * la propiedad del grupo a otro administrador o eliminar el grupo
                 * si no hay otros administradores, pero actualmente el código permite
                 * que el creador salga sin estas acciones adicionales
                 */
            }
            
            /**
             * Eliminación de la relación usuario-grupo
             * 
             * Se prepara y ejecuta la consulta SQL para eliminar físicamente
             * el registro que vincula al usuario con el grupo
             */
            $query = "DELETE FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            
            /**
             * Ejecución de la consulta y obtención de resultados
             * 
             * Se ejecuta la consulta y se verifica el número de filas afectadas
             * para confirmar que la operación tuvo efecto en la base de datos
             */
            $result = $stmt->execute();
            $rows_affected = $stmt->rowCount();
            
            /**
             * Registro detallado del resultado de la operación
             * 
             * Se documenta tanto el éxito/fracaso de la consulta como
             * el número de filas afectadas para facilitar la depuración
             */
            $mensaje_resultado = '';
            if ($result) {
                $mensaje_resultado = 'true';
            } else {
                $mensaje_resultado = 'false';
            }
            error_log("Resultado de la eliminación: " . $mensaje_resultado);
            error_log("Filas afectadas: {$rows_affected}");
            
            /**
             * Devolución del resultado final
             * 
             * Se considera exitosa la operación solo si la consulta se ejecutó correctamente
             * Y además afectó al menos una fila en la base de datos
             */
            return $result && $rows_affected > 0;
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra cualquier error de PDO en el log del sistema
             * y se devuelve false para indicar que la operación falló
             */
            error_log("Error en salirDelGrupo: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene la lista de todos los administradores del grupo
     * 
     * Este método recupera la información de todos los usuarios que tienen
     * el rol de administrador en el grupo actual. La consulta se adapta
     * dinámicamente a la estructura de la base de datos, verificando si existe
     * la columna 'estado' en la tabla usuario_grupo.
     * 
     * Los datos devueltos incluyen:
     * - ID del usuario
     * - Nombre completo
     * - Correo electrónico
     * - Fecha de unión al grupo
     * 
     * Los resultados se ordenan por fecha de unión, mostrando primero a los
     * administradores más antiguos del grupo.
     * 
     * @return array Arreglo con la información de los administradores del grupo
     *               o un arreglo vacío si ocurre algún error
     */
    public function obtenerAdministradores() {
        try {
            /**
             * Verificación de estructura de la base de datos
             * 
             * Se comprueba si la columna 'estado' existe en la tabla usuario_grupo
             * para adaptar la consulta a la estructura actual de la base de datos
             */
            $columna_existe = false;
            try {
                $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                $stmt_check = $this->conn->prepare($query_check);
                $stmt_check->execute();
                $columna_existe = $stmt_check->rowCount() > 0;
            } catch (PDOException $e) {
                /**
                 * Manejo de excepciones en la verificación
                 * 
                 * Si ocurre un error al verificar la estructura, asumimos
                 * que la columna no existe para continuar con la ejecución
                 */
                $columna_existe = false;
            }
            
            /**
             * Construcción dinámica de la consulta SQL
             * 
             * Se prepara la consulta SQL según la estructura detectada de la tabla.
             * Si existe la columna 'estado', se incluye en la condición WHERE para
             * filtrar solo los administradores activos. Si no existe, se omite esta condición.
             */
            if ($columna_existe) {
                $query = "SELECT u.id, u.nombre_completo, u.email, ug.fecha_union 
                        FROM usuarios u 
                        JOIN usuario_grupo ug ON u.id = ug.usuario_id 
                        WHERE ug.grupo_id = :grupo_id AND ug.es_administrador = 1 AND ug.estado = 'activo'
                        ORDER BY ug.fecha_union";
            } else {
                $query = "SELECT u.id, u.nombre_completo, u.email, ug.fecha_union 
                        FROM usuarios u 
                        JOIN usuario_grupo ug ON u.id = ug.usuario_id 
                        WHERE ug.grupo_id = :grupo_id AND ug.es_administrador = 1
                        ORDER BY ug.fecha_union";
            }
            
            /**
             * Preparación y ejecución de la consulta
             * 
             * Se prepara la consulta con el ID del grupo como parámetro
             * y se ejecuta para obtener los resultados
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            /**
             * Devolución de los resultados
             * 
             * Se retornan todos los registros encontrados como un array asociativo
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra cualquier error en el log del sistema y se devuelve
             * un array vacío para evitar que la aplicación falle
             */
            error_log("Error en obtenerAdministradores: " . $e->getMessage());
            return [];
        }
    }
    
    // Verificar si un grupo es público
    /**
     * Determina si un grupo es público o privado
     * 
     * Este método verifica si el grupo actual es público o privado, lo que afecta
     * a cómo los usuarios pueden unirse al grupo:
     * - Grupos públicos: los usuarios pueden unirse directamente sin aprobación
     * - Grupos privados: los usuarios deben enviar una solicitud que requiere aprobación
     * 
     * El método primero intenta usar el valor ya cargado en la propiedad es_publico.
     * Si no está disponible, realiza una consulta a la base de datos para obtenerlo.
     * 
     * @return boolean True si el grupo es público, False si es privado o si no se puede determinar
     */
    public function esPublico() {
        /**
         * Verificación de disponibilidad del atributo es_publico
         * 
         * Si la propiedad es_publico no está definida, se intenta obtener
         * su valor desde la base de datos
         */
        if (!isset($this->es_publico)) {
            // Verificar que el grupo tenga un ID válido para realizar la consulta
            if (isset($this->id)) {
                /**
                 * Consulta a la base de datos
                 * 
                 * Se obtiene el valor de es_publico directamente de la tabla grupos
                 * para el grupo actual identificado por su ID
                 */
                $query = "SELECT es_publico FROM " . $this->table . " WHERE id = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $this->id);
                $stmt->execute();
                
                /**
                 * Procesamiento del resultado
                 * 
                 * Si se encuentra el grupo, se asigna el valor de es_publico
                 * a la propiedad correspondiente, convirtiendo el valor a booleano
                 */
                if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $this->es_publico = (bool)$row['es_publico'];
                }
            }
        }
        
        /**
         * Devolución del resultado
         * 
         * Si la propiedad es_publico está definida, se devuelve su valor.
         * En caso contrario, se devuelve false por defecto (asumiendo que
         * si no se puede determinar, es más seguro tratarlo como privado)
         */
        if (isset($this->es_publico)) {
            return $this->es_publico;
        } else {
            return false; // Por defecto, asumir que es privado si no se puede determinar
        }
    }
    
    /**
     * Obtiene todos los grupos públicos a los que un usuario no pertenece
     * 
     * Este método recupera la lista de grupos públicos disponibles para que un usuario
     * se una. Estos son grupos que cumplen las siguientes condiciones:
     * - Son públicos (es_publico = 1)
     * - Están activos (activo = 1)
     * - El usuario no es ya miembro de ellos
     * - El usuario no es el creador del grupo
     * 
     * El método se adapta dinámicamente a diferentes estructuras de la base de datos,
     * verificando la existencia de columnas específicas para construir la consulta adecuada.
     * 
     * @param int $usuario_id ID del usuario para el que se buscan grupos disponibles
     * @return array Array asociativo con los datos de los grupos públicos disponibles
     */
    public function obtenerGruposPublicosDisponibles($usuario_id) {
        try {
            /**
             * Detección dinámica de la estructura de la tabla usuario_grupo
             * 
             * Se verifica si la tabla usuario_grupo tiene una columna 'estado',
             * lo que afectará la construcción de la consulta SQL
             */
            $columna_existe = false;
            try {
                $query_check = "SHOW COLUMNS FROM usuario_grupo LIKE 'estado'";
                $stmt_check = $this->conn->prepare($query_check);
                $stmt_check->execute();
                $columna_existe = $stmt_check->rowCount() > 0;
            } catch (PDOException $e) {
                /**
                 * Manejo de error en la verificación de estructura
                 * 
                 * Si ocurre un error al verificar la estructura de la tabla,
                 * se asume que la columna no existe para continuar con el proceso
                 */
                $columna_existe = false;
            }
            
            /**
             * Construcción dinámica de la consulta SQL
             * 
             * Se crean dos versiones diferentes de la consulta según la estructura
             * de la tabla usuario_grupo:
             * 1. Con columna 'estado': filtra por estado = 'activo'
             * 2. Sin columna 'estado': solo verifica la existencia de la relación
             */
            if ($columna_existe) {
                // Consulta para tablas con columna 'estado'
                $query = "SELECT g.* FROM " . $this->table . " g 
                        WHERE g.es_publico = 1 AND g.activo = 1 
                        AND g.id NOT IN (
                            SELECT grupo_id FROM usuario_grupo 
                            WHERE usuario_id = :usuario_id AND estado = 'activo'
                        ) 
                        AND g.creador_id != :usuario_id";
            } else {
                // Consulta para tablas sin columna 'estado'
                $query = "SELECT g.* FROM " . $this->table . " g 
                        WHERE g.es_publico = 1 AND g.activo = 1 
                        AND g.id NOT IN (
                            SELECT grupo_id FROM usuario_grupo 
                            WHERE usuario_id = :usuario_id
                        ) 
                        AND g.creador_id != :usuario_id";
            }
            
            /**
             * Ejecución de la consulta
             * 
             * Se prepara y ejecuta la consulta con el ID del usuario como parámetro
             * para obtener solo los grupos relevantes para ese usuario
             */
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            /**
             * Devolución de resultados
             * 
             * Se retorna un array con todos los grupos públicos disponibles encontrados
             */
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error en el log del sistema y se devuelve un array vacío
             * para evitar que el error afecte al resto de la aplicación
             */
            error_log("Error en obtenerGruposPublicosDisponibles: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene las invitaciones pendientes para un usuario específico
     * 
     * Este método recupera todas las invitaciones en estado 'pendiente' que un usuario
     * ha recibido para unirse a diferentes grupos. Además, realiza una limpieza previa
     * actualizando automáticamente el estado de las invitaciones para grupos a los que
     * el usuario ya pertenece.
     * 
     * La información devuelta incluye detalles del grupo, fecha de la invitación y
     * nombre del usuario que envió la invitación.
     * 
     * @param int $usuario_id ID del usuario para el que se buscan invitaciones pendientes
     * @return array Array asociativo con los datos de las invitaciones pendientes
     */
    public function obtenerInvitacionesPendientes($usuario_id) {
        /**
         * Limpieza de invitaciones obsoletas
         * 
         * Se actualizan automáticamente las invitaciones pendientes para grupos
         * a los que el usuario ya pertenece, cambiando su estado a 'aceptada'.
         * Esto evita mostrar invitaciones innecesarias y mantiene la consistencia
         * de los datos.
         */
        $query_check = "UPDATE invitaciones_grupo i
                      SET i.estado = 'aceptada'
                      WHERE i.usuario_invitado_id = :usuario_id 
                      AND i.estado = 'pendiente'
                      AND EXISTS (
                          SELECT 1 FROM usuario_grupo ug 
                          WHERE ug.usuario_id = i.usuario_invitado_id 
                          AND ug.grupo_id = i.grupo_id
                      )";
        $stmt_check = $this->conn->prepare($query_check);
        $stmt_check->bindParam(':usuario_id', $usuario_id);
        $stmt_check->execute();
        
        /**
         * Obtención de invitaciones pendientes
         * 
         * Se recuperan todas las invitaciones pendientes para el usuario, incluyendo:
         * - Datos básicos de la invitación (ID, fecha)
         * - Información del grupo (ID, nombre, descripción)
         * - Nombre del usuario que envió la invitación
         * 
         * Los resultados se ordenan por fecha de invitación, mostrando primero
         * las invitaciones más recientes
         */
        $query = "SELECT i.id, i.fecha_invitacion as fecha_invitacion, 
                        g.id as grupo_id, g.nombre as nombre_grupo, g.descripcion as descripcion_grupo,
                        u.nombre_completo as nombre_invitador
                 FROM invitaciones_grupo i
                 JOIN " . $this->table . " g ON i.grupo_id = g.id
                 JOIN usuarios u ON i.usuario_invitador_id = u.id
                 WHERE i.usuario_invitado_id = :usuario_id AND i.estado = 'pendiente'
                 ORDER BY i.fecha_invitacion DESC";
                 
        /**
         * Ejecución de la consulta
         * 
         * Se prepara y ejecuta la consulta con el ID del usuario como parámetro
         * para obtener solo las invitaciones relevantes para ese usuario
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        
        /**
         * Registro de información de depuración
         * 
         * Se registran detalles sobre la consulta y sus resultados para facilitar
         * la depuración en caso de problemas
         */
        error_log("SQL invitaciones: " . $query);
        error_log("Usuario ID: " . $usuario_id);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Resultados: " . json_encode($result));
        
        /**
         * Devolución de resultados
         * 
         * Se retorna un array con todas las invitaciones pendientes encontradas,
         * o un array vacío si no hay ninguna invitación pendiente
         */
        return $result;
    }
    
    /**
     * Obtiene todos los grupos donde un usuario tiene rol de administrador
     * 
     * Este método recupera la lista de grupos activos donde el usuario especificado
     * tiene privilegios de administrador (es_administrador = 1). Estos son los grupos
     * donde el usuario puede realizar acciones administrativas como:
     * - Aprobar o rechazar solicitudes de unión
     * - Invitar a otros usuarios
     * - Modificar la información del grupo
     * - Gestionar miembros (promover a administradores, eliminar miembros)
     * 
     * Los resultados se ordenan alfabéticamente por nombre del grupo para facilitar
     * su visualización en interfaces de usuario.
     * 
     * @param int $usuario_id ID del usuario para el que se buscan grupos administrados
     * @return array Array asociativo con los datos de los grupos administrados
     */
    public function obtenerGruposAdministrados($usuario_id) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se obtienen todos los grupos activos donde el usuario tiene el flag
         * es_administrador = 1 en la tabla usuario_grupo, lo que indica que
         * tiene privilegios administrativos en esos grupos
         */
        $query = "SELECT g.* FROM " . $this->table . " g 
                 JOIN usuario_grupo ug ON g.id = ug.grupo_id
                 WHERE ug.usuario_id = :usuario_id AND ug.es_administrador = 1 AND g.activo = 1
                 ORDER BY g.nombre ASC";
                 
        /**
         * Ejecución de la consulta
         * 
         * Se prepara y ejecuta la consulta con el ID del usuario como parámetro
         * para obtener solo los grupos donde este usuario es administrador
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        
        /**
         * Devolución de resultados
         * 
         * Se retorna un array con todos los grupos administrados encontrados,
         * o un array vacío si el usuario no administra ningún grupo
         */
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Obtiene las solicitudes pendientes de usuarios que quieren unirse al grupo
     * 
     * Este método recupera todas las solicitudes en estado 'pendiente' de usuarios
     * que han solicitado unirse al grupo actual. Incluye información básica del usuario
     * solicitante como su nombre completo y correo electrónico, así como la fecha
     * en que se realizó la solicitud.
     * 
     * Los administradores del grupo pueden usar esta información para decidir
     * si aprueban o rechazan las solicitudes de membresía.
     * 
     * @return array Array asociativo con los datos de las solicitudes pendientes
     */
    public function obtenerSolicitudesPendientes() {
        /**
         * Validación de precondiciones
         * 
         * Se verifica que el objeto tenga un ID de grupo válido antes de
         * intentar obtener las solicitudes pendientes
         */
        if (!isset($this->id)) {
            return [];
        }
        
        /**
         * Construcción de la consulta SQL
         * 
         * Se seleccionan los datos relevantes de las solicitudes pendientes:
         * - ID de la solicitud (para poder aprobarla/rechazarla)
         * - ID del usuario solicitante
         * - Nombre completo y email del usuario (para identificarlo)
         * - Fecha de la solicitud (para ordenar cronológicamente)
         */
        $query = "SELECT s.id as solicitud_id, s.usuario_id, u.nombre_completo, u.email, s.fecha_solicitud
                 FROM solicitudes_grupo s
                 JOIN usuarios u ON s.usuario_id = u.id
                 WHERE s.grupo_id = :grupo_id AND s.estado = 'pendiente'
                 ORDER BY s.fecha_solicitud DESC";
                 
        /**
         * Ejecución de la consulta
         * 
         * Se prepara y ejecuta la consulta con el ID del grupo actual
         * como parámetro para obtener solo las solicitudes relevantes
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':grupo_id', $this->id);
        $stmt->execute();
        
        /**
         * Devolución de resultados
         * 
         * Se retorna un array con todas las solicitudes pendientes encontradas,
         * o un array vacío si no hay ninguna solicitud pendiente
         */
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Procesa la solicitud de un usuario para unirse a un grupo
     * 
     * Este método maneja el proceso de solicitud para unirse a un grupo, con
     * diferentes comportamientos según si el grupo es público o privado:
     * - Para grupos públicos: el usuario se une automáticamente sin aprobación
     * - Para grupos privados: se crea una solicitud pendiente que debe ser
     *   aprobada por un administrador del grupo
     * 
     * Además, para grupos privados, se notifica a todos los administradores
     * sobre la nueva solicitud pendiente.
     * 
     * @param int $usuario_id ID del usuario que solicita unirse al grupo
     * @return array Array asociativo con el resultado de la operación (success y message)
     */
    public function solicitarUnirse($usuario_id) {
        try {
            /**
             * Verificación de membresía actual
             * 
             * Se comprueba si el usuario ya es miembro del grupo para evitar
             * duplicidades y operaciones innecesarias
             */
            if ($this->esMiembro($usuario_id)) {
                return ['success' => false, 'message' => 'Ya eres miembro de este grupo'];
            }
            
            /**
             * Verificación de solicitudes existentes
             * 
             * Se comprueba si el usuario ya tiene una solicitud pendiente
             * para evitar solicitudes duplicadas
             */
            $query = "SELECT * FROM solicitudes_grupo 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND estado = 'pendiente'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Ya tienes una solicitud pendiente para este grupo'];
            }
            
            /**
             * Procesamiento diferenciado según visibilidad del grupo
             * 
             * El comportamiento varía dependiendo de si el grupo es público o privado
             */
            if ($this->esPublico()) {
                /**
                 * Unión directa para grupos públicos
                 * 
                 * Si el grupo es público, el usuario se une inmediatamente
                 * sin necesidad de aprobación por parte de los administradores
                 */
                $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id) 
                        VALUES (:usuario_id, :grupo_id)";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $this->id);
                
                if ($stmt->execute()) {
                    return ['success' => true, 'message' => 'Te has unido al grupo correctamente'];
                }
            } else {
                /**
                 * Creación de solicitud pendiente para grupos privados
                 * 
                 * Si el grupo es privado, se crea una solicitud que deberá
                 * ser aprobada por un administrador del grupo
                 */
                $query = "INSERT INTO solicitudes_grupo (usuario_id, grupo_id, estado) 
                        VALUES (:usuario_id, :grupo_id, 'pendiente')";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $this->id);
                
                if ($stmt->execute()) {
                    // Obtener el ID de la solicitud recién creada
                    $solicitud_id = $this->conn->lastInsertId();
                    
                    /**
                     * Notificación a administradores
                     * 
                     * Se notifica a todos los administradores del grupo sobre
                     * la nueva solicitud pendiente para que puedan revisarla
                     */
                    
                    // Obtener la lista de administradores del grupo
                    $query = "SELECT u.id FROM usuarios u
                            JOIN usuario_grupo ug ON u.id = ug.usuario_id
                            WHERE ug.grupo_id = :grupo_id AND ug.es_administrador = 1";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':grupo_id', $this->id);
                    $stmt->execute();
                    $administradores = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Obtener información del usuario solicitante para la notificación
                    $query = "SELECT nombre_completo FROM usuarios WHERE id = :usuario_id";
                    $stmt = $this->conn->prepare($query);
                    $stmt->bindParam(':usuario_id', $usuario_id);
                    $stmt->execute();
                    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    /**
                     * Creación de notificaciones individuales
                     * 
                     * Se crea una notificación para cada administrador del grupo
                     * con información sobre quién solicita unirse
                     */
                    require_once __DIR__ . '/Notificacion.php';
                    $notificacion = new Notificacion($this->conn);
                    
                    foreach ($administradores as $admin) {
                        $notificacion->usuario_id = $admin['id'];
                        $notificacion->tipo = 'solicitud_grupo';
                        $notificacion->referencia_id = $solicitud_id;
                        $notificacion->mensaje = $usuario['nombre_completo'] . ' ha solicitado unirse al grupo "' . $this->nombre . '"';
                        $notificacion->crear();
                    }
                    
                    return ['success' => true, 'message' => 'Solicitud enviada correctamente'];
                }
            }
            
            /**
             * Manejo de error genérico
             * 
             * Si ninguna de las operaciones anteriores tuvo éxito,
             * se devuelve un mensaje de error genérico
             */
            return ['success' => false, 'message' => 'Error al procesar la solicitud'];
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * un mensaje genérico al usuario para no exponer detalles técnicos
             */
            error_log("Error al solicitar unirse al grupo: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar la solicitud'];
        }
    }
    
    /**
     * Invita a un usuario a unirse al grupo
     * 
     * Este método permite a un administrador del grupo enviar una invitación
     * a un usuario para que se una al grupo. El proceso incluye:
     * 1. Verificación de permisos del invitador (debe ser administrador)
     * 2. Comprobación de que el usuario invitado no sea ya miembro del grupo
     * 3. Verificación de que no exista una invitación pendiente para el mismo usuario
     * 4. Creación de la invitación en la base de datos
     * 5. Generación de una notificación para el usuario invitado
     * 
     * @param int $usuario_id ID del usuario que se desea invitar al grupo
     * @param int $invitador_id ID del usuario que está enviando la invitación
     * @return array Arreglo asociativo con el resultado de la operación ('success' y 'message')
     */
    public function invitarUsuario($usuario_id, $invitador_id) {
        try {
            /**
             * Verificación de permisos
             * 
             * Se comprueba que el usuario que intenta enviar la invitación
             * tenga permisos de administrador en el grupo
             */
            if (!$this->esAdministrador($invitador_id)) {
                return ['success' => false, 'message' => 'No tienes permisos para invitar usuarios a este grupo'];
            }
            
            /**
             * Verificación de membresía actual
             * 
             * Se comprueba que el usuario invitado no sea ya miembro del grupo,
             * lo que haría innecesaria la invitación
             */
            if ($this->esMiembro($usuario_id)) {
                return ['success' => false, 'message' => 'El usuario ya es miembro de este grupo'];
            }
            
            /**
             * Verificación de invitaciones existentes
             * 
             * Se comprueba que no exista ya una invitación pendiente para el mismo usuario,
             * evitando duplicidades y posibles confusiones
             */
            $query = "SELECT * FROM invitaciones_grupo 
                    WHERE usuario_invitado_id = :usuario_id AND grupo_id = :grupo_id AND estado = 'pendiente'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Ya existe una invitación pendiente para este usuario'];
            }
            
            /**
             * Obtención de datos del invitador
             * 
             * Se recupera el nombre completo del usuario que envía la invitación
             * para incluirlo en la notificación que recibirá el invitado
             */
            $query_invitador = "SELECT nombre_completo FROM usuarios WHERE id = :invitador_id";
            $stmt_invitador = $this->conn->prepare($query_invitador);
            $stmt_invitador->bindParam(':invitador_id', $invitador_id);
            $stmt_invitador->execute();
            $invitador = $stmt_invitador->fetch(PDO::FETCH_ASSOC);
            
            /**
             * Creación de la invitación
             * 
             * Se inserta un nuevo registro en la tabla invitaciones_grupo
             * con estado 'pendiente' hasta que el usuario la acepte o rechace
             */
            $query = "INSERT INTO invitaciones_grupo (grupo_id, usuario_invitado_id, usuario_invitador_id, estado) 
                    VALUES (:grupo_id, :usuario_id, :invitador_id, 'pendiente')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':invitador_id', $invitador_id);
            
            if ($stmt->execute()) {
                /**
                 * Creación de notificación
                 * 
                 * Si la invitación se crea correctamente, se genera una notificación
                 * para informar al usuario invitado sobre la invitación recibida
                 */
                $invitacion_id = $this->conn->lastInsertId();
                
                /**
                 * Carga del modelo de notificaciones
                 * 
                 * Se instancia el modelo Notificacion para crear la alerta
                 * que verá el usuario invitado
                 */
                require_once __DIR__ . '/Notificacion.php';
                $notificacion = new Notificacion($this->conn);
                $notificacion->usuario_id = $usuario_id;
                $notificacion->tipo = 'invitacion_grupo';
                $notificacion->referencia_id = $invitacion_id;
                $notificacion->mensaje = $invitador['nombre_completo'] . ' te ha invitado a unirte al grupo "' . $this->nombre . '"';
                $notificacion->crear();
                
                /**
                 * Devolución del resultado exitoso
                 * 
                 * Se informa que la invitación ha sido enviada correctamente
                 */
                return ['success' => true, 'message' => 'Invitación enviada correctamente'];
            } else {
                /**
                 * Manejo de error en la inserción
                 * 
                 * Si la consulta de inserción falla, se devuelve un mensaje de error
                 */
                return ['success' => false, 'message' => 'Error al enviar la invitación'];
            }
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra el error detallado en el log del sistema y se devuelve
             * un mensaje genérico al usuario para no exponer detalles técnicos
             */
            error_log("Error al invitar usuario: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar la invitación'];
        }
    }
    /**
     * Procesa la respuesta de un usuario a una invitación de grupo
     * 
     * Este método maneja el proceso completo cuando un usuario acepta o rechaza
     * una invitación para unirse a un grupo. El proceso incluye:
     * 1. Verificación de que la invitación exista y pertenezca al usuario
     * 2. Eliminación de la invitación de la base de datos (en ambos casos)
     * 3. Actualización del estado de la notificación relacionada
     * 4. Si la invitación es aceptada, añadir al usuario como miembro del grupo
     * 5. Creación de una notificación para el invitador informando de la respuesta
     * 
     * @param int $invitacion_id ID de la invitación a responder
     * @param int $usuario_id ID del usuario que responde a la invitación
     * @param boolean $aceptar True si el usuario acepta la invitación, False si la rechaza
     * @return array Arreglo asociativo con el resultado de la operación ('success' y 'message')
     */
    public function responderInvitacion($invitacion_id, $usuario_id, $aceptar = true) {
        try {
            /**
             * Verificación de la invitación
             * 
             * Se comprueba que la invitación exista, pertenezca al usuario correcto
             * y esté en estado pendiente. Además, se obtienen datos adicionales
             * como el nombre del grupo y del invitador para usar en notificaciones.
             */
            $query = "SELECT i.*, g.nombre as nombre_grupo, u.nombre_completo as nombre_invitador 
                    FROM invitaciones_grupo i 
                    JOIN " . $this->table . " g ON i.grupo_id = g.id 
                    JOIN usuarios u ON i.usuario_invitador_id = u.id 
                    WHERE i.id = :invitacion_id AND i.usuario_invitado_id = :usuario_id AND i.estado = 'pendiente'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':invitacion_id', $invitacion_id);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            /**
             * Validación de resultados
             * 
             * Si no se encuentra la invitación o ya ha sido procesada,
             * se devuelve un mensaje de error apropiado
             */
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'La invitación no existe o ya ha sido procesada'];
            }
            
            /**
             * Obtención de datos de la invitación
             * 
             * Se recuperan todos los datos de la invitación para su procesamiento
             */
            $invitacion = $stmt->fetch(PDO::FETCH_ASSOC);
            
            /**
             * Eliminación de la invitación
             * 
             * En lugar de actualizar su estado, se elimina completamente la invitación
             * de la base de datos para mantener la tabla limpia
             */
            $query = "DELETE FROM invitaciones_grupo WHERE id = :invitacion_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':invitacion_id', $invitacion_id);
            $stmt->execute();
            
            /**
             * Registro de la acción
             * 
             * Se determina si la invitación fue aceptada o rechazada
             * y se registra la acción en el log del sistema
             */
            if ($aceptar) {
                $accion = 'aceptada';
            } else {
                $accion = 'rechazada';
            }
            error_log("Invitación ID {$invitacion_id} {$accion} y eliminada de la base de datos");
            
            /**
             * Actualización de notificaciones
             * 
             * Se carga el modelo de notificaciones y se marca como leída
             * la notificación original de la invitación
             */
            require_once __DIR__ . '/Notificacion.php';
            $notificacion = new Notificacion($this->conn);
            
            /**
             * Marcado de notificación como leída
             * 
             * Se actualiza la notificación relacionada con esta invitación
             * para marcarla como leída, ya que ha sido procesada
             */
            $query_notif = "UPDATE notificaciones 
                           SET leida = 1 
                           WHERE tipo = 'invitacion_grupo' AND referencia_id = :invitacion_id";
            $stmt_notif = $this->conn->prepare($query_notif);
            $stmt_notif->bindParam(':invitacion_id', $invitacion_id);
            $stmt_notif->execute();
            
            /**
             * Procesamiento según la respuesta (aceptar o rechazar)
             * 
             * Si la invitación fue aceptada, se añade al usuario como miembro del grupo
             * y se crea una notificación para el invitador
             */
            if ($aceptar) {
                /**
                 * Adición del usuario al grupo
                 * 
                 * Se inserta un nuevo registro en la tabla usuario_grupo
                 * o se actualiza la fecha de unión si ya existía un registro previo
                 */
                $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id) 
                        VALUES (:usuario_id, :grupo_id) 
                        ON DUPLICATE KEY UPDATE fecha_union = CURRENT_TIMESTAMP";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $invitacion['grupo_id']);
                $stmt->execute();
                
                /**
                 * Obtención de datos del usuario
                 * 
                 * Se recupera el nombre completo del usuario que responde a la invitación
                 * para incluirlo en la notificación al invitador
                 */
                $query_usuario = "SELECT nombre_completo FROM usuarios WHERE id = :usuario_id";
                $stmt_usuario = $this->conn->prepare($query_usuario);
                $stmt_usuario->bindParam(':usuario_id', $usuario_id);
                $stmt_usuario->execute();
                $usuario_data = $stmt_usuario->fetch(PDO::FETCH_ASSOC);
                $nombre_usuario = $usuario_data['nombre_completo'];
                
                /**
                 * Creación de notificación de aceptación
                 * 
                 * Se crea una notificación para informar al invitador
                 * que su invitación ha sido aceptada
                 */
                $notificacion->usuario_id = $invitacion['usuario_invitador_id'];
                $notificacion->tipo = 'invitacion_aceptada';
                $notificacion->referencia_id = $invitacion['grupo_id'];
                $notificacion->mensaje = $nombre_usuario . ' ha aceptado tu invitación al grupo "' . $invitacion['nombre_grupo'] . '"';
                $notificacion->crear();
                
                /**
                 * Registro de información para depuración
                 * 
                 * Se guardan detalles adicionales en el log del sistema
                 * para facilitar la depuración si fuera necesario
                 */
                error_log("Nombre del usuario: " . $nombre_usuario);
                error_log("Mensaje de notificación: " . $notificacion->mensaje);
                
                /**
                 * Devolución del resultado exitoso (aceptación)
                 * 
                 * Se informa al usuario que se ha unido al grupo correctamente
                 */
                return ['success' => true, 'message' => 'Te has unido al grupo "' . $invitacion['nombre_grupo'] . '" correctamente'];
            } else {
                /**
                 * Caso de rechazo de invitación
                 * 
                 * Si la invitación fue rechazada, solo se crea una notificación
                 * para el invitador sin añadir al usuario al grupo
                 */
                
                /**
                 * Obtención de datos del usuario (si no se han obtenido ya)
                 * 
                 * Se verifica si ya tenemos el nombre del usuario, y si no,
                 * se obtiene de la base de datos
                 */
                if (!isset($nombre_usuario)) {
                    $query_usuario = "SELECT nombre_completo FROM usuarios WHERE id = :usuario_id";
                    $stmt_usuario = $this->conn->prepare($query_usuario);
                    $stmt_usuario->bindParam(':usuario_id', $usuario_id);
                    $stmt_usuario->execute();
                    $usuario_data = $stmt_usuario->fetch(PDO::FETCH_ASSOC);
                    $nombre_usuario = $usuario_data['nombre_completo'];
                }
                
                /**
                 * Creación de notificación de rechazo
                 * 
                 * Se crea una notificación para informar al invitador
                 * que su invitación ha sido rechazada
                 */
                $notificacion->usuario_id = $invitacion['usuario_invitador_id'];
                $notificacion->tipo = 'invitacion_rechazada';
                $notificacion->referencia_id = $invitacion['grupo_id'];
                $notificacion->mensaje = $nombre_usuario . ' ha rechazado tu invitación al grupo "' . $invitacion['nombre_grupo'] . '"';
                $notificacion->crear();
                
                /**
                 * Registro de información para depuración
                 * 
                 * Se guardan detalles adicionales en el log del sistema
                 * para facilitar la depuración si fuera necesario
                 */
                error_log("Nombre del usuario: " . $nombre_usuario);
                error_log("Mensaje de notificación: " . $notificacion->mensaje);
                
                /**
                 * Devolución del resultado exitoso (rechazo)
                 * 
                 * Se informa al usuario que ha rechazado la invitación correctamente
                 */
                return ['success' => true, 'message' => 'Has rechazado la invitación al grupo "' . $invitacion['nombre_grupo'] . '"'];
            }
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra cualquier error en el log del sistema y se devuelve
             * un mensaje genérico al usuario para no exponer detalles técnicos
             */
            error_log("Error al responder invitación: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar la respuesta'];
        }
    }
    
    /**
     * Procesa la respuesta a una solicitud de unión a un grupo
     * 
     * Este método maneja el proceso cuando un administrador del grupo aprueba o rechaza
     * una solicitud de un usuario para unirse al grupo. El proceso incluye:
     * 1. Verificación de que la solicitud exista y esté pendiente
     * 2. Si se aprueba, añadir al usuario como miembro del grupo
     * 3. Eliminación de la solicitud de la base de datos (en ambos casos)
     * 4. Registro de la acción en el log del sistema
     * 
     * A diferencia del método responderInvitacion(), este método no crea notificaciones
     * para el usuario cuya solicitud se está procesando, aunque podría implementarse
     * esta funcionalidad en futuras versiones.
     * 
     * @param int $usuario_id ID del usuario que solicitó unirse al grupo
     * @param boolean $aprobar True si se aprueba la solicitud, False si se rechaza
     * @return array Arreglo asociativo con el resultado de la operación ('success' y 'message')
     */
    public function responderSolicitud($usuario_id, $aprobar = true) {
        try {
            /**
             * Verificación de la solicitud
             * 
             * Se comprueba que exista una solicitud pendiente del usuario
             * para unirse al grupo actual
             */
            $query = "SELECT * FROM solicitudes_grupo 
                    WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id AND estado = 'pendiente'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':grupo_id', $this->id);
            $stmt->execute();
            
            /**
             * Validación de resultados
             * 
             * Si no se encuentra la solicitud o ya ha sido procesada,
             * se devuelve un mensaje de error apropiado
             */
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'La solicitud no existe o ya ha sido procesada'];
            }
            
            /**
             * Obtención de datos de la solicitud
             * 
             * Se recupera el ID de la solicitud para registrarlo en el log
             * y para posibles referencias futuras
             */
            $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);
            $solicitud_id = $solicitud['id'];
            
            /**
             * Procesamiento según la respuesta (aprobar o rechazar)
             * 
             * Si la solicitud es aprobada, se añade al usuario como miembro del grupo
             * y luego se elimina la solicitud. Si es rechazada, solo se elimina.
             */
            if ($aprobar) {
                /**
                 * Aprobación de la solicitud
                 * 
                 * Se inserta un nuevo registro en la tabla usuario_grupo
                 * o se actualiza la fecha de unión si ya existía un registro previo
                 */
                $query = "INSERT INTO usuario_grupo (usuario_id, grupo_id) 
                        VALUES (:usuario_id, :grupo_id) 
                        ON DUPLICATE KEY UPDATE fecha_union = CURRENT_TIMESTAMP";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $this->id);
                
                if ($stmt->execute()) {
                    /**
                     * Eliminación de la solicitud
                     * 
                     * Una vez aprobada, se elimina la solicitud de la tabla solicitudes_grupo
                     * para mantener la base de datos limpia
                     */
                    $query_delete = "DELETE FROM solicitudes_grupo 
                                  WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                    $stmt_delete = $this->conn->prepare($query_delete);
                    $stmt_delete->bindParam(':usuario_id', $usuario_id);
                    $stmt_delete->bindParam(':grupo_id', $this->id);
                    $stmt_delete->execute();
                    
                    /**
                     * Registro de la acción
                     * 
                     * Se documenta la aprobación de la solicitud en el log del sistema
                     * para auditoría y depuración
                     */
                    error_log("Solicitud ID {$solicitud_id} aprobada y eliminada de la base de datos");
                    
                    /**
                     * Devolución del resultado exitoso (aprobación)
                     * 
                     * Se informa que la solicitud ha sido aprobada correctamente
                     */
                    return ['success' => true, 'message' => 'Solicitud aprobada correctamente'];
                }
            } else {
                /**
                 * Rechazo de la solicitud
                 * 
                 * Si la solicitud es rechazada, simplemente se elimina
                 * de la tabla solicitudes_grupo sin añadir al usuario al grupo
                 */
                $query = "DELETE FROM solicitudes_grupo 
                        WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $this->id);
                
                if ($stmt->execute()) {
                    /**
                     * Registro de la acción
                     * 
                     * Se documenta el rechazo de la solicitud en el log del sistema
                     * para auditoría y depuración
                     */
                    error_log("Solicitud ID {$solicitud_id} rechazada y eliminada de la base de datos");
                    
                    /**
                     * Devolución del resultado exitoso (rechazo)
                     * 
                     * Se informa que la solicitud ha sido rechazada correctamente
                     */
                    return ['success' => true, 'message' => 'Solicitud rechazada correctamente'];
                }
            }
            
            /**
             * Manejo de error genérico
             * 
             * Si ninguna de las operaciones anteriores tuvo éxito,
             * se devuelve un mensaje de error genérico
             */
            return ['success' => false, 'message' => 'Error al procesar la solicitud'];
            
        } catch (PDOException $e) {
            /**
             * Manejo de excepciones de la base de datos
             * 
             * Se registra cualquier error en el log del sistema y se devuelve
             * un mensaje genérico al usuario para no exponer detalles técnicos
             */
            error_log("Error al responder a la solicitud: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar la solicitud'];
        }
    }
}
?>
