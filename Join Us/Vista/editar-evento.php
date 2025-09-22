<?php
/**
 * Vista de Edición de Eventos - Join Us
 *
 * Este archivo implementa el formulario para modificar eventos existentes.
 * Permite a los administradores del grupo actualizar título, descripción, fechas,
 * ubicación y otros detalles de un evento creado previamente.
 *
 * La vista incluye validación de permisos (solo administradores pueden editar),
 * recuperación de datos actuales del evento y validación de campos del formulario.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden editar eventos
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
 * y los modelos que se utilizarán para obtener y modificar el evento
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
    
    // Verificar si el usuario es administrador del grupo
    $usuario_id = $_SESSION['usuario']['id'];
    $grupo_id = $evento_modelo->grupo_id;
    
    // Verificar directamente en la base de datos si el usuario es administrador del grupo
    $query = "SELECT es_administrador FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':usuario_id', $usuario_id);
    $stmt->bindParam(':grupo_id', $grupo_id);
    $stmt->execute();
    
    $es_admin = false;
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $es_admin = (bool)$row['es_administrador'];
    }
    
    // Si no es administrador, redirigir con mensaje de error
    if (!$es_admin) {
        $_SESSION['error'] = "No tienes permiso para editar este evento. Solo los administradores del grupo pueden editarlo.";
        header('Location: index.php?page=evento&id=' . $evento_id);
        exit();
    }
    
    // Obtener grupos del usuario para el selector
    $grupo_modelo = new \Modelo\Grupo($db);
    $grupos = $grupo_modelo->obtenerPorUsuario($usuario_id);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener los datos del evento: " . $e->getMessage();
    header('Location: index.php?page=perfil');
    exit();
}

// Recuperar datos del formulario si hay errores
// Obtener datos del formulario si existen
if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
} else {
    $form_data = null;
}
unset($_SESSION['form_data']);

// Recuperar errores si existen
// Obtener errores si existen
if (isset($_SESSION['errores'])) {
    $errores = $_SESSION['errores'];
} else {
    $errores = [];
}
unset($_SESSION['errores']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Evento - Join Us</title>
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
                    <div class="card-header">
                        <h4 class="mb-0">Editar Evento</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errores)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errores as $error): ?>
                                        <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form action="index.php?page=editar-evento-post" method="POST">
                            <input type="hidden" name="evento_id" value="<?= $evento_id ?>">
                            
                            <div class="mb-3">
                                <label for="titulo" class="form-label">Título del evento *</label>
                                <input type="text" class="form-control" id="titulo" name="titulo" required 
                                    value="<?php if (isset($form_data['titulo'])) { echo htmlspecialchars($form_data['titulo']); } else { echo htmlspecialchars($evento_modelo->titulo); } ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="4"><?php if (isset($form_data['descripcion'])) { echo htmlspecialchars($form_data['descripcion']); } else { echo htmlspecialchars($evento_modelo->descripcion); } ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="grupo_id" class="form-label">Grupo *</label>
                                <select class="form-select" id="grupo_id" name="grupo_id" required>
                                    <option value="">Selecciona un grupo</option>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <option value="<?= $grupo['id'] ?>" <?php if ((isset($form_data['grupo_id']) && $form_data['grupo_id'] == $grupo['id']) || $evento_modelo->grupo_id == $grupo['id']) { echo 'selected'; } else { echo ''; } ?>>
                                            <?= htmlspecialchars($grupo['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="fecha_hora" class="form-label">Fecha y hora de inicio *</label>
                                    <input type="datetime-local" class="form-control" id="fecha_hora" name="fecha_hora" required 
                                        value="<?php if (isset($form_data['fecha_hora'])) { echo $form_data['fecha_hora']; } else { echo date('Y-m-d\TH:i', strtotime($evento_modelo->fecha_inicio)); } ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="fecha_fin" class="form-label">Fecha y hora de finalización</label>
                                    <input type="datetime-local" class="form-control" id="fecha_fin" name="fecha_fin" 
                                        value="<?php 
                                        if (isset($form_data['fecha_fin'])) { 
                                            echo $form_data['fecha_fin']; 
                                        } else { 
                                            if (empty($evento_modelo->fecha_fin)) {
                                                echo '';
                                            } else {
                                                echo date('Y-m-d\TH:i', strtotime($evento_modelo->fecha_fin));
                                            }
                                        } 
                                        ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="ubicacion" class="form-label">Ubicación</label>
                                <input type="text" class="form-control" id="ubicacion" name="ubicacion" 
                                    value="<?php if (isset($form_data['ubicacion'])) { echo htmlspecialchars($form_data['ubicacion']); } else { echo htmlspecialchars($evento_modelo->ubicacion); } ?>">
                            </div>
                            
                            <div class="d-flex justify-content-between mt-4">
                                <a href="index.php?page=evento&id=<?= $evento_id ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>Guardar cambios
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>

    <?php include 'Vista/includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Scripts para el selector de fecha -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Inicializar Flatpickr para los campos de fecha
        flatpickr("#fecha_hora", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            time_24hr: true,
            locale: {
                firstDayOfWeek: 1 // 1 representa lunes (0 es domingo)
            }
        });
        
        flatpickr("#fecha_fin", {
            enableTime: true,
            dateFormat: "Y-m-d H:i",
            time_24hr: true,
            locale: {
                firstDayOfWeek: 1 // 1 representa lunes (0 es domingo)
            }
        });
    </script>
</body>
</html>
