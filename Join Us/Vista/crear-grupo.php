<?php
/**
 * Vista de Creación de Grupos - Join Us
 *
 * Este archivo implementa el formulario para crear nuevos grupos en la aplicación.
 * Permite a los usuarios definir el nombre, descripción y tipo de grupo (público o privado).
 * El usuario que crea el grupo se convierte automáticamente en su administrador.
 *
 * La vista incluye validación de campos y persistencia de datos en caso de errores
 * de validación para mejorar la experiencia de usuario.
 */

/**
 * Verificación de autenticación
 * 
 * Solo los usuarios autenticados pueden crear grupos
 * Si no hay sesión activa, se redirige al login
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit(); // Detiene la ejecución del script tras la redirección
}

/**
 * Recuperación de datos del formulario en caso de error
 * 
 * Si hubo errores de validación, se recuperan los datos previamente enviados
 * para repoblar el formulario y evitar que el usuario tenga que volver a escribirlos
 */
if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
} else {
    $form_data = null; // Valor nulo por defecto si no hay datos previos
}
unset($_SESSION['form_data']); // Limpiar la variable de sesión después de usarla

/**
 * Configuración de la página
 * 
 * Se establece el título de la página para el elemento <title> del HTML
 * y otras configuraciones generales
 */
$titulo_pagina = "Crear Grupo - Join Us";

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
    $include_path = 'Vista/includes/';
}

// Incluir el header
include $include_path . 'header.php';
?>

    <main class="flex-grow-1">
        <div class="container py-5">
            <section class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <article class="card shadow group-card">
                        <header class="card-header text-center">
                            <h1 class="h4 mb-0"><i class="fas fa-users me-2"></i>Crear Nuevo Grupo</h1>
                        </header>
                        <div class="card-body">
                            <?php if (isset($_SESSION['error_grupo'])): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?php 
                                    if (is_array($_SESSION['error_grupo'])) {
                                        echo implode('<br>', $_SESSION['error_grupo']);
                                    } else {
                                        echo $_SESSION['error_grupo'];
                                    }
                                    unset($_SESSION['error_grupo']);
                                    ?>
                                </div>
                            <?php endif; ?>

                            <form action="index.php?page=procesar-grupo" method="POST">
                                <fieldset>
                                    <legend class="visually-hidden">Información básica del grupo</legend>
                                    <div class="mb-3">
                                        <label for="nombre" class="form-label">Nombre del Grupo</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-users"></i></span>
                                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                                   value="<?php if (isset($form_data['nombre'])) { echo htmlspecialchars($form_data['nombre']); } else { echo ''; } ?>" required>
                                        </div>
                                        <div class="form-text">Elige un nombre descriptivo para tu grupo.</div>
                                    </div>
                                </fieldset>
                                
                                <fieldset>
                                    <legend class="visually-hidden">Descripción del grupo</legend>
                                    <div class="mb-3">
                                        <label for="descripcion" class="form-label">Descripción</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-align-left"></i></span>
                                            <textarea class="form-control" id="descripcion" name="descripcion" 
                                                      rows="3" required><?php if (isset($form_data['descripcion'])) { echo htmlspecialchars($form_data['descripcion']); } else { echo ''; } ?></textarea>
                                        </div>
                                        <div class="form-text">Describe el propósito y las actividades de tu grupo.</div>
                                    </div>
                                </fieldset>
                                
                                <fieldset>
                                    <legend class="visually-hidden">Configuración de privacidad</legend>
                                    <div class="mb-3">
                                        <label for="tipo" class="form-label">Tipo de Grupo</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <select class="form-select" id="tipo" name="tipo" required>
                                                <option value="publico" <?php if (isset($form_data['tipo']) && $form_data['tipo'] === 'publico') { echo 'selected'; } else { echo ''; } ?>>Público</option>
                                                <option value="privado" <?php if (isset($form_data['tipo']) && $form_data['tipo'] === 'privado') { echo 'selected'; } else { echo ''; } ?>>Privado</option>
                                            </select>
                                        </div>
                                        <div class="form-text">
                                            <strong>Público:</strong> Cualquiera puede ver y unirse al grupo.<br>
                                            <strong>Privado:</strong> Solo los miembros invitados pueden unirse.
                                        </div>
                                    </div>
                                </fieldset>
                                
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Crear Grupo
                                    </button>
                                    <a href="index.php?page=principal" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </main>

<?php include $include_path . 'footer.php'; ?>
