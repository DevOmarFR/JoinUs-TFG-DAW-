<?php
/**
 * Vista de Notificaciones - Join Us
 *
 * Este archivo implementa la página que muestra todas las notificaciones del usuario.
 * Permite al usuario ver un historial completo de notificaciones, incluyendo invitaciones
 * a grupos, solicitudes de unión, actualizaciones de eventos y otras actividades relevantes.
 *
 * La vista proporciona funcionalidades para:
 * - Marcar notificaciones como leídas
 * - Eliminar notificaciones leídas
 * - Filtrar notificaciones por tipo
 * - Acceder directamente a los elementos relacionados con cada notificación
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden ver sus notificaciones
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
$titulo_pagina = "Notificaciones - Join Us";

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

// Obtener todas las notificaciones del usuario
try {
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Notificacion.php';
    
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de notificaciones
    $notificacion = new \Modelo\Notificacion($db);
    
    // Obtener notificaciones del usuario (50 últimas)
    $notificaciones = $notificacion->obtenerPorUsuario($_SESSION['usuario']['id'], 50);
    
    // Marcar todas las notificaciones como leídas
    $notificacion->marcarTodasComoLeidas($_SESSION['usuario']['id']);
    
} catch (PDOException $e) {
    error_log("Error al cargar notificaciones: " . $e->getMessage());
    $notificaciones = [];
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
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Mis Notificaciones</h4>
                        <div>
                            <a href="index.php?page=eliminar-notificaciones-leidas" class="btn btn-light btn-sm" id="eliminar-leidas">
                                <i class="fas fa-trash-alt"></i> Eliminar leídas
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($notificaciones)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>No tienes notificaciones en este momento.
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($notificaciones as $notif): ?>
                                    <?php
                                    // Determinar el icono según el tipo de notificación
                                    $icono = 'fas fa-bell';
                                    $color_bg = '';
                                    $accion = '';
                                    
                                    if ($notif['tipo'] == 'invitacion_grupo') {
                                        $icono = 'fas fa-users';
                                        $accion = 'index.php?page=invitaciones-pendientes';
                                    } elseif ($notif['tipo'] == 'invitacion_aceptada') {
                                        $icono = 'fas fa-user-check';
                                        $accion = 'index.php?page=detalle-grupo&id=' . $notif['referencia_id'];
                                    } elseif ($notif['tipo'] == 'invitacion_rechazada') {
                                        $icono = 'fas fa-user-times';
                                    }
                                    
                                    // Formato de fecha
                                    $fecha = date('d/m/Y H:i', strtotime($notif['fecha_creacion']));
                                    
                                    // Estilo para notificaciones no leídas
                                    if ($notif['leida'] == 0) {
                                        $color_bg = 'bg-light';
                                    }
                                    ?>
                                    
                                    <a href="<?php echo $accion; ?>" class="list-group-item list-group-item-action <?php echo $color_bg; ?>">
                                        <div class="d-flex w-100 justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <i class="<?php echo $icono; ?> fa-lg text-primary"></i>
                                                </div>
                                                <div>
                                                    <p class="mb-1"><?php echo html_entity_decode(htmlspecialchars($notif['mensaje'])); ?></p>
                                                    <small class="text-muted"><?php echo $fecha; ?></small>
                                                </div>
                                            </div>
                                            <?php if (!empty($accion)): ?>
                                                <span class="badge bg-primary rounded-pill">
                                                    <i class="fas fa-chevron-right"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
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
    
    <!-- Script para eliminar notificaciones leídas de forma asíncrona -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnEliminarLeidas = document.getElementById('eliminar-leidas');
            
            if (btnEliminarLeidas) {
                btnEliminarLeidas.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (confirm('¿Estás seguro de que deseas eliminar todas las notificaciones leídas?')) {
                        // Mostrar indicador de carga
                        btnEliminarLeidas.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Eliminando...';
                        btnEliminarLeidas.disabled = true;
                        
                        // Realizar petición AJAX
                        fetch('index.php?page=eliminar-notificaciones-leidas', {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Mostrar mensaje de éxito
                                const alertDiv = document.createElement('div');
                                alertDiv.className = 'alert alert-success';
                                alertDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i>' + data.message;
                                
                                const cardBody = document.querySelector('.card-body');
                                cardBody.innerHTML = '';
                                cardBody.appendChild(alertDiv);
                                
                                // Eliminar todas las notificaciones leídas de la vista
                                const notificacionesLeidas = document.querySelectorAll('.list-group-item:not(.bg-light)');
                                notificacionesLeidas.forEach(item => item.remove());
                                
                                // Si no quedan notificaciones, mostrar mensaje
                                const listaNotificaciones = document.querySelector('.list-group');
                                if (listaNotificaciones && listaNotificaciones.children.length === 0) {
                                    cardBody.innerHTML = `
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>No tienes notificaciones en este momento.
                                        </div>
                                    `;
                                }
                            } else {
                                // Mostrar mensaje de error
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Ha ocurrido un error al procesar la solicitud.');
                        })
                        .finally(() => {
                            // Restaurar botón
                            btnEliminarLeidas.innerHTML = '<i class="fas fa-trash-alt"></i> Eliminar leídas';
                            btnEliminarLeidas.disabled = false;
                        });
                    }
                });
            }
        });
    </script>
    
    <!-- Script personalizado para corregir problemas con los desplegables -->
    <script src="CSS/dropdown-fix.js"></script>
</body>
</html>
