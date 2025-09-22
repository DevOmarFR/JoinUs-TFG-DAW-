<?php
/**
 * Vista de Exploración de Grupos - Join Us
 *
 * Este archivo implementa la página de exploración de grupos, que permite a los usuarios
 * descubrir y unirse a grupos públicos o solicitar acceso a grupos privados a los que
 * aún no pertenecen.
 *
 * La página muestra dos pestañas:
 * 1. Grupos Públicos: grupos a los que cualquier usuario puede unirse directamente
 * 2. Grupos Privados: grupos que requieren aprobación del administrador para unirse
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden explorar grupos
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit(); // Detiene la ejecución del script tras la redirección
}

/**
 * Configuración de la página
 * 
 * Se establece el título de la página para el elemento <title> del HTML
 * y otras configuraciones generales
 */
$titulo_pagina = "Explorar Grupos - Join Us";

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

// Obtener los grupos públicos a los que el usuario no pertenece
try {
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de grupo
    $grupo = new \Modelo\Grupo($db);
    
    // Obtener todos los grupos a los que el usuario no pertenece
    // Consulta directa para obtener todos los grupos a los que el usuario no pertenece
    $query = "SELECT g.*, 
              CASE WHEN g.es_publico = 1 THEN 'público' ELSE 'privado' END as tipo_grupo,
              u.nombre_completo as creador_nombre
              FROM grupos g 
              JOIN usuarios u ON g.creador_id = u.id
              WHERE g.activo = 1 
              AND g.id NOT IN (
                  SELECT grupo_id FROM usuario_grupo 
                  WHERE usuario_id = :usuario_id
              )
              ORDER BY g.fecha_creacion DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $_SESSION['usuario']['id']);
    $stmt->execute();
    $todos_grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Separar grupos públicos y privados
    $grupos_publicos = array_filter($todos_grupos, function($g) { return $g['es_publico'] == 1; });
    $grupos_privados = array_filter($todos_grupos, function($g) { return $g['es_publico'] == 0; });
} catch (PDOException $e) {
    error_log("Error al cargar grupos públicos: " . $e->getMessage());
    $grupos_publicos = [];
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
        <h1 class="mb-4">Explorar Grupos</h1>
        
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
        
        <ul class="nav nav-tabs mb-4" id="gruposTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="publicos-tab" data-bs-toggle="tab" data-bs-target="#publicos" type="button" role="tab" aria-controls="publicos" aria-selected="true">
                    <i class="fas fa-globe me-1"></i> Grupos Públicos <?php if (!empty($grupos_publicos)): ?><span class="badge bg-primary"><?php echo count($grupos_publicos); ?></span><?php endif; ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="privados-tab" data-bs-toggle="tab" data-bs-target="#privados" type="button" role="tab" aria-controls="privados" aria-selected="false">
                    <i class="fas fa-lock me-1"></i> Grupos Privados <?php if (!empty($grupos_privados)): ?><span class="badge bg-primary"><?php echo count($grupos_privados); ?></span><?php endif; ?>
                </button>
            </li>
        </ul>
        
        <div class="tab-content" id="gruposTabsContent">
            <!-- Grupos Públicos -->
            <div class="tab-pane fade show active" id="publicos" role="tabpanel" aria-labelledby="publicos-tab">
                <?php if (empty($grupos_publicos)): ?>
                    <div class="alert alert-info">
                        No hay grupos públicos disponibles para unirse en este momento.
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php foreach ($grupos_publicos as $grupo): ?>
                    <div class="col">
                        <div class="card h-100">
                            <!-- Icono predeterminado para todos los grupos -->
                            <div class="card-img-top bg-light text-center py-5">
                                <i class="fas fa-users fa-4x text-secondary"></i>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($grupo['nombre']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars($grupo['descripcion']); ?></p>
                                <p class="card-text"><small class="text-muted">Creado el <?php echo date('d/m/Y', strtotime($grupo['fecha_creacion'])); ?></small></p>
                            </div>
                            <div class="card-footer bg-transparent">
                                <form action="index.php?page=unirse-grupo" method="post">
                                    <input type="hidden" name="grupo_id" value="<?php echo $grupo['id']; ?>">
                                    <button type="submit" class="btn btn-primary w-100">Unirse al grupo</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Grupos Privados -->
            <div class="tab-pane fade" id="privados" role="tabpanel" aria-labelledby="privados-tab">
                <?php if (empty($grupos_privados)): ?>
                    <div class="alert alert-info">
                        No hay grupos privados disponibles para solicitar unirse en este momento.
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-3 g-4">
                        <?php foreach ($grupos_privados as $grupo): ?>
                            <div class="col">
                                <div class="card h-100">
                                    <!-- Icono predeterminado para grupos privados -->
                                    <div class="card-img-top bg-light text-center py-5">
                                        <i class="fas fa-lock fa-4x text-secondary"></i>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($grupo['nombre']); ?></h5>
                                            <span class="badge bg-secondary">Privado</span>
                                        </div>
                                        <p class="card-text"><?php echo htmlspecialchars($grupo['descripcion']); ?></p>
                                        <p class="card-text"><small class="text-muted">Creado por: <?php echo htmlspecialchars($grupo['creador_nombre']); ?></small></p>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <form action="index.php?page=solicitar-unirse-grupo" method="post">
                                            <input type="hidden" name="grupo_id" value="<?php echo $grupo['id']; ?>">
                                            <button type="submit" class="btn btn-outline-primary w-100">
                                                <i class="fas fa-paper-plane me-1"></i> Solicitar unirse
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </main>
    
    <!-- Incluir el footer -->
    <?php include_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
