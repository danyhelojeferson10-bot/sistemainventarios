// JavaScript principal para el sistema

// Obtener la URL base del sistema
const BASE_URL = '/sistema-inventarios/public';

// Función para confirmar eliminación
function confirmDelete(form) {
    return confirm('¿Está seguro de eliminar este registro? Esta acción no se puede deshacer.');
}

// Inicializar tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});

// Inicializar datatables
$(document).ready(function() {
    if ($('#dataTable').length) {
        $('#dataTable').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/es-ES.json'
            }
        });
    }
});

// Manejo de sidebar en móvil
const sidebarToggle = document.getElementById('sidebarToggle');
if (sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('show');
    });
}

// Cerrar sidebar al click fuera
document.addEventListener('click', (e) => {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar && sidebar.classList.contains('show') && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
        sidebar.classList.remove('show');
    }
});

// Inicializar gráficos en dashboard
if (document.getElementById('quotationsChart')) {
    const ctx = document.getElementById('quotationsChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Pendientes', 'Respondidas', 'Rechazadas'],
            datasets: [{
                data: [10, 20, 5],
                backgroundColor: ['#ffc107', '#28a745', '#dc3545']
            }]
        },
        options: {
            responsive: true
        }
    });
}