// Lógica para restablecer contraseña con token temporal (HU 6)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formRestablecerPassword');
    if (!form) return;

    const params = new URLSearchParams(window.location.search);
    const token = params.get('token') || '';
    const inputToken = document.getElementById('token');
    if (inputToken) {
        inputToken.value = token;
    }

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

    if (!token) {
        mostrarMensaje('error', 'El enlace de recuperación no es válido o está incompleto.');
        if (btnSubmit) btnSubmit.disabled = true;
        return;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const password = document.getElementById('password')?.value || '';
        const confirmPassword = document.getElementById('confirmPassword')?.value || '';
        const claveSeguraRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;

        if (!claveSeguraRegex.test(password)) {
            mostrarMensaje('error', 'La contraseña debe tener mínimo 8 caracteres, incluir mayúscula, minúscula y número.');
            return;
        }

        if (password !== confirmPassword) {
            mostrarMensaje('error', 'Las contraseñas no coinciden.');
            return;
        }

        const formData = new FormData(form);
        const textoOriginalBtn = btnSubmit ? btnSubmit.textContent : '';

        try {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Actualizando...';
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok && data.ok) {
                mostrarMensaje('ok', data.message || '¡Contraseña actualizada! Ya puedes iniciar sesión.');
                form.reset();
                setTimeout(() => {
                    window.location.href = 'login.html';
                }, 1800);
            } else {
                mostrarMensaje('error', data.message || 'No se pudo restablecer la contraseña.');
            }
        } catch (error) {
            console.error('Error en restablecer_password.js:', error);
            mostrarMensaje('error', 'Error de conexión con el servidor. Intenta de nuevo.');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.textContent = textoOriginalBtn || 'Guardar Nueva Contraseña';
            }
        }
    });
});