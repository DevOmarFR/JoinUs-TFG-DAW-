<?php
/**
 * Vista de Detalle de Evento - Join Us
 *
 * Este archivo implementa la página de visualización detallada de un evento específico.
 * Muestra toda la información del evento: título, descripción, fechas, ubicación,
 * grupo al que pertenece y creador. También proporciona opciones para editar o eliminar
 * el evento si el usuario tiene los permisos adecuados.
 *
 * La vista incluye validación de permisos y comprobación de membresía en el grupo
 * al que pertenece el evento para determinar qué acciones puede realizar el usuario.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden ver detalles de eventos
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
 * y los modelos que se utilizarán para obtener información del evento y su grupo
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Evento.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

/**
 * Validación del ID de evento
 * 
 * Se verifica que se haya proporcionado un ID de evento válido
 * en la URL mediante el parámetro GET 'id'
 */
if (isset($_GET['id'])) {
    $evento_id = (int)$_GET['id']; // Conversión explícita a entero para prevenir inyección SQL
} else {
    $evento_id = 0; // Valor inválido por defecto
}

/**
 * Verificación de validez del ID
 * 
 * Si el ID no es válido (0 o negativo), se muestra un mensaje de error
 * y se redirige al usuario a su perfil
 */
if ($evento_id <= 0) {
    $_SESSION['error'] = "ID de evento no válido.";
    header('Location: index.php?page=perfil');
    exit(); // Detiene la ejecución del script tras la redirección
}

// Conectar a la base de datos y obtener datos del evento
try {
    $database = new Database();
    $db = $database->connect();
    
    // Obtener datos del evento
    $evento_modelo = new \Modelo\Evento($db);
    if (!$evento_modelo->obtenerPorId($evento_id)) {
        $_SESSION['error'] = "El evento no existe o ha sido eliminado.";
        header('Location: index.php?page=perfil');
        exit();
    }
    
    // Obtener datos del grupo al que pertenece el evento
    $grupo_modelo = new \Modelo\Grupo($db);
    $grupo_modelo->obtenerPorId($evento_modelo->grupo_id);
    
    // Verificar si el usuario tiene acceso al evento (es miembro del grupo)
    $usuario_id = $_SESSION['usuario']['id'];
    $es_miembro = $grupo_modelo->esMiembro($usuario_id);
    
    if (!$es_miembro && $evento_modelo->creador_id != $usuario_id) {
        $_SESSION['error'] = "No tienes permiso para ver este evento.";
        header('Location: index.php?page=perfil');
        exit();
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener los datos del evento: " . $e->getMessage();
    header('Location: index.php?page=perfil');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($evento_modelo->titulo) ?> - Join Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include 'Vista/includes/header.php'; ?>
    
    <main class="flex-grow-1">

    <div class="container py-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><?= htmlspecialchars($evento_modelo->titulo) ?></h4>
                        <span class="badge bg-<?php if ($evento_modelo->creador_id == $usuario_id) { echo 'success'; } else { echo 'primary'; } ?>">
                            <?php if ($evento_modelo->creador_id == $usuario_id) { echo 'Organizador'; } else { echo 'Participante'; } ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <h5 class="mb-3">Detalles del evento</h5>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p><i class="fas fa-users me-2"></i><strong>Grupo:</strong> 
                                        <a href="index.php?page=detalle-grupo&id=<?= $grupo_modelo->id ?>"><?= htmlspecialchars($grupo_modelo->nombre) ?></a>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p><i class="fas fa-user me-2"></i><strong>Organizador:</strong> 
                                        <?php
                                        if ($evento_modelo->creador_id == $usuario_id) {
                                            echo 'Tú';
                                        } else {
                                            // Obtener el nombre del organizador desde la base de datos
                                            $query_organizador = "SELECT nombre_completo FROM usuarios WHERE id = :creador_id";
                                            $stmt_organizador = $db->prepare($query_organizador);
                                            $stmt_organizador->bindParam(':creador_id', $evento_modelo->creador_id);
                                            $stmt_organizador->execute();
                                            $organizador = $stmt_organizador->fetch(PDO::FETCH_ASSOC);
                                            if ($organizador) {
                                                echo htmlspecialchars($organizador['nombre_completo']);
                                            } else {
                                                echo 'Organizador desconocido';
                                            }
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <p><i class="fas fa-calendar-alt me-2"></i><strong>Fecha y hora:</strong> 
                                        <?= date('d/m/Y H:i', strtotime($evento_modelo->fecha_inicio)) ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <?php if (!empty($evento_modelo->fecha_fin)): ?>
                                    <p><i class="fas fa-clock me-2"></i><strong>Finaliza:</strong> 
                                        <?= date('d/m/Y H:i', strtotime($evento_modelo->fecha_fin)) ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <p><i class="fas fa-map-marker-alt me-2"></i><strong>Ubicación:</strong> 
                                    <?= htmlspecialchars($evento_modelo->ubicacion) ?>
                                </p>
                            </div>
                            <div class="mb-3">
                                <h6>Descripción:</h6>
                                <p class="text-muted"><?= nl2br(htmlspecialchars($evento_modelo->descripcion)) ?></p>
                            </div>
                        </div>
                        
                        <?php 
                        // Verificar si el usuario es administrador del grupo
                        $query = "SELECT es_administrador FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':usuario_id', $usuario_id);
                        $stmt->bindParam(':grupo_id', $evento_modelo->grupo_id);
                        $stmt->execute();
                        
                        $es_admin = false;
                        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $es_admin = (bool)$row['es_administrador'];
                        }
                        
                        if ($es_admin): ?>
                        <div class="mt-4 border-top pt-4">
                            <h5 class="mb-3">Opciones de administrador</h5>
                            <div class="d-flex gap-2">
                                <a href="index.php?page=editar-evento&id=<?= $evento_modelo->id ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit me-1"></i>Editar evento
                                </a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminarEventoModal">
                                    <i class="fas fa-trash-alt me-1"></i>Eliminar evento
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <!-- El botón 'Volver a mi perfil' ha sido eliminado -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($es_admin): ?>
    <!-- Modal para eliminar evento -->
    <div class="modal fade" id="eliminarEventoModal" tabindex="-1" aria-labelledby="eliminarEventoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eliminarEventoModalLabel">Confirmar eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar este evento? Esta acción no se puede deshacer.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <a href="index.php?page=eliminar-evento&id=<?= $evento_modelo->id ?>" class="btn btn-danger">Eliminar evento</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    </main>

    <?php include 'Vista/includes/footer.php'; ?>
</body>
</html>
