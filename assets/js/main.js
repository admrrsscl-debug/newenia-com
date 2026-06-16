// JavaScript básico para Newenia Spots

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar tooltips de Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
    
    // Validación de formularios
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Auto-ocultar alerts después de 5 segundos
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    
    // Actualizar tiempo estimado en tiempo real
    const eventSelect = document.getElementById('event_id');
    if (eventSelect) {
        eventSelect.addEventListener('change', function() {
            // Aquí se podría agregar lógica para calcular tiempo estimado
            console.log('Evento seleccionado:', this.value);
        });
    }
    
    // Copiar al portapapeles para códigos QR
    document.querySelectorAll('.copy-btn').forEach(button => {
        button.addEventListener('click', function() {
            const textToCopy = this.getAttribute('data-copy');
            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i> Copiado';
                setTimeout(() => {
                    this.innerHTML = originalText;
                }, 2000);
            });
        });
    });
});

// Función para generar QR (placeholder)
function generateQR(text, elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        // En producción, usar una librería QR
        element.innerHTML = `<div class="text-center p-3 border rounded">
            <i class="fas fa-qrcode fa-3x text-primary mb-2"></i>
            <p class="small">QR para: ${text.substring(0, 20)}...</p>
        </div>`;
    }
}

// Función para contar caracteres
function setupCharCount(textareaId, counterId, maxLength) {
    const textarea = document.getElementById(textareaId);
    const counter = document.getElementById(counterId);
    
    if (textarea && counter) {
        textarea.addEventListener('input', function() {
            const remaining = maxLength - this.value.length;
            counter.textContent = `${remaining} caracteres restantes`;
            counter.className = remaining < 20 ? 'text-danger' : 'text-muted';
        });
    }
}
