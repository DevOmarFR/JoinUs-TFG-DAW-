<?php
/**
 * Vista de Detalle de Grupo - Join Us
 *
 * Este archivo combina la lógica de controlador y la presentación para mostrar
 * los detalles de un grupo específico, incluyendo:
 * - Información general del grupo (nombre, descripción, tipo)
 * - Lista de miembros y sus roles
 * - Eventos asociados al grupo
 * - Solicitudes pendientes (para administradores)
 * - Opciones de administración según el rol del usuario
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden ver detalles de grupos
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Validación del parámetro de ID de grupo
 * 
 * Se verifica que se haya proporcionado un ID de grupo válido
 * en la URL mediante el parámetro GET 'id'
 */
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Guardar mensaje de error en la sesión para mostrarlo en la vista
    $_SESSION['mensaje'] = "Se requiere un ID de grupo válido.";
    $_SESSION['mensaje_tipo'] = "danger"; // Tipo de alerta Bootstrap
    
    // Redireccionar a la página principal
    header('Location: index.php?page=principal');
    exit();
}

// Conversión explícita a entero para prevenir inyección SQL
$grupo_id = (int)$_GET['id'];

/**
 * Configuración de la página
 */
// Establecer el título de la página para el <title> del HTML
$titulo_pagina = "Detalle de Grupo - Join Us";

/**
 * Configuración de rutas para incluir componentes comunes
 * 
 * Este bloque determina la ruta correcta para los archivos de cabecera y pie de página
 * según el entorno de ejecución (desarrollo o producción)
 */
$include_path = '';
if (strpos($_SERVER['REQUEST_URI'], '/TFG/Join%20Us/') !== false || 
    strpos($_SERVER['REQUEST_URI'], '/TFG/Join Us/') !== false) {
    // Entorno de desarrollo local (XAMPP)
    $include_path = 'Vista/includes/';
} else {
    // Entorno de producción
    $include_path = 'includes/';
}

/**
 * Obtención de datos del grupo
 * 
 * Se recupera la información completa del grupo, sus miembros,
 * eventos y solicitudes pendientes para mostrarlos en la vista
 */
