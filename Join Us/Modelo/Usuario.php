<?php
/**
 * Modelo Usuario - Join Us
 *
 * Este archivo implementa la clase Usuario que gestiona todas las operaciones
 * relacionadas con los usuarios en la aplicación. Permite registrar nuevos usuarios,
 * autenticar credenciales, actualizar perfiles, cambiar contraseñas y consultar información.
 *
 * La tabla 'usuarios' almacena la información de cada usuario:
 * - id: identificador único del usuario
 * - nombre_completo: nombre completo del usuario
 * - email: dirección de correo electrónico (única, usada para iniciar sesión)
 * - telefono: número de teléfono del usuario (único)
 * - password: contraseña del usuario, almacenada de forma segura (hash)
 * - fecha_registro: fecha y hora en que el usuario se registró
 * - ultimo_acceso: última fecha y hora en que el usuario inició sesión
 * - activo: indica si el usuario está activo (1) o inactivo (0)
 */

/**
 * Clase Usuario
 * 
 * Esta clase gestiona todas las operaciones relacionadas con los usuarios en la aplicación Join Us.
 * Proporciona métodos para el registro, autenticación, actualización de perfil y gestión de usuarios,
 * así como funcionalidades para verificar credenciales y obtener información de usuarios.
 * 
 * La clase interactúa directamente con la tabla 'usuarios' en la base de datos y maneja
 * operaciones como el hash seguro de contraseñas y la validación de datos de usuario.
 */
class Usuario {
    /**
     * Propiedades de la base de datos
     */
    private $conn;         // Conexión a la base de datos
    private $table = 'usuarios';  // Nombre de la tabla en la base de datos

    /**
     * Propiedades del objeto que representan los campos de la tabla usuarios
     */
    public $id;              // Identificador único del usuario
    public $nombre_completo; // Nombre completo del usuario
    public $email;           // Correo electrónico (usado como identificador para login)
    public $telefono;        // Número de teléfono del usuario
    public $password;        // Contraseña del usuario (almacenada con hash)
    public $fecha_registro;  // Fecha en que el usuario se registró en la plataforma
    public $ultimo_acceso;   // Última vez que el usuario inició sesión
    public $activo;          // Estado del usuario (1=activo, 0=inactivo)

    /**
     * Constructor de la clase
     * 
     * @param PDO $db Conexión a la base de datos
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Registra un nuevo usuario en la base de datos
     * 
     * Este método crea un nuevo registro de usuario en la tabla 'usuarios' con los datos
     * proporcionados en las propiedades del objeto. Antes de insertar los datos, se realiza
     * un hash seguro de la contraseña utilizando el algoritmo predeterminado de PHP.
     * 
     * Los campos obligatorios para el registro son:
     * - nombre_completo: Nombre completo del usuario
     * - email: Correo electrónico (debe ser único en la base de datos)
     * - telefono: Número de teléfono (debe ser único en la base de datos)
     * - password: Contraseña en texto plano (será hasheada antes de almacenarla)
     * 
     * El campo 'activo' se establece automáticamente a 1 (activo) si no se especifica.
     * Los campos 'fecha_registro' y 'ultimo_acceso' son establecidos automáticamente por la base de datos.
     * 
     * @return boolean True si el registro fue exitoso, False en caso contrario
     */
    public function registrar() {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara la consulta INSERT para añadir un nuevo usuario
         * con los campos básicos necesarios
         */
        $query = "INSERT INTO " . $this->table . " 
                SET nombre_completo = :nombre_completo, 
                    email = :email, 
                    telefono = :telefono, 
                    password = :password, 
                    activo = :activo";

        /**
         * Preparación de la sentencia SQL
         */
        $stmt = $this->conn->prepare($query);

        /**
         * Hash seguro de la contraseña
         * 
         * Se utiliza la función password_hash con el algoritmo predeterminado
         * para generar un hash seguro de la contraseña del usuario
         */
        $this->password = password_hash($this->password, PASSWORD_DEFAULT);
        
        /**
         * Establecimiento del estado activo
         * 
         * Si no se especifica un valor para 'activo', se establece a 1 (activo)
         * por defecto para que el usuario pueda iniciar sesión inmediatamente
         */
        if (isset($this->activo)) {
            $this->activo = $this->activo;
        } else {
            $this->activo = 1;
        }

        /**
         * Vinculación de parámetros
         * 
         * Se vinculan los valores a los parámetros de la consulta
         * para prevenir inyección SQL
         */
        $stmt->bindParam(':nombre_completo', $this->nombre_completo);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':telefono', $this->telefono);
        $stmt->bindParam(':password', $this->password);
        $stmt->bindParam(':activo', $this->activo);

