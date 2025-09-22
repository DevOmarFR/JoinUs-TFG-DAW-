<?php
/**
 * Página de inicio de sesión - Join Us
 *
 * Este archivo gestiona el formulario de inicio de sesión de usuarios existentes.
 * Implementa verificación de autenticación previa, recuperación de errores de intentos
 * anteriores y persistencia del email para mejorar la experiencia de usuario.
 */

/**
 * Verificación de sesión activa
 * 
 * Si existe una sesión de usuario, se redirecciona a la página principal
 * para evitar inicios de sesión innecesarios cuando el usuario ya está autenticado
 */
if (isset($_SESSION['usuario'])) {
    header('Location: index.php?page=principal');
    exit(); // Detiene la ejecución del script tras la redirección
}

/**
 * Recuperación de mensajes de error de intentos previos de inicio de sesión
 * 
 * Este bloque gestiona la persistencia de errores entre peticiones HTTP
 * permitiendo mostrar al usuario los problemas encontrados en el formulario
 */
if (isset($_SESSION['error_login'])) {
    $error_login = $_SESSION['error_login'];
} else {
    $error_login = null; // Valor nulo por defecto si no hay errores
}

/**
 * Recuperación del email utilizado en intentos previos
 * 
 * Mejora la experiencia de usuario al mantener el email ya introducido
 * en caso de error, evitando que tenga que volver a escribirlo
 */
if (isset($_SESSION['email_anterior'])) {
    $email_anterior = $_SESSION['email_anterior'];
} else {
    $email_anterior = ''; // Cadena vacía por defecto
}

/**
 * Limpieza de variables de sesión
 * 
 * Se eliminan las variables de sesión después de utilizarlas para evitar
 * que persistan entre diferentes visitas a la página de inicio de sesión
 */
unset($_SESSION['error_login'], $_SESSION['email_anterior']);

// Establecer el título de la página
$titulo_pagina = "Iniciar Sesión - Join Us";

// Determinar la ruta base para los includes
$include_path = '';
if (strpos($_SERVER['REQUEST_URI'], '/TFG/Join%20Us/') !== false || 
    strpos($_SERVER['REQUEST_URI'], '/TFG/Join Us/') !== false) {
    // Estamos en el servidor XAMPP
    $include_path = 'Vista/includes/';
} else {
    // Estamos en el servidor PHP integrado
    $include_path = 'Vista/includes/';
}

// Incluir el header
include $include_path . 'header.php';
?>
    <main class="flex-grow-1">
        <div class="container py-5">
            <section class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <article class="card shadow-sm form-section">
                        <header class="card-header text-center">
                            <h1 class="h4 mb-0"><i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión</h1>
                        </header>
                        <div class="card-body">
                            <?php if ($error_login): ?>
                                <div class="alert alert-danger">
                                    <?php 
                                    if (is_array($error_login)) {
                                        echo implode('<br>', $error_login);
                                    } else {
                                        echo $error_login;
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <form action="index.php?page=login" method="POST">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Correo Electrónico</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($email_anterior); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Contraseña</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                </div>
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                                    </button>
                                </div>
                            </form>
                        </div>
                        <footer class="card-footer text-center">
                            <p class="mb-0">¿No tienes cuenta? <a href="index.php?page=registro">Regístrate aquí</a></p>
                        </footer>
                    </article>
                </div>
            </section>
        </div>
    </main>
<?php include $include_path . 'footer.php'; ?>