try {
    // Cargar las dependencias necesarias para acceder a la base de datos
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    // Establecer conexión con la base de datos
    $database = new Database();
    $db = $database->connect();
    
    /**
     * Carga de datos básicos del grupo
     * 
     * Se crea una instancia del modelo Grupo y se carga
     * la información del grupo a partir de su ID
     */
    $grupo = new \Modelo\Grupo($db);
    $grupo->obtenerPorId($grupo_id); // Carga los datos del grupo desde la BD
    
    /**
     * Verificación de existencia del grupo
     * 
     * Si el grupo no existe o no está activo, se muestra un mensaje
     * de error y se redirige a la página principal
     */
    if (!$grupo->id) {
        $_SESSION['mensaje'] = "El grupo no existe.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=principal');
        exit();
    }
    
    /**
     * Obtención de eventos asociados al grupo
     * 
     * Se cargan todos los eventos que pertenecen al grupo actual
     * para mostrarlos en la vista de detalle
     */
    require_once __DIR__ . '/../Modelo/Evento.php';
    $evento = new \Modelo\Evento($db);
    $eventos = $evento->obtenerPorGrupo($grupo_id);
    
    /**
     * Verificación de pertenencia al grupo
     * 
     * Se comprueba que el usuario actual sea miembro del grupo
     * para determinar si tiene permiso para ver los detalles
     */
    $rol_usuario = $grupo->esMiembro($_SESSION['usuario']['id']);
    if (!$rol_usuario) {
        /**
         * Verificación alternativa de pertenencia
         * 
         * Si el método del modelo no detectó la pertenencia, se realiza
         * una consulta directa a la tabla usuario_grupo como respaldo
         * para evitar falsos negativos
         */
        $query_miembro = "SELECT * FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
        $stmt_miembro = $db->prepare($query_miembro);
        $stmt_miembro->bindParam(':usuario_id', $_SESSION['usuario']['id']);
        $stmt_miembro->bindParam(':grupo_id', $grupo_id);
        $stmt_miembro->execute();
        
        $es_miembro_directo = $stmt_miembro->rowCount() > 0;
        
        /**
         * Verificación de creador del grupo
         * 
         * El creador del grupo siempre debe poder ver los detalles,
         * incluso si por algún motivo no aparece como miembro en la tabla usuario_grupo
         */
        $es_creador = ($grupo->creador_id == $_SESSION['usuario']['id']);
        
        /**
         * Restricción de acceso
         * 
         * Si el usuario no es miembro ni creador del grupo,
         * se le redirige a la página principal con un mensaje de error
         */
        if (!$es_miembro_directo && !$es_creador) {
            $_SESSION['mensaje'] = "No eres miembro de este grupo.";
            $_SESSION['mensaje_tipo'] = "danger";
            header('Location: index.php?page=principal');
            exit();
        }
    }
    
    /**
     * Determinación de roles del usuario en el grupo
     * 
     * Se verifica si el usuario es administrador o creador del grupo
     * para mostrar opciones adicionales en la interfaz
     */
    // Verificar si el usuario es administrador del grupo mediante el modelo
    $es_admin = $grupo->esAdministrador($_SESSION['usuario']['id']);
    
    // Verificar si el usuario es el creador del grupo
    $es_creador = ($grupo->creador_id == $_SESSION['usuario']['id']);
    
    /**
     * Verificación alternativa de rol de administrador
     * 
     * Si el método del modelo no detectó el rol de administrador, se realiza
     * una consulta directa a la tabla usuario_grupo como respaldo
     * para evitar falsos negativos
     */
    if (!$es_admin) {
        $query_admin = "SELECT es_administrador FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
        $stmt_admin = $db->prepare($query_admin);
        $stmt_admin->bindParam(':usuario_id', $_SESSION['usuario']['id']);
        $stmt_admin->bindParam(':grupo_id', $grupo_id);
        $stmt_admin->execute();
        
        // Verificar si se encontró un registro y si el usuario es administrador
        if ($row = $stmt_admin->fetch(PDO::FETCH_ASSOC)) {
            $es_admin = (bool)$row['es_administrador']; // Conversión explícita a booleano
        }
        
        /**
         * Regla de negocio: El creador siempre es administrador
         * 
         * Si el usuario es el creador del grupo, automáticamente
         * se le considera administrador, independientemente de la BD
         */
        if ($grupo->creador_id == $_SESSION['usuario']['id']) {
            $es_admin = true;
        }
    }
    
    /**
     * Registro de información para depuración
     * 
     * Se registran datos relevantes en el log del sistema para facilitar
     * la depuración y el seguimiento de la actividad de los usuarios
     */
    error_log("Usuario {$_SESSION['usuario']['id']} en detalle-grupo.php para grupo {$grupo_id}");
    
    // Formatear mensaje sobre el rol de administrador para el log
    $mensaje_admin = $es_admin ? "Sí" : "No";
    error_log("Es admin: " . $mensaje_admin);
    
    // Formatear mensaje sobre el rol del usuario para el log
    $mensaje_rol = $rol_usuario ? $rol_usuario : "No definido";
    error_log("Rol usuario: " . $mensaje_rol);
    
    /**
     * Obtención de datos completos para la vista
     * 
     * Se cargan todos los datos necesarios para mostrar en la interfaz:
     * - Detalles completos del grupo (nombre, descripción, fecha, etc.)
     * - Lista de miembros con sus roles
     * - Solicitudes pendientes (solo para administradores)
     */
    
    // Obtener información completa del grupo incluyendo estadísticas
    $detalles_grupo = $grupo->obtenerDetalles();
    
    // Obtener lista de todos los miembros del grupo con sus datos
    $miembros = $grupo->obtenerMiembros();
    
    /**
     * Carga condicional de solicitudes pendientes
     * 
     * Solo los administradores pueden ver y gestionar las solicitudes
     * pendientes de usuarios que quieren unirse al grupo
     */
    $solicitudes_pendientes = [];
    if ($es_admin) {
        $solicitudes_pendientes = $grupo->obtenerSolicitudesPendientes();
    }
    
} catch (PDOException $e) {
    /**
     * Manejo de excepciones de la base de datos
     * 
     * Se registra el error detallado en el log del sistema y se muestra
     * un mensaje genérico al usuario para no exponer detalles técnicos
     */
    error_log("Error al cargar detalles del grupo: " . $e->getMessage());
    
    // Mensaje genérico para el usuario
    $_SESSION['mensaje'] = "Ha ocurrido un error al cargar los datos del grupo. Por favor, inténtalo de nuevo más tarde.";
    $_SESSION['mensaje_tipo'] = "danger";
    
    // Redirección a la página principal
    header('Location: index.php?page=principal');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="<?php echo $include_path; ?>../assets/css/styles.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Incluir el header -->
    <?php include_once $include_path . 'header.php'; ?>
    
    <main class="flex-grow-1">
        <div class="container my-4">
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><?php echo htmlspecialchars($detalles_grupo['nombre']); ?></h4>
                        <?php if ($es_admin): ?>
                            <div class="btn-group">
                                <a href="index.php?page=editar-grupo&id=<?php echo $grupo_id; ?>" class="btn btn-light btn-sm me-2">
                                    <i class="fas fa-edit"></i> Editar grupo
                                </a>
                                <a href="index.php?page=invitar-usuarios&grupo_id=<?php echo $grupo_id; ?>" class="btn btn-light btn-sm">
                                    <i class="fas fa-user-plus"></i> Invitar usuarios
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['mensaje'])): ?>
                            <div class="alert alert-<?php 
                                // Determinar el tipo de alerta
                                if (is_array($_SESSION['mensaje']) && isset($_SESSION['mensaje']['tipo'])) {
                                    echo $_SESSION['mensaje']['tipo'];
                                    $mensaje_tipo_establecido = true;
                                } else if (isset($_SESSION['mensaje_tipo'])) {
                                    echo $_SESSION['mensaje_tipo'];
                                    $mensaje_tipo_establecido = true;
                                } else {
                                    echo 'info'; // Valor por defecto
                                    $mensaje_tipo_establecido = false;
                                }
                            ?> alert-dismissible fade show" role="alert">
                                <?php 
                                // Verificar el formato del mensaje y mostrarlo adecuadamente
                                if (is_array($_SESSION['mensaje'])) {
                                    // Si es un array asociativo con clave 'texto'
                                    if (isset($_SESSION['mensaje']['texto'])) {
                                        echo $_SESSION['mensaje']['texto'];
                                    } 
                                    // Si es un array simple
                                    else {
                                        echo implode('<br>', $_SESSION['mensaje']);
                                    }
                                } else {
                                    // Si es un string simple
                                    echo $_SESSION['mensaje'];
                                }
                                
                                // Limpiar las variables de sesión
                                unset($_SESSION['mensaje']);
                                if (isset($_SESSION['mensaje_tipo']) || !$mensaje_tipo_establecido) {
                                    unset($_SESSION['mensaje_tipo']);
                                }
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <h5>Descripción:</h5>
                            <p><?php echo nl2br(htmlspecialchars($detalles_grupo['descripcion'])); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h5>Detalles:</h5>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <strong>Creado por:</strong> <?php echo htmlspecialchars($detalles_grupo['creador_nombre']); ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Fecha de creación:</strong> <?php echo date('d/m/Y', strtotime($detalles_grupo['fecha_creacion'])); ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Tipo:</strong> <?php 
                                    if ($detalles_grupo['es_publico']) {
                                        echo 'Público';
                                    } else {
                                        echo 'Privado';
                                    }
                                    ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Miembros:</strong> <?php echo count($miembros); ?>
                                </li>
                            </ul>
                        </div>
                        
                        <!-- Botón para salir del grupo -->
                        <div class="mt-4">
                            <form action="index.php?page=salir-grupo" method="post" onsubmit="return confirm('¿Estás seguro de que deseas salir de este grupo?')">
                                <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-sign-out-alt"></i> Salir del grupo
                                </button>
                                <?php if ($es_creador): ?>
                                <div class="form-text text-muted mt-2">
                                    <small><i class="fas fa-info-circle"></i> Como creador del grupo, si abandonas el grupo, el miembro más antiguo será designado como administrador.</small>
                                </div>
                                <?php endif; ?>                                
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Eventos del grupo -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Eventos del grupo</h5>
                        <?php if ($es_admin): ?>
                        <a href="index.php?page=crear-evento&grupo_id=<?php echo $grupo_id; ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-plus"></i> Nuevo evento
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($eventos)): ?>
                            <p class="text-center text-muted my-3">Aún no hay eventos disponibles en este grupo.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($eventos as $evento): ?>
                                    <a href="index.php?page=evento&id=<?php echo $evento['id']; ?>" class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($evento['titulo']); ?></h5>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y H:i', strtotime($evento['fecha_hora'])); ?>
                                            </small>
                                        </div>
                                        <p class="mb-1 text-truncate"><?php echo htmlspecialchars($evento['descripcion']); ?></p>
                                        <small>
                                            <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($evento['ubicacion']); ?>
                                            <span class="ms-3"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($evento['creador_nombre']); ?></span>
                                        </small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Solicitudes pendientes (solo para administradores) -->
                <?php if ($es_admin && !empty($solicitudes_pendientes)): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0">Solicitudes pendientes (<?php echo count($solicitudes_pendientes); ?>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Usuario</th>
                                            <th>Email</th>
                                            <th>Fecha solicitud</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($solicitudes_pendientes as $solicitud): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($solicitud['nombre_completo']); ?></td>
                                                <td><?php echo htmlspecialchars($solicitud['email']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <form action="index.php?page=procesar-solicitud" method="post" class="me-1">
                                                            <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['solicitud_id']; ?>">
                                                            <input type="hidden" name="accion" value="aprobar">
                                                            <button type="submit" class="btn btn-success btn-sm">
                                                                <i class="fas fa-check me-1"></i> Aprobar
                                                            </button>
                                                        </form>
                                                        <form action="index.php?page=procesar-solicitud" method="post">
                                                            <input type="hidden" name="solicitud_id" value="<?php echo $solicitud['solicitud_id']; ?>">
                                                            <input type="hidden" name="accion" value="rechazar">
                                                            <button type="submit" class="btn btn-danger btn-sm">
                                                                <i class="fas fa-times me-1"></i> Rechazar
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Miembros del grupo</h5>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php foreach ($miembros as $miembro): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <span><?php echo htmlspecialchars($miembro['nombre_completo']); ?></span>
                                        <?php if ($miembro['es_administrador']): ?>
                                            <span class="badge bg-primary ms-2">Admin</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php 
                                    // Mostrar opciones de administración si el usuario actual es administrador
                                    // Y no se trata del propio usuario ni del creador del grupo
                                    $mostrar_opciones = $es_admin && $miembro['id'] != $_SESSION['usuario']['id'];
                                    
                                    // No permitir eliminar o quitar administrador al creador del grupo
                                    $es_creador = ($miembro['id'] == $detalles_grupo['creador_id']);
                                    
                                    if ($mostrar_opciones): 
                                    ?>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?php echo $miembro['id']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?php echo $miembro['id']; ?>">
                                                <?php if (!$es_creador): // No mostrar opciones de administrador para el creador ?>
                                                    <?php if (!$miembro['es_administrador']): ?>
                                                        <li>
                                                            <form action="index.php?page=hacer-administrador" method="post">
                                                                <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                                                <input type="hidden" name="usuario_id" value="<?php echo $miembro['id']; ?>">
                                                                <button type="submit" class="dropdown-item">Hacer administrador</button>
                                                            </form>
                                                        </li>
                                                    <?php else: ?>
                                                        <li>
                                                            <form action="index.php?page=quitar-administrador" method="post">
                                                                <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                                                <input type="hidden" name="usuario_id" value="<?php echo $miembro['id']; ?>">
                                                                <button type="submit" class="dropdown-item">Quitar administrador</button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                    <li>
                                                        <form action="index.php?page=eliminar-miembro" method="post" onsubmit="return confirm('¿Estás seguro de que quieres eliminar a este miembro del grupo?');">
                                                            <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                                            <input type="hidden" name="usuario_id" value="<?php echo $miembro['id']; ?>">
                                                            <button type="submit" class="dropdown-item text-danger">Eliminar del grupo</button>
                                                        </form>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>
    
    <!-- Incluir el footer -->
    <?php include_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
