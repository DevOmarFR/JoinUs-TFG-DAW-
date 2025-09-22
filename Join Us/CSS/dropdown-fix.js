/**
 * Script para corregir problemas con desplegables en Bootstrap 5
 */
document.addEventListener('DOMContentLoaded', function() {
    // Asegurarse de que los desplegables funcionen correctamente
    var dropdownElementList = document.querySelectorAll('.dropdown-toggle');
    
    // Reiniciar todos los dropdowns
    dropdownElementList.forEach(function(element) {
        // Eliminar eventos anteriores
        element.removeAttribute('data-bs-toggle');
        
        // Añadir manejador de eventos manual
        element.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Obtener el menú desplegable asociado
            var dropdownMenu = this.nextElementSibling;
            
            // Alternar la visibilidad
            if (dropdownMenu.classList.contains('show')) {
                dropdownMenu.classList.remove('show');
            } else {
                // Cerrar todos los demás desplegables primero
                document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
                    menu.classList.remove('show');
                });
                
                // Mostrar este desplegable
                dropdownMenu.classList.add('show');
            }
        });
    });
    
    // Cerrar desplegables al hacer clic fuera
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
                menu.classList.remove('show');
            });
        }
    });
    
    // Evitar que los clics dentro del menú desplegable lo cierren
    document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
        menu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
    
    console.log('Script de corrección de desplegables cargado correctamente');
});
