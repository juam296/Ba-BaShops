// Lógica de inicio de sesión en Ba-BaShops (HU 4)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formLogin');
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
        const password = document.getElementById('password')?.value || '';

        if (!email || !email.includes('@')) {
            mostrarMensaje('error', 'Ingresa un correo electrónico válido.');
            return;
        }

        if (password.length < 1) {
            mostrarMensaje('error', 'Ingresa tu contraseña.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginalBtn = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Verificando...';
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok && data.ok) {
                mostrarMensaje('ok', data.message || '¡Inicio de sesión exitoso!');
                // Aquí luego conectaremos la redirección por roles (HU 5)
            } else {
                mostrarMensaje('error', data.message || 'Correo o contraseña incorrectos.');
            }
        } catch (error) {
            console.error('Error en login.js:', error);
            mostrarMensaje('error', 'Error de conexión con el servidor. Intenta de nuevo.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn || 'Ingresar';
            }
        }
    });
});