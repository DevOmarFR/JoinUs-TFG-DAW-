<?php
/**
 * Vista de Invitación de Usuarios - Join Us
 *
 * Este archivo implementa la página que permite a los administradores de un grupo
 * invitar a otros usuarios a unirse. Proporciona un formulario con un campo de
 * búsqueda para encontrar usuarios y una lista de usuarios disponibles para invitar.
 *
 * La vista incluye validación de permisos (solo administradores pueden invitar),
 * verificación de que no se inviten usuarios que ya son miembros, y confirmación
 * visual cuando se envía una invitación correctamente.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden invitar a otros usuarios
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit(); // Detiene la ejecución del script tras la redirección
}

/**
 * Validación del ID de grupo
 * 
 * Se verifica que se haya proporcionado un ID de grupo válido
 * en la URL mediante el parámetro GET 'grupo_id'
 */
if (!isset($_GET['grupo_id']) || empty($_GET['grupo_id'])) {
    $_SESSION['mensaje'] = "Se requiere un ID de grupo válido.";
    $_SESSION['mensaje_tipo'] = "danger";
    header('Location: index.php?page=principal');
    exit(); // Detiene la ejecución del script tras la redirección
}

// Conversión explícita a entero para prevenir inyección SQL
$grupo_id = (int)$_GET['grupo_id'];

/**
 * Configuración de la página
 * 
 * Se establece el título de la página para el elemento <title> del HTML
 * y otras configuraciones generales
 */
$titulo_pagina = "Invitar Usuarios - Join Us";

/**
 * Determinación de rutas para includes
 * 
 * Se configura la ruta correcta para incluir componentes comunes (header, footer)
 * adaptándose al entorno de ejecución (desarrollo local o producción)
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

// Obtener información del grupo y usuarios disponibles para invitar
try {
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    require_once __DIR__ . '/../Modelo/Usuario.php';
    
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de grupo
    $grupo = new \Modelo\Grupo($db);
    $grupo->obtenerPorId($grupo_id);
    
    // Verificar que el grupo exista
    if (!$grupo->id) {
        $_SESSION['mensaje'] = "El grupo no existe.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=principal');
        exit();
    }
    
    // Verificar que el usuario sea administrador del grupo
    if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
        $_SESSION['mensaje'] = "No tienes permisos para invitar usuarios a este grupo.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=principal');
        exit();
    }
    
    // Obtener detalles del grupo
    $detalles_grupo = $grupo->obtenerDetalles();
    
    // Obtener usuarios que no son miembros del grupo
    $usuario_modelo = new Usuario($db);
    $usuarios_disponibles = $usuario_modelo->obtenerUsuariosNoMiembros($grupo_id);
    
} catch (PDOException $e) {
    error_log("Error al cargar datos para invitar usuarios: " . $e->getMessage());
    $_SESSION['mensaje'] = "Ha ocurrido un error al cargar los datos. Por favor, inténtalo de nuevo más tarde.";
    $_SESSION['mensaje_tipo'] = "danger";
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
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Invitar usuarios a <?php echo htmlspecialchars($detalles_grupo['nombre']); ?></h4>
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
                        
                        <?php if (empty($usuarios_disponibles)): ?>
                            <div class="alert alert-info">
                                No hay usuarios disponibles para invitar en este momento.
                            </div>
                        <?php else: ?>
                            <form action="index.php?page=procesar-invitacion" method="post">
                                <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                
                                <div class="mb-3">
                                    <label for="usuarios" class="form-label">Selecciona los usuarios a invitar:</label>
                                    <select name="usuarios[]" id="usuarios" class="form-select" multiple size="10" required>
                                        <?php foreach ($usuarios_disponibles as $usuario): ?>
                                            <option value="<?php echo $usuario['id']; ?>">
                                                <?php echo htmlspecialchars($usuario['nombre_completo']); ?> (<?php echo htmlspecialchars($usuario['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Mantén presionada la tecla Ctrl (o Cmd en Mac) para seleccionar múltiples usuarios.</div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Enviar invitaciones</button>
                                    <a href="index.php?page=detalle-grupo&id=<?php echo $grupo_id; ?>" class="btn btn-secondary">Cancelar</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>
    
    <!-- Incluir el footer -->
    <?php include_once $include_path . 'footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
