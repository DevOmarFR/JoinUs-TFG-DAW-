        </main>

        <?php
/**
 * Componente Footer - Join Us
 *
 * Este archivo implementa el pie de página común para todas las páginas de la aplicación.
 * Incluye:
 * - Información de contacto y enlaces rápidos
 * - Copyright y créditos
 * - Carga de scripts JavaScript comunes
 * - Sistema de gestión de notificaciones en tiempo real (para usuarios autenticados)
 *
 * El footer se encarga de cargar todos los scripts necesarios para el funcionamiento
 * de la aplicación, incluyendo Bootstrap, Flatpickr para selectores de fecha, y
 * scripts personalizados para la gestión de notificaciones mediante AJAX.
 */
?>
        <footer class="bg-dark text-white py-4 mt-4">
            <div class="container">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <h5>Join Us</h5>
                        <p class="text-muted">Conectando personas a través de intereses comunes.</p>
                    </div>
                    <div class="col-md-4 mb-3">
                        <h5>Enlaces Rápidos</h5>
                        <ul class="list-unstyled">
                            <li><a href="index.php?page=principal">Inicio</a></li>
                            <li><a href="#">Acerca de</a></li>
                            <li><a href="#">Términos de Servicio</a></li>
                            <li><a href="#">Política de Privacidad</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5>Contacto</h5>
                        <ul class="list-unstyled text-muted">
                            <li><i class="fas fa-envelope me-2"></i> ofermoseller@gmail.com</li>
                            <li><i class="fas fa-phone me-2"></i> +34 609 76 33 80</li>
                            <li class="mt-2">
                                <a href="#" class="social-icon me-2"><i class="fab fa-facebook-f"></i></a>
                                <a href="#" class="social-icon me-2"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="social-icon me-2"><i class="fab fa-instagram"></i></a>
                                <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                            </li>
                        </ul>
                    </div>
                </div>
                <hr class="bg-secondary">
                <div class="text-center">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> Join Us. Todos los derechos reservados.</p>
                </div>
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
        
        <?php if (isset($_SESSION['usuario'])): ?>
        <!-- Script para gestionar las notificaciones -->
        <script>
            // Función para cargar las notificaciones
            function cargarNotificaciones() {
                fetch('index.php?page=obtener-notificaciones', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar el contador de notificaciones no leídas
                        const contadorNotificaciones = document.getElementById('contador-notificaciones');
                        if (data.no_leidas > 0) {
                            contadorNotificaciones.textContent = data.no_leidas;
                            contadorNotificaciones.style.display = 'block';
                        } else {
                            contadorNotificaciones.style.display = 'none';
                        }
                        
                        // Actualizar la lista de notificaciones
                        const listaNotificaciones = document.getElementById('lista-notificaciones');
                        listaNotificaciones.innerHTML = '';
                        
                        if (data.notificaciones.length === 0) {
                            listaNotificaciones.innerHTML = `
                                <div class="dropdown-item text-center py-3">
                                    <p class="text-muted mb-0">No tienes notificaciones</p>
                                </div>
                            `;
                        } else {
                            data.notificaciones.forEach(notificacion => {
                                const fechaNotificacion = new Date(notificacion.fecha_creacion);
                                const fechaFormateada = fechaNotificacion.toLocaleDateString('es-ES', {
                                    day: '2-digit',
                                    month: '2-digit',
                                    year: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });
                                
                                let iconoTipo = 'fas fa-bell';
                                let accionOnClick = '';
                                
                                // Determinar icono y acción según el tipo de notificación
                                if (notificacion.tipo === 'invitacion_grupo') {
                                    iconoTipo = 'fas fa-users';
                                    accionOnClick = `window.location.href='index.php?page=invitaciones-pendientes'`;
                                } else if (notificacion.tipo === 'solicitud_grupo') {
                                    iconoTipo = 'fas fa-user-plus';
                                    accionOnClick = `window.location.href='index.php?page=invitaciones-pendientes'`;
                                } else if (notificacion.tipo === 'solicitud_aceptada' || notificacion.tipo === 'invitacion_aceptada') {
                                    iconoTipo = 'fas fa-check-circle';
                                    accionOnClick = `window.location.href='index.php?page=detalle-grupo?id=${notificacion.referencia_id}'`;
                                } else if (notificacion.tipo === 'solicitud_rechazada' || notificacion.tipo === 'invitacion_rechazada') {
                                    iconoTipo = 'fas fa-times-circle';
                                    accionOnClick = ``;
                                }
                                
                                let estiloLeida = '';
                                if (notificacion.leida == 1) {
                                    estiloLeida = '';
                                } else {
                                    estiloLeida = 'fw-bold bg-light';
                                }
                                
                                listaNotificaciones.innerHTML += `
                                    <div class="dropdown-item ${estiloLeida} py-2" onclick="${accionOnClick}; event.stopPropagation();">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="${iconoTipo} text-primary"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <p class="mb-0">${notificacion.mensaje}</p>
                                                <small class="text-muted">${fechaFormateada}</small>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error al cargar notificaciones:', error);
                });
            }
            
            // Cargar notificaciones al cargar la página
            document.addEventListener('DOMContentLoaded', function() {
                cargarNotificaciones();
                
                // Recargar notificaciones cada minuto
                setInterval(cargarNotificaciones, 60000);
                
                // Marcar todas las notificaciones como leídas
                document.getElementById('marcar-todas-leidas').addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    fetch('index.php?page=marcar-notificacion-leida', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: 'todas=1'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            cargarNotificaciones();
                        }
                    })
                    .catch(error => {
                        console.error('Error al marcar notificaciones como leídas:', error);
                    });
                });
                
                // Marcar notificaciones como leídas al abrir el dropdown
                const notificacionesDropdown = document.getElementById('notificacionesDropdown');
                notificacionesDropdown.addEventListener('shown.bs.dropdown', function() {
                    // Esperar un poco para que el usuario vea las notificaciones no leídas
                    setTimeout(function() {
                        document.getElementById('marcar-todas-leidas').click();
                    }, 2000);
                });
            });
        </script>
        <?php endif; ?>
    </body>
</html>
