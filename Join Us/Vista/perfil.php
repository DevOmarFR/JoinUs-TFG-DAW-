<?php
/**
 * Vista de Perfil de Usuario - Join Us
 *
 * Este archivo implementa la página de perfil personal del usuario, donde puede
 * ver y gestionar su información personal, cambiar su contraseña, y visualizar
 * un resumen de sus actividades en la plataforma.
 *
 * La vista incluye varias secciones:
 * - Información personal (nombre, email, teléfono)
 * - Formulario para actualizar datos de perfil
 * - Formulario para cambiar contraseña
 * - Resumen de grupos a los que pertenece
 * - Próximos eventos en su calendario
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden acceder a su perfil
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit(); // Detiene la ejecución del script tras la redirección
}

/**
 * Carga de dependencias
 * 
 * Se incluyen los archivos necesarios para la conexión a la base de datos
 * y los modelos que se utilizarán para obtener y modificar datos del usuario
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Usuario.php';
require_once __DIR__ . '/../Modelo/Grupo.php';
require_once __DIR__ . '/../Modelo/Evento.php';

// Obtener datos del usuario de la sesión
$usuario = $_SESSION['usuario'];

// Conectar a la base de datos y obtener datos adicionales
try {
    $database = new Database();
    $db = $database->connect();
    
    // Obtener datos completos del usuario
    $usuario_modelo = new Usuario($db);
    $usuario_modelo->obtenerPorId($usuario['id']);
    
    // Obtener grupos del usuario
    $grupo_modelo = new \Modelo\Grupo($db);
    
    // Activar el modo de depuración para ver las consultas SQL
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Depuración - Imprimir el ID del usuario
    error_log("ID de usuario: " . $usuario['id']);
    
    $grupos = $grupo_modelo->obtenerPorUsuario($usuario['id']);
    
    // Depuración - Imprimir el resultado
    error_log("Grupos obtenidos: " . print_r($grupos, true));
    
    // Obtener eventos del usuario
    $evento_modelo = new \Modelo\Evento($db);
    $eventos = $evento_modelo->obtenerPorUsuario($usuario['id']);
} catch (PDOException $e) {
    $grupos = [];
    $eventos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Join Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include 'Vista/includes/header.php'; ?>

    <main class="flex-grow-1">
        <div class="container py-5">
        <!-- Cabecera del perfil -->
        <div class="profile-header mb-4 text-center">
            <div class="row align-items-center">
                <div class="col-md-12">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($usuario['nombre']) ?>&size=150&background=4e73df&color=ffffff" 
                         alt="Foto de perfil" class="rounded-circle profile-img mb-3">
                    <h2><?= htmlspecialchars($usuario['nombre']) ?></h2>
                    <p class="text-muted"><?= htmlspecialchars($usuario['email']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Menú lateral -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-body profile-nav p-0">
                        <div class="list-group list-group-flush">
                            <?php 
                            // Determinar qué pestaña debe estar activa
                            if (isset($_SESSION['active_tab'])) {
                                $active_tab = $_SESSION['active_tab'];
                                // Limpiar la variable de sesión después de usarla
                                unset($_SESSION['active_tab']);
                            } elseif (isset($_SESSION['errores_password'])) {
                                // Si hay errores de contraseña, activar la pestaña de configuración
                                $active_tab = 'configuracion';
                            } else {
                                $active_tab = 'perfil';
                            }
                            ?>
                            <a href="#perfil" class="list-group-item list-group-item-action <?php if ($active_tab === 'perfil') { echo 'active'; } else { echo ''; } ?>" data-bs-toggle="list">
                                <i class="fas fa-user me-2"></i>Mi Perfil
                            </a>
                            <a href="#eventos" class="list-group-item list-group-item-action <?php if ($active_tab === 'eventos') { echo 'active'; } else { echo ''; } ?>" data-bs-toggle="list">
                                <i class="fas fa-calendar-alt me-2"></i>Mis Eventos
                                <span class="badge bg-primary rounded-pill float-end"><?= count($eventos) ?></span>
                            </a>
                            <a href="#grupos" class="list-group-item list-group-item-action <?php if ($active_tab === 'grupos') { echo 'active'; } else { echo ''; } ?>" data-bs-toggle="list">
                                <i class="fas fa-users me-2"></i>Mis Grupos
                                <span class="badge bg-primary rounded-pill float-end"><?= count($grupos) ?></span>
                            </a>
                            <a href="#configuracion" class="list-group-item list-group-item-action <?php if ($active_tab === 'configuracion') { echo 'active'; } else { echo ''; } ?>" data-bs-toggle="list">
                                <i class="fas fa-cog me-2"></i>Configuración
                            </a>
                            <a href="index.php?page=logout" class="list-group-item list-group-item-action text-danger">
                                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contenido principal -->
            <div class="col-md-8">
                <div class="tab-content">
                    <!-- Pestaña de Perfil -->
                    <div class="tab-pane fade <?php if ($active_tab === 'perfil') { echo 'show active'; } else { echo ''; } ?>" id="perfil">
                        <div class="card shadow-sm form-section">
                            <div class="card-header">
                                <h4 class="mb-0"><i class="fas fa-user-edit me-2"></i>Editar Perfil</h4>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_SESSION['errores_perfil'])): ?>
                                    <div class="alert alert-danger">
                                        <ul class="mb-0">
                                            <?php foreach ($_SESSION['errores_perfil'] as $error): ?>
                                                <li><?= htmlspecialchars($error) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <?php unset($_SESSION['errores_perfil']); ?>
                                <?php endif; ?>
                                
                                <?php if (isset($_SESSION['mensaje'])): ?>
                                    <div class="alert alert-<?= $_SESSION['mensaje']['tipo'] ?>">
                                        <?= htmlspecialchars($_SESSION['mensaje']['texto']) ?>
                                    </div>
                                    <?php unset($_SESSION['mensaje']); ?>
                                <?php endif; ?>
                                
                                <form action="index.php?page=actualizar-perfil" method="POST">
                                    <div class="row mb-3">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nombre de Usuario</label>
                                            <input type="text" class="form-control" name="nombre_completo" value="<?= htmlspecialchars($usuario['nombre']) ?>">
                                            <div class="form-text">Tu nombre de usuario será visible para otros usuarios.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Correo Electrónico</label>
                                            <input type="email" class="form-control" value="<?= htmlspecialchars($usuario['email']) ?>" disabled>
                                            <div class="form-text">El correo electrónico no se puede cambiar.</div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Teléfono</label>
                                        <input type="tel" class="form-control" name="telefono" value="<?php 
                                            if (isset($usuario_modelo->telefono)) {
                                                echo htmlspecialchars($usuario_modelo->telefono);
                                            } else {
                                                echo '';
                                            }
                                        ?>" pattern="[0-9]{9}">
                                        <div class="form-text">Formato: 9 dígitos sin espacios ni guiones.</div>
                                    </div>
                                    <!-- La sección de biografía ha sido eliminada -->
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pestaña de Eventos -->
                    <div class="tab-pane fade <?php if ($active_tab === 'eventos') { echo 'show active'; } else { echo ''; } ?>" id="eventos">
                        <div class="card shadow-sm">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Mis Eventos</h5>
                                <a href="index.php?page=crear-evento" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus me-1"></i>Crear Evento
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($eventos)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No tienes eventos próximos.</p>
                                        <a href="index.php?page=crear-evento" class="btn btn-outline-primary mt-2">
                                            <i class="fas fa-plus me-2"></i>Crear tu primer evento
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($eventos as $evento): ?>
                                            <div class="list-group-item list-group-item-action event-card border-0 mb-3 p-0">
                                                <div class="card">
                                                    <div class="card-header d-flex justify-content-between align-items-center">
                                                        <h6 class="mb-0"><?= htmlspecialchars($evento['titulo']) ?></h6>
                                                        <span class="badge bg-<?php if ($evento['rol'] === 'creador') { echo 'success'; } else { echo 'primary'; } ?>">
                                                            <?php if ($evento['rol'] === 'creador') { echo 'Organizador'; } else { echo 'Participante'; } ?>
                                                        </span>
                                                    </div>
                                                    <div class="card-body">
                                                        <p class="card-text"><?= htmlspecialchars(substr($evento['descripcion'], 0, 100)) ?>...</p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($evento['ubicacion']) ?>
                                                            </small>
                                                            <small class="text-muted">
                                                                <i class="fas fa-clock me-1"></i> <?php if (isset($evento['fecha_hora'])) { echo date('d/m/Y H:i', strtotime($evento['fecha_hora'])); } else { echo 'Fecha no disponible'; } ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="card-footer bg-white">
                                                        <a href="index.php?page=evento&id=<?= $evento['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye me-1"></i>Ver detalles
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pestaña de Grupos -->
                    <div class="tab-pane fade <?php if ($active_tab === 'grupos') { echo 'show active'; } else { echo ''; } ?>" id="grupos">
                        <div class="card shadow-sm">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Mis Grupos</h5>
                                <a href="index.php?page=crear-grupo" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus me-1"></i>Crear Grupo
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($grupos)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No perteneces a ningún grupo todavía.</p>
                                        <a href="index.php?page=crear-grupo" class="btn btn-outline-primary mt-2">
                                            <i class="fas fa-plus me-2"></i>Crear tu primer grupo
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($grupos as $grupo): ?>
                                            <div class="col-md-6 mb-4">
                                                <div class="card group-card h-100">
                                                    <div class="card-header d-flex justify-content-between align-items-center">
                                                        <h6 class="mb-0"><?= htmlspecialchars($grupo['nombre']) ?></h6>
                                                        <span class="badge bg-<?php if ($grupo['rol'] === 'admin') { echo 'success'; } else { echo 'primary'; } ?>">
                                                            <?php if ($grupo['rol'] === 'admin') { echo 'Administrador'; } else { echo 'Miembro'; } ?>
                                                        </span>
                                                    </div>
                                                    <div class="card-body">
                                                        <p class="card-text"><?= htmlspecialchars(substr($grupo['descripcion'], 0, 100)) ?>...</p>
                                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                                            <small class="text-muted">
                                                                <i class="fas fa-lock<?php if (isset($grupo['es_publico']) && $grupo['es_publico'] == 1) { echo '-open'; } else { echo ''; } ?> me-1"></i>
                                                                <?php if (isset($grupo['es_publico']) && $grupo['es_publico'] == 1) { echo 'Público'; } else { echo 'Privado'; } ?>
                                                            </small>
                                                            <a href="index.php?page=grupo&id=<?= $grupo['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-eye me-1"></i>Ver grupo
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pestaña de Configuración -->
                    <div class="tab-pane fade <?php if ($active_tab === 'configuracion') { echo 'show active'; } else { echo ''; } ?>" id="configuracion">
                        <div class="card shadow-sm form-section">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-key me-2"></i>Cambiar Contraseña</h5>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_SESSION['errores_password'])): ?>
                                    <div class="alert alert-danger">
                                        <ul class="mb-0">
                                            <?php foreach ($_SESSION['errores_password'] as $error): ?>
                                                <li><?= htmlspecialchars($error) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <?php unset($_SESSION['errores_password']); ?>
                                <?php endif; ?>
                                
                                <?php if (isset($_SESSION['mensaje_password'])): ?>
                                    <div class="alert alert-<?php echo $_SESSION['mensaje_password']['tipo']; ?>">
                                        <?php echo htmlspecialchars($_SESSION['mensaje_password']['texto']); ?>
                                    </div>
                                    <?php unset($_SESSION['mensaje_password']); ?>
                                <?php endif; ?>
                                
                                <form action="index.php?page=cambiar-password" method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Contraseña actual</label>
                                        <input type="password" class="form-control" name="password_actual" required>
                                        <div class="form-text">Ingresa tu contraseña actual para verificar tu identidad.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nueva contraseña</label>
                                        <input type="password" class="form-control" name="nueva_password" required>
                                        <div class="form-text">La contraseña debe tener al menos 8 caracteres, incluyendo mayúsculas, minúsculas y números.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirmar nueva contraseña</label>
                                        <input type="password" class="form-control" name="confirmar_password" required>
                                    </div>
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Actualizar Contraseña
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                </div>
            </div>
        </div>
        </div>
    </main>

    <?php include 'Vista/includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script personalizado para corregir problemas con los desplegables -->
    <script src="CSS/dropdown-fix.js"></script>
    
    <script>
        // Activar pestañas
        document.addEventListener('DOMContentLoaded', function() {
            const triggerTabList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="list"]'))
            triggerTabList.forEach(function (triggerEl) {
                const tabTrigger = new bootstrap.Tab(triggerEl);
                
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault();
                    tabTrigger.show();
                });
            });
        });
    </script>
</body>
</html>
