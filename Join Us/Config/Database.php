<?php
class Database {
    // Propiedades de la conexión
    private $host = 'localhost';
    private $db_name = 'join_us';
    private $username = 'root';
    private $password = 'root';
    private $conn;

    // Método para conectar a la base de datos
    public function connect() {
        $this->conn = null;

        try {
            // Primero intentamos conectar sin seleccionar una base de datos
            $dsn = "mysql:host=$this->host;charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Verificar si la base de datos existe
            $stmt = $this->conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$this->db_name'");
            
            if ($stmt->rowCount() == 0) {
                // La base de datos no existe, la creamos
                $this->createDatabase();
            } else {
                // La base de datos existe, la seleccionamos
                $this->conn->exec("USE `$this->db_name`");
            }
            
        } catch(PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }

        return $this->conn;
    }

    // Método para crear la base de datos y las tablas
    private function createDatabase() {
        try {
            // Primero creamos la base de datos
            $this->conn->exec("CREATE DATABASE IF NOT EXISTS `$this->db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->conn->exec("USE `$this->db_name`");
            
            // Ahora creamos las tablas
            $sql = file_get_contents(__DIR__ . '/../Database/join_us.sql');
            
            // Dividir el script en consultas individuales
            $queries = explode(';', $sql);
            
            // Ejecutar cada consulta
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    $this->conn->exec($query);
                }
            }
            
            error_log("Base de datos y tablas creadas exitosamente.");
        } catch(PDOException $e) {
            echo "Error al crear la base de datos: " . $e->getMessage();
        }
    }
}
