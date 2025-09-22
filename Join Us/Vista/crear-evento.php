<?php
/**
 * Vista de Creación de Eventos - Join Us
 *
 * Este archivo implementa el formulario para crear nuevos eventos asociados a grupos.
 * Permite a los usuarios definir título, descripción, fechas, ubicación y otros
 * detalles del evento. Solo los miembros de un grupo pueden crear eventos en él.
 *
 * La vista incluye validación de campos, selección de fechas mediante calendario
 * y persistencia de datos en caso de errores de validación.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden crear eventos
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
$titulo_pagina = "Crear Evento - Join Us";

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

// Incluir configuración de la base de datos y modelos
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Grupo.php';

// Obtener datos del formulario si hay errores
if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
} else {
    $form_data = null;
}
unset($_SESSION['form_data']);

// Conectar a la base de datos y obtener los grupos del usuario
try {
    $database = new Database();
    $db = $database->connect();
    
    // Crear instancia del modelo de grupo
    $grupo = new \Modelo\Grupo($db);
    
    // Obtener grupos del usuario
    $grupos = $grupo->obtenerPorUsuario($_SESSION['usuario']['id']);
    
    // Si no hay grupos, intentamos obtenerlos directamente de la base de datos
    if (empty($grupos)) {
        // Consulta directa para obtener los grupos del usuario
        $query = "SELECT g.* FROM grupos g 
                JOIN usuario_grupo ug ON g.id = ug.grupo_id 
                WHERE ug.usuario_id = :usuario_id AND g.activo = 1
                ORDER BY g.nombre";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $_SESSION['usuario']['id']);
        $stmt->execute();
        $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Si aún no hay grupos, intentamos obtener los grupos creados por el usuario
        if (empty($grupos)) {
            $query = "SELECT * FROM grupos WHERE creador_id = :creador_id AND activo = 1 ORDER BY nombre";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':creador_id', $_SESSION['usuario']['id']);
            $stmt->execute();
            $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    // Depuración: Registrar la cantidad de grupos encontrados
    error_log("Grupos encontrados para el usuario {$_SESSION['usuario']['id']}: " . count($grupos));
    foreach ($grupos as $g) {
        error_log("Grupo ID: {$g['id']}, Nombre: {$g['nombre']}, Creador: {$g['creador_id']}");
    }
} catch (PDOException $e) {
    $grupos = [];
    error_log("Error al cargar grupos en crear-evento.php: " . $e->getMessage());
    $_SESSION['error_evento'] = ["Error al cargar los grupos: " . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Evento - Join Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <?php include 'Vista/includes/header.php'; ?>

    <main class="flex-grow-1">
        <div class="container py-5">
            <section class="row justify-content-center">
                <div class="col-md-8 col-lg-8">
                    <article class="card shadow event-card">
                        <header class="card-header text-center">
                            <h1 class="h4 mb-0"><i class="fas fa-calendar-plus me-2"></i>Crear Nuevo Evento</h1>
                        </header>
                        <div class="card-body">
                            <?php if (isset($_SESSION['error_evento'])): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?php 
                                    if (is_array($_SESSION['error_evento'])) {
                                        echo implode('<br>', $_SESSION['error_evento']);
                                    } else {
                                        echo $_SESSION['error_evento'];
                                    }
                                    unset($_SESSION['error_evento']);
                                    ?>
                                </div>
                            <?php endif; ?>

                            <form action="index.php?page=procesar-evento" method="POST" id="formEvento">
                                <fieldset>
                                    <legend class="visually-hidden">Información básica del evento</legend>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="titulo" class="form-label">Título del Evento</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-heading"></i></span>
                                                <input type="text" class="form-control" id="titulo" name="titulo" 
                                                       value="<?php if (isset($form_data['titulo'])) { echo htmlspecialchars($form_data['titulo']); } else { echo ''; } ?>" required>
                                             </div>
                                             <div class="form-text">Elige un título descriptivo para tu evento.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="grupo_id" class="form-label">Grupo</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-users"></i></span>
                                                <select class="form-select" id="grupo_id" name="grupo_id" required>
                                                    <option value="">Selecciona un grupo</option>
                                                    <?php if (!empty($grupos)): ?>
                                                        <?php foreach ($grupos as $g): ?>
                                                            <option value="<?= $g['id'] ?>" <?php if (isset($form_data['grupo_id']) && $form_data['grupo_id'] == $g['id']) { echo 'selected'; } else { echo ''; } ?>>
                                                                <?= htmlspecialchars($g['nombre']) ?>
                                                                <?php if (isset($g['creador_id']) && $g['creador_id'] == $_SESSION['usuario']['id']): ?>
                                                                    (Creador)
                                                                <?php endif; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <?php
                                                        // Intentar obtener grupos creados por el usuario directamente
                                                        $query = "SELECT * FROM grupos WHERE creador_id = :creador_id AND activo = 1 ORDER BY nombre";
                                                        $stmt = $db->prepare($query);
                                                        $stmt->bindParam(':creador_id', $_SESSION['usuario']['id']);
                                                        $stmt->execute();
                                                        $grupos_creados = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                        
                                                        if (!empty($grupos_creados)):
                                                        ?>
                                                            <?php foreach ($grupos_creados as $g): ?>
                                                                <option value="<?= $g['id'] ?>" <?php if (isset($form_data['grupo_id']) && $form_data['grupo_id'] == $g['id']) { echo 'selected'; } else { echo ''; } ?>>
                                                                    <?= htmlspecialchars($g['nombre']) ?> (Creador)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <option value="" disabled>No perteneces a ningún grupo</option>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                            <div class="form-text">Selecciona el grupo al que pertenecerá este evento.</div>
                                        </div>
                                    </div>
                                </fieldset>
                                
                                <fieldset>
                                    <legend class="visually-hidden">Descripción del evento</legend>
                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">Descripción</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-align-left"></i></span>
                                            <textarea class="form-control" id="descripcion" name="descripcion" 
                                                       rows="3" required><?php if (isset($form_data['descripcion'])) { echo htmlspecialchars($form_data['descripcion']); } else { echo ''; } ?></textarea>
                                         </div>
                                         <div class="form-text">Describe los detalles y el propósito del evento.</div>
                                    </div>
                                </fieldset>
                                
                                <fieldset>
                                    <legend class="visually-hidden">Fecha y hora del evento</legend>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="fecha_inicio" class="form-label">Fecha y Hora de Inicio</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-calendar-day"></i></span>
                                                <input type="datetime-local" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                                        value="<?php if (isset($form_data['fecha_inicio'])) { echo htmlspecialchars($form_data['fecha_inicio']); } else { echo ''; } ?>" required>
                                             </div>
                                             <div class="form-text">Indica cuándo comenzará el evento.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="fecha_fin" class="form-label">Fecha y Hora de Finalización</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-calendar-check"></i></span>
                                                <input type="datetime-local" class="form-control" id="fecha_fin" name="fecha_fin" 
                                                       value="<?php if (isset($form_data['fecha_fin'])) { echo htmlspecialchars($form_data['fecha_fin']); } else { echo ''; } ?>" required>
                                             </div>
                                             <div class="form-text">Indica cuándo finalizará el evento.</div>
                                        </div>
                                    </div>
                                </fieldset>
                                
                                <fieldset>
                                    <legend class="visually-hidden">Detalles adicionales</legend>
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <label for="ubicacion" class="form-label">Ubicación</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                                <input type="text" class="form-control" id="ubicacion" name="ubicacion" 
                                                       value="<?php if (isset($form_data['ubicacion'])) { echo htmlspecialchars($form_data['ubicacion']); } else { echo ''; } ?>" required>
                                            </div>
                                            <div class="form-text">Especifica dónde se realizará el evento.</div>
                                        </div>
                                    </div>
                                </fieldset>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                    <a href="index.php?page=principal" class="btn btn-outline-secondary me-md-2">
                                        <i class="fas fa-times me-2"></i>Cancelar
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-calendar-plus me-2"></i>Crear Evento
                                    </button>
                                </div>
                            </form>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
    
    <!-- Scripts específicos de esta página -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Inicializar Flatpickr para los campos de fecha
        flatpickr("#fecha_inicio", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            time_24hr: true,
            minDate: "today",
            locale: {
                firstDayOfWeek: 1 // 1 representa lunes (0 es domingo)
            }
        });
        
        flatpickr("#fecha_fin", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            time_24hr: true,
            minDate: "today",
            locale: {
                firstDayOfWeek: 1 // 1 representa lunes (0 es domingo)
            }
        });
    </script>
</body>
</html>
