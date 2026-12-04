// Lógica de registro de tiendas en Ba-BaShops (HU 2)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formRegistroTienda');
    if (!form) return;

    const btnSubmit = form.querySelector('button[type="submit"]');
    const alertaBox = document.getElementById('mensajeAlerta'); // Opcional: div para mostrar mensajes

    function mostrarMensaje(tipo, texto) {
        if (alertaBox) {
            const claseBootstrap = tipo === 'ok' ? 'alert-success' : 'alert-danger';
            alertaBox.innerHTML = `
                <div class="alert ${claseBootstrap} alert-dismissible fade show" role="alert">
                    ${texto}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            `;
        } else {
            alert(texto);
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const nombre = document.getElementById('nombre')?.value.trim() || '';
        const email = document.getElementById('email')?.value.trim() || '';
        const password = document.getElementById('password')?.value || '';
        const confirmPassword = document.getElementById('confirmPassword')?.value || '';

        const nombreTienda = document.getElementById('nombre_tienda')?.value.trim() || '';
        const tipoDoc = document.getElementById('tipoDoc')?.value.trim() || 'NIT';
        const nitDocumento = document.getElementById('nit_documento')?.value.trim() || '';
        const telefono = document.getElementById('telefono')?.value.trim() || '';
        const ciudad = document.getElementById('ciudad')?.value.trim() || '';
        const direccion = document.getElementById('direccion')?.value.trim() || '';

        // Validaciones rápidas en frontend
        if (nombre.length < 3) {
            mostrarMensaje('error', 'Ingresa el nombre completo del representante (mínimo 3 caracteres).');
            return;
        }

        if (!email.includes('@') || !email.includes('.')) {
            mostrarMensaje('error', 'Ingresa un correo electrónico válido.');
            return;
        }

        if (password.length < 6) {
            mostrarMensaje('error', 'La contraseña debe tener al menos 6 caracteres.');
            return;
        }

        if (password !== confirmPassword) {
            mostrarMensaje('error', 'Las contraseñas no coinciden.');
            return;
        }

        if (nombreTienda.length < 2) {
            mostrarMensaje('error', 'Ingresa el nombre de la tienda.');
            return;
        }

        if (nitDocumento.length < 5) {
            mostrarMensaje('error', 'Ingresa un NIT o documento válido.');
            return;
        }

        if (!telefono || !ciudad || !direccion) {
            mostrarMensaje('error', 'Completa el teléfono, la ciudad y la dirección de la tienda.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginalBtn = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Enviando solicitud...';
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok && data.ok) {
                mostrarMensaje('ok', data.message || '¡Solicitud de tienda enviada! Quedará pendiente de aprobación.');
                form.reset();
            } else {
                mostrarMensaje('error', data.message || 'No se pudo completar el registro de la tienda.');
            }
        } catch (error) {
            console.error('Error en registro_tienda.js:', error);
            mostrarMensaje('error', 'Error de conexión con el servidor. Intenta de nuevo.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn || 'Enviar Solicitud de Tienda';
            }
        }
    });
});