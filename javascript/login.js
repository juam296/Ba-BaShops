document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formLogin');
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

    const params = new URLSearchParams(window.location.search);
    if (params.get('logout') === '1') {
        mostrarMensaje('ok', 'Sesión cerrada correctamente.');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const email = document.getElementById('email')?.value.trim() || '';
        const password = document.getElementById('password')?.value || '';

        if (!email.includes('@') || password === '') {
            mostrarMensaje('error', 'Ingresa un correo y contraseña válidos.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginal = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Ingresando...';
            }

            const res = await fetch(form.action, { method: 'POST', body: formData });
            const data = await res.json();

            if (res.ok && data.ok) {
                mostrarMensaje('ok', data.message);
                // Listo para conectar con HU 5 (Redirección por roles) de Juan:
                if (data.redirect) {
                    setTimeout(() => { window.location.href = data.redirect; }, 700);
                }
            } else {
                mostrarMensaje('error', data.message || 'Credenciales incorrectas.');
            }
        } catch (err) {
            console.error(err);
            mostrarMensaje('error', 'Error de conexión con el servidor.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginal || 'Ingresar';
            }
        }
    });
});