        /**
         * Ejecución de la consulta y manejo del resultado
         * 
         * Si la inserción es exitosa, se obtiene el ID generado y se devuelve true
         */
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        
        /**
         * Si la ejecución falla, se devuelve false
         */
        return false;
    }

    /**
     * Obtiene la lista de usuarios que no son miembros de un grupo específico
     * 
     * Este método recupera todos los usuarios activos que no pertenecen a un grupo determinado,
     * excluyendo al usuario actual de la sesión. Es útil para mostrar posibles usuarios
     * que pueden ser invitados a unirse al grupo.
     * 
     * La consulta utiliza una subconsulta para identificar a los usuarios que ya son miembros
     * del grupo (a través de la tabla usuario_grupo) y los excluye de los resultados.
     * 
     * Los resultados se ordenan alfabéticamente por nombre completo para facilitar
     * la navegación en la interfaz de usuario.
     * 
     * @param int $grupo_id ID del grupo para el cual se buscan usuarios no miembros
     * @return array Array asociativo con los datos de los usuarios no miembros
     */
    public function obtenerUsuariosNoMiembros($grupo_id) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta SELECT con las siguientes condiciones:
         * 1. Solo usuarios activos (activo = 1)
         * 2. Que no estén en la tabla usuario_grupo para el grupo especificado
         * 3. Que no sean el usuario actual de la sesión
         * 4. Ordenados alfabéticamente por nombre_completo
         */
        $query = "SELECT u.* FROM " . $this->table . " u 
                 WHERE u.activo = 1 
                 AND u.id NOT IN (
                     SELECT usuario_id FROM usuario_grupo 
                     WHERE grupo_id = :grupo_id
                 )
                 AND u.id != :usuario_actual
                 ORDER BY u.nombre_completo ASC";
                 
        /**
         * Preparación y ejecución de la consulta
         * 
         * Se prepara la consulta con los parámetros adecuados y se ejecuta
         * para obtener la lista de usuarios no miembros
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':grupo_id', $grupo_id);
        $stmt->bindParam(':usuario_actual', $_SESSION['usuario']['id']);
        $stmt->execute();
        
        /**
         * Devolución de resultados
         * 
         * Se retorna un array con todos los usuarios encontrados
         */
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Verifica las credenciales de un usuario para el inicio de sesión
     * 
     * Este método comprueba si las credenciales proporcionadas (email y contraseña)
     * corresponden a un usuario válido y activo en la base de datos. Si las credenciales
     * son correctas, actualiza la fecha de último acceso del usuario y carga sus datos
     * en las propiedades del objeto para su uso posterior.
     * 
     * El proceso de verificación incluye:
     * 1. Buscar un usuario activo con el email proporcionado
     * 2. Verificar la contraseña utilizando password_verify() para comparar con el hash almacenado
     * 3. Si es exitoso, actualizar la fecha de último acceso y cargar los datos del usuario
     * 
     * @param string $email Email del usuario que intenta iniciar sesión
     * @param string $password Contraseña en texto plano proporcionada por el usuario
     * @return boolean True si las credenciales son válidas, False en caso contrario
     */
    public function verificarCredenciales($email, $password) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se busca un usuario con el email proporcionado que esté activo (activo = 1)
         */
        $query = "SELECT * FROM " . $this->table . " WHERE email = :email AND activo = 1";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        /**
         * Verificación de credenciales
         * 
         * Se comprueba si se encontró un usuario y si la contraseña proporcionada
         * coincide con el hash almacenado en la base de datos
         */
        if ($row && password_verify($password, $row['password'])) {
            /**
             * Actualización de la fecha de último acceso
             * 
             * Se registra el momento actual como último acceso del usuario
             */
            $this->actualizarUltimoAcceso($row['id']);
            
            /**
             * Carga de datos del usuario en el objeto
             * 
             * Se asignan todas las propiedades del usuario a partir de los datos
             * obtenidos de la base de datos para su uso posterior en la aplicación
             */
            $this->id = $row['id'];
            $this->nombre_completo = $row['nombre_completo'];
            $this->email = $row['email'];
            $this->telefono = $row['telefono'];
            $this->fecha_registro = $row['fecha_registro'];
            $this->ultimo_acceso = $row['ultimo_acceso'];
            $this->activo = $row['activo'];
            
            /**
             * Devolución de resultado exitoso
             */
            return true;
        }
        
        /**
         * Si las credenciales no son válidas, se devuelve false
         */
        return false;
    }

    /**
     * Actualiza la fecha y hora del último acceso de un usuario
     * 
     * Este método privado actualiza el campo 'ultimo_acceso' de un usuario
     * con la fecha y hora actuales. Se utiliza principalmente cuando un usuario
     * inicia sesión correctamente, para mantener un registro de actividad.
     * 
     * La actualización se realiza utilizando la función NOW() de MySQL para
     * obtener la fecha y hora actuales del servidor de base de datos.
     * 
     * @param int $id ID del usuario cuyo último acceso se va a actualizar
     * @return boolean True si la actualización fue exitosa, False en caso contrario
     */
    private function actualizarUltimoAcceso($id) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta UPDATE para establecer el campo ultimo_acceso
         * con la fecha y hora actuales (NOW()) para el usuario especificado
         */
        $query = "UPDATE " . $this->table . " SET ultimo_acceso = NOW() WHERE id = :id";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        /**
         * Devolución del resultado de la operación
         */
        return $stmt->execute();
    }

    /**
     * Verifica si un email ya está registrado en la base de datos
     * 
     * Este método comprueba si el email proporcionado ya está siendo utilizado
     * por otro usuario en el sistema. Es útil para validar formularios de registro
     * y evitar duplicados en la base de datos, ya que el email debe ser único.
     * 
     * @param string $email Email a verificar
     * @return boolean True si el email ya existe, False en caso contrario
     */
    public function emailExiste($email) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se busca si existe algún usuario con el email proporcionado
         */
        $query = "SELECT id FROM " . $this->table . " WHERE email = :email";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        /**
         * Verificación del resultado
         * 
         * Se comprueba si se encontró algún usuario con el email proporcionado
         */
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($resultado) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Verifica si un número de teléfono ya está registrado en la base de datos
     * 
     * Este método comprueba si el número de teléfono proporcionado ya está siendo
     * utilizado por otro usuario en el sistema. Es útil para validar formularios de
     * registro y evitar duplicados en la base de datos, ya que el teléfono debe ser único.
     * 
     * @param string $telefono Número de teléfono a verificar
     * @return boolean True si el teléfono ya existe, False en caso contrario
     */
    public function telefonoExiste($telefono) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se busca si existe algún usuario con el teléfono proporcionado
         */
        $query = "SELECT id FROM " . $this->table . " WHERE telefono = :telefono";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->execute();
        
        /**
         * Verificación del resultado
         * 
         * Se comprueba si se encontró algún usuario con el teléfono proporcionado
         */
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($resultado) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Obtiene los datos de un usuario por su ID
     * 
     * Este método recupera toda la información de un usuario específico a partir de su ID
     * y carga los datos en las propiedades del objeto para su uso posterior. Es útil
     * para obtener información detallada de un usuario en operaciones como mostrar
     * perfiles, verificar permisos o actualizar datos.
     * 
     * @param int $id ID del usuario a obtener
     * @return boolean True si el usuario fue encontrado, False en caso contrario
     */
    public function obtenerPorId($id) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta SELECT para obtener todos los datos del usuario
         * con el ID especificado
         */
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        /**
         * Obtención y procesamiento del resultado
         */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        /**
         * Si se encuentra el usuario, se cargan sus datos en las propiedades del objeto
         */
        if ($row) {
            $this->id = $row['id'];
            $this->nombre_completo = $row['nombre_completo'];
            $this->email = $row['email'];
            $this->telefono = $row['telefono'];
            $this->fecha_registro = $row['fecha_registro'];
            $this->ultimo_acceso = $row['ultimo_acceso'];
            $this->activo = $row['activo'];
            return true;
        }
        
        /**
         * Si no se encuentra el usuario, se devuelve false
         */
        return false;
    }

    /**
     * Actualiza la información del perfil de un usuario
     * 
     * Este método modifica los datos básicos del perfil de un usuario en la base de datos.
     * Actualmente permite actualizar el nombre completo y el número de teléfono, manteniendo
     * el resto de la información sin cambios. Es útil para permitir a los usuarios
     * mantener su información personal actualizada.
     * 
     * Para utilizar este método, primero deben establecerse las propiedades del objeto
     * con los nuevos valores (nombre_completo, telefono) y el ID del usuario a actualizar.
     * 
     * @return boolean True si la actualización fue exitosa, False en caso contrario
     */
    public function actualizarPerfil() {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta UPDATE para modificar los campos nombre_completo
         * y telefono del usuario con el ID especificado
         */
        $query = "UPDATE " . $this->table . " 
                SET nombre_completo = :nombre_completo, 
                    telefono = :telefono 
                WHERE id = :id";

        /**
         * Preparación de la sentencia SQL
         */
        $stmt = $this->conn->prepare($query);
        
        /**
         * Vinculación de parámetros
         * 
         * Se vinculan los valores actuales de las propiedades del objeto
         * a los parámetros de la consulta
         */
        $stmt->bindParam(':nombre_completo', $this->nombre_completo);
        $stmt->bindParam(':telefono', $this->telefono);
        $stmt->bindParam(':id', $this->id);

        /**
         * Ejecución de la consulta y devolución del resultado
         */
        return $stmt->execute();
    }

    /**
     * Cambia la contraseña de un usuario
     * 
     * Este método actualiza la contraseña de un usuario en la base de datos.
     * Antes de almacenar la nueva contraseña, se genera un hash seguro utilizando
     * la función password_hash con el algoritmo predeterminado de PHP.
     * 
     * Para utilizar este método, debe estar establecida la propiedad $id del objeto
     * con el ID del usuario cuya contraseña se va a cambiar.
     * 
     * @param string $nueva_password Nueva contraseña en texto plano
     * @return boolean True si el cambio fue exitoso, False en caso contrario
     */
    public function cambiarPassword($nueva_password) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta UPDATE para modificar el campo password
         * del usuario con el ID especificado
         */
        $query = "UPDATE " . $this->table . " 
                SET password = :password 
                WHERE id = :id";

        /**
         * Preparación de la sentencia SQL
         */
        $stmt = $this->conn->prepare($query);
        
        /**
         * Hash seguro de la nueva contraseña
         * 
         * Se utiliza la función password_hash con el algoritmo predeterminado
         * para generar un hash seguro de la nueva contraseña
         */
        $hashed_password = password_hash($nueva_password, PASSWORD_DEFAULT);
        
        /**
         * Vinculación de parámetros
         * 
         * Se vinculan el hash de la contraseña y el ID del usuario
         * a los parámetros de la consulta
         */
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':id', $this->id);

        /**
         * Ejecución de la consulta y devolución del resultado
         */
        return $stmt->execute();
    }

    /**
     * Verifica si una contraseña coincide con la almacenada para el usuario
     * 
     * Este método comprueba si la contraseña proporcionada en texto plano coincide
     * con el hash almacenado en la base de datos para el usuario actual. Es útil
     * para validar la contraseña actual antes de permitir cambios en el perfil
     * o en la propia contraseña.
     * 
     * Para utilizar este método, debe estar establecida la propiedad $id del objeto
     * con el ID del usuario cuya contraseña se va a verificar.
     * 
     * @param string $password Contraseña en texto plano a verificar
     * @return boolean True si la contraseña coincide, False en caso contrario
     */
    public function verificarPassword($password) {
        /**
         * Construcción de la consulta SQL
         * 
         * Se prepara una consulta SELECT para obtener el hash de la contraseña
         * del usuario con el ID especificado
         */
        $query = "SELECT password FROM " . $this->table . " WHERE id = :id";
        
        /**
         * Preparación y ejecución de la consulta
         */
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();
        
        /**
         * Obtención del resultado y verificación de la contraseña
         * 
         * Se obtiene el hash almacenado y se compara con la contraseña proporcionada
         * utilizando la función password_verify
         */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        /**
         * Devolución del resultado de la verificación
         */
        return $row && password_verify($password, $row['password']);
    }
}
