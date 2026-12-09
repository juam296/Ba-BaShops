document.addEventListener('DOMContentLoaded', async () => {
    const rolRequerido = document.body?.dataset?.rolRequerido;
    if (!rolRequerido) return;

    const badgeUsuario = document.getElementById('nombreProveedor');
    const alertaBox = document.getElementById('alertaPermiso') || document.getElementById('mensajeAlerta');

    function mostrarAviso(mensaje) {
        if (alertaBox) {
            alertaBox.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    ${mensaje}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            `;
        } else {
            alert(mensaje);
        }
    }

    try {
        const res = await fetch(`../modelos/sesion_actual.php?rol=${encodeURIComponent(rolRequerido)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const data = await res.json();

        if (!res.ok || !data.ok) {
            const msg = data.message || 'No tienes permiso para acceder a esta vista.';
            const destino = data.redirect || '../vista/login.html';
            mostrarAviso(msg);
            setTimeout(() => {
                window.location.href = destino;
            }, alertaBox ? 900 : 0);
            return;
        }

        if (badgeUsuario && data.usuario?.nombre) {
            badgeUsuario.textContent = data.usuario.nombre_negocio
                ? `${data.usuario.nombre} (${data.usuario.nombre_negocio})`
                : data.usuario.nombre;
        }
    } catch (err) {
        console.error('Error validando sesión:', err);
        window.location.href = '../vista/login.html';
    }
});