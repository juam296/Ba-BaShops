// Lógica para solicitar enlace de recuperación de contraseña (HU 6)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formSolicitarRecuperacion');
    if (!form) return;

    const btnSubmit = form.querySelector('button[type="submit"]');
    const alertaBox = document.getElementById('mensajeAlerta');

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

        const email = document.getElementById('email')?.value.trim() || '';
        if (!email || !email.includes('@')) {
            mostrarMensaje('error', 'Ingresa un correo electrónico válido.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginalBtn = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Enviando...';
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok && data.ok) {
                mostrarMensaje('ok', data.message || 'Si el correo está registrado, recibirás un enlace en breve.');
                form.reset();
            } else {
                mostrarMensaje('error', data.message || 'No se pudo procesar la solicitud.');
            }
        } catch (error) {
            console.error('Error en solicitar_recuperacion.js:', error);
            mostrarMensaje('error', 'Error de conexión con el servidor. Intenta de nuevo.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn || 'Enviar Enlace';
            }
        }
    });
});