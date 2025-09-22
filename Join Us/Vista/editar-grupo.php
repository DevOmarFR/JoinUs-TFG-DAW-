<?php
/**
 * Vista de Edición de Grupos - Join Us
 *
 * Este archivo implementa el formulario para modificar grupos existentes.
 * Permite a los administradores del grupo actualizar nombre, descripción y
 * tipo de grupo (público o privado).
 *
 * La vista incluye validación de permisos (solo administradores pueden editar),
 * recuperación de datos actuales del grupo y validación de campos del formulario.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden editar grupos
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
 * en la URL mediante el parámetro GET 'id'
 */
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['mensaje'] = "ID de grupo no válido.";
    $_SESSION['mensaje_tipo'] = "danger";
    header('Location: index.php?page=mis-grupos');
    exit(); // Detiene la ejecución del script tras la redirección
}

// Conversión explícita a entero para prevenir inyección SQL
$grupo_id = (int)$_GET['id'];

/**
 * Configuración de la página
 * 
 * Se establece el título de la página para el elemento <title> del HTML
 * y otras configuraciones generales
 */
$titulo_pagina = "Editar Grupo - Join Us";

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

// Obtener los datos del grupo
try {
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de grupo
    $grupo = new \Modelo\Grupo($db);
    $grupo->obtenerPorId($grupo_id);
    
    // Verificar que el grupo exista
    if (!$grupo->id) {
        $_SESSION['mensaje'] = "El grupo no existe.";
        $_SESSION['mensaje_tipo'] = "danger";
        header('Location: index.php?page=mis-grupos');
        exit();
    }
    
    // Verificar que el usuario sea administrador del grupo
    if (!$grupo->esAdministrador($_SESSION['usuario']['id'])) {
        $_SESSION['mensaje'] = "No tienes permisos para editar este grupo.";
        $_SESSION['mensaje_tipo'] = "danger";
        header("Location: index.php?page=detalle-grupo&id={$grupo_id}");
        exit();
    }
    
    // Recuperar datos del formulario si hay errores
    // Obtener datos del formulario si existen
    if (isset($_SESSION['form_data'])) {
        $form_data = $_SESSION['form_data'];
    } else {
        $form_data = null;
    }
    // Obtener errores si existen
    if (isset($_SESSION['errores'])) {
        $errores = $_SESSION['errores'];
    } else {
        $errores = [];
    }
    
    // Limpiar las variables de sesión
    unset($_SESSION['form_data']);
    unset($_SESSION['errores']);
    
    // Usar los datos del formulario si existen, de lo contrario usar los datos del grupo
    // Obtener el nombre del grupo
    if (isset($form_data['nombre'])) {
        $nombre = $form_data['nombre'];
    } else {
        $nombre = $grupo->nombre;
    }
    // Obtener la descripción del grupo
    if (isset($form_data['descripcion'])) {
        $descripcion = $form_data['descripcion'];
    } else {
        $descripcion = $grupo->descripcion;
    }
    // Obtener si el grupo es público
    if (isset($form_data['es_publico'])) {
        $es_publico = $form_data['es_publico'];
    } else {
        $es_publico = $grupo->es_publico;
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener datos del grupo: " . $e->getMessage());
    $_SESSION['mensaje'] = "Ha ocurrido un error al cargar los datos del grupo. Por favor, inténtalo de nuevo más tarde.";
    $_SESSION['mensaje_tipo'] = "danger";
    header('Location: index.php?page=mis-grupos');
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
            <div class="col-lg-8 offset-lg-2">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Editar Grupo</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errores)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errores as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form action="index.php?page=editar-grupo-post" method="POST">
                            <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                            
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre del Grupo <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required>
                                <div class="form-text">El nombre del grupo debe ser descriptivo y tener máximo 100 caracteres.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="4"><?php echo htmlspecialchars($descripcion); ?></textarea>
                                <div class="form-text">Describe brevemente el propósito del grupo (máximo 1000 caracteres).</div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="es_publico" name="es_publico" <?php if ($es_publico) { echo 'checked'; } else { echo ''; } ?>>
                                <label class="form-check-label" for="es_publico">Grupo Público</label>
                                <div class="form-text">Si el grupo es público, cualquier usuario puede unirse sin invitación. Si es privado, solo pueden unirse por invitación.</div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="index.php?page=detalle-grupo&id=<?php echo $grupo_id; ?>" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>
    
    <!-- Incluir el footer -->
    <?php include_once $include_path . 'footer.php'; ?>
    
    <!-- Bootstrap JS y Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
