document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formRegistroTienda');
    if (!form) return;

    const btnSubmit = form.querySelector('button[type="submit"]');
    const alertaBox = document.getElementById('mensajeAlerta');

    function mostrarMensaje(tipo, texto) {
        if (alertaBox) {
            const clase = tipo === 'ok' ? 'alert-success' : 'alert-danger';
            alertaBox.innerHTML = `
                <div class="alert ${clase} alert-dismissible fade show" role="alert">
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
        const documento = document.getElementById('documento')?.value.trim() || '';
        const email = document.getElementById('email')?.value.trim() || '';
        const password = document.getElementById('password')?.value || '';
        const confirmPassword = document.getElementById('confirmPassword')?.value || '';
        const nombreNegocio = document.getElementById('nombre_negocio')?.value.trim() || '';
        const nit = document.getElementById('nit')?.value.trim() || '';

        if (nombre.length < 3 || documento.length < 5 || !email.includes('@')) {
            mostrarMensaje('error', 'Verifica los datos del representante.');
            return;
        }

        if (password.length < 6 || password !== confirmPassword) {
            mostrarMensaje('error', 'La contraseña debe tener mínimo 6 caracteres y coincidir.');
            return;
        }

        if (nombreNegocio.length < 2 || nit.length < 5) {
            mostrarMensaje('error', 'Ingresa un nombre de tienda y NIT válidos.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginal = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Registrando...';
            }

            const res = await fetch(form.action, { method: 'POST', body: formData });
            const data = await res.json();

            if (res.ok && data.ok) {
                mostrarMensaje('ok', data.message);
                form.reset();
            } else {
                mostrarMensaje('error', data.message || 'Error al registrar la tienda.');
            }
        } catch (err) {
            console.error(err);
            mostrarMensaje('error', 'Error de conexión con el servidor.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginal || 'Registrar Tienda';
            }
        }
    });
});