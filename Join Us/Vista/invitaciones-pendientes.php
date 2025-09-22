<?php
/**
 * Vista de Invitaciones Pendientes - Join Us
 *
 * Este archivo implementa la página que muestra todas las invitaciones y solicitudes
 * pendientes relacionadas con el usuario. Incluye dos secciones principales:
 * 1. Invitaciones recibidas: invitaciones para unirse a grupos que el usuario ha recibido
 * 2. Solicitudes pendientes: solicitudes de otros usuarios para unirse a grupos que administra
 *
 * La vista permite al usuario responder a estas invitaciones y solicitudes, aceptando
 * o rechazando cada una de ellas, con actualización inmediata del estado.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden ver y gestionar invitaciones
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
$titulo_pagina = "Invitaciones Pendientes - Join Us";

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

// Obtener las invitaciones pendientes del usuario
try {
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de grupo
    $grupo = new \Modelo\Grupo($db);
    
    // Obtener invitaciones pendientes para el usuario actual
    $invitaciones = $grupo->obtenerInvitacionesPendientes($_SESSION['usuario']['id']);
    
    // Depuración: Ver la consulta SQL y los resultados
    error_log("Usuario ID: " . $_SESSION['usuario']['id']);
    error_log("Invitaciones pendientes: " . json_encode($invitaciones));
    
    // Obtener grupos administrados por el usuario para mostrar solicitudes pendientes
    $grupos_admin = $grupo->obtenerGruposAdministrados($_SESSION['usuario']['id']);
    
    // Para cada grupo administrado, obtener las solicitudes pendientes
    $solicitudes_por_grupo = [];
    foreach ($grupos_admin as $grupo_admin) {
        $grupo->obtenerPorId($grupo_admin['id']);
        $solicitudes = $grupo->obtenerSolicitudesPendientes();
        if (!empty($solicitudes)) {
            $solicitudes_por_grupo[$grupo_admin['id']] = [
                'nombre_grupo' => $grupo_admin['nombre'],
                'solicitudes' => $solicitudes
            ];
        }
    }
    
} catch (PDOException $e) {
    error_log("Error al cargar invitaciones pendientes: " . $e->getMessage());
    $invitaciones = [];
    $solicitudes_por_grupo = [];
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
        <h1 class="mb-4">Gestión de Invitaciones y Solicitudes</h1>
        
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
        
        <!-- Sección de invitaciones recibidas -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Invitaciones a grupos pendientes</h4>
            </div>
            <div class="card-body">
                <?php if (empty($invitaciones)): ?>
                    <div class="alert alert-info">
                        No tienes invitaciones pendientes en este momento.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Grupo</th>
                                    <th>Descripción</th>
                                    <th>Invitado por</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invitaciones as $invitacion): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($invitacion['nombre_grupo']); ?></td>
                                        <td><?php echo htmlspecialchars($invitacion['descripcion_grupo']); ?></td>
                                        <td><?php echo htmlspecialchars($invitacion['nombre_invitador']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($invitacion['fecha_invitacion'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <form action="index.php?page=responder-invitacion" method="post" class="me-1">
                                                    <input type="hidden" name="invitacion_id" value="<?php echo $invitacion['id']; ?>">
                                                    <input type="hidden" name="respuesta" value="aceptar">
                                                    <button type="submit" class="btn btn-success btn-sm">Aceptar</button>
                                                </form>
                                                <form action="index.php?page=responder-invitacion" method="post">
                                                    <input type="hidden" name="invitacion_id" value="<?php echo $invitacion['id']; ?>">
                                                    <input type="hidden" name="respuesta" value="rechazar">
                                                    <button type="submit" class="btn btn-danger btn-sm">Rechazar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sección de solicitudes pendientes (para administradores) -->
        <?php if (!empty($solicitudes_por_grupo)): ?>
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Solicitudes pendientes de aprobación</h4>
                </div>
                <div class="card-body">
                    <div class="accordion" id="accordionSolicitudes">
                        <?php foreach ($solicitudes_por_grupo as $grupo_id => $datos): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?php echo $grupo_id; ?>">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $grupo_id; ?>" aria-expanded="true" aria-controls="collapse<?php echo $grupo_id; ?>">
                                        <?php echo htmlspecialchars($datos['nombre_grupo']); ?> (<?php echo count($datos['solicitudes']); ?> solicitudes)
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $grupo_id; ?>" class="accordion-collapse collapse show" aria-labelledby="heading<?php echo $grupo_id; ?>" data-bs-parent="#accordionSolicitudes">
                                    <div class="accordion-body">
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
                                                    <?php foreach ($datos['solicitudes'] as $solicitud): ?>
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
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        </div>
    </main>
    
    <!-- Incluir el footer -->
    <?php include_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
