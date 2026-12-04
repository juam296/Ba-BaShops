// Control de inactividad y logout manual en frontend (HU 8)
document.addEventListener('DOMContentLoaded', () => {
    const MINUTOS_INACTIVIDAD = 15;
    const TIMEOUT_MS = MINUTOS_INACTIVIDAD * 60 * 1000;

    let temporizadorInactividad = null;

    async function cerrarSesionPorInactividad() {
        try {
            await fetch('../modelos/logout.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json' }
            });
        } catch (err) {
            console.error('Error al cerrar sesión por inactividad:', err);
        } finally {
            window.location.href = '../vista/login.html?motivo=inactividad';
        }
    }

    function reiniciarTemporizador() {
        if (temporizadorInactividad) {
            clearTimeout(temporizadorInactividad);
        }
        temporizadorInactividad = setTimeout(cerrarSesionPorInactividad, TIMEOUT_MS);
    }

    // Eventos que indican que el usuario está activo
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((evento) => {
        window.addEventListener(evento, reiniciarTemporizador, { passive: true });
    });

    reiniciarTemporizador();

    // Manejo de logout manual si existe un botón/enlace con id="btnLogout"
    const btnLogout = document.getElementById('btnLogout');
    if (btnLogout) {
        btnLogout.addEventListener('click', async (e) => {
            e.preventDefault();
            try {
                const res = await fetch('../modelos/logout.php', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    window.location.href = '../vista/login.html?logout=1';
                } else {
                    window.location.href = '../vista/login.html';
                }
            } catch (err) {
                console.error('Error en logout manual:', err);
                window.location.href = '../vista/login.html';
            }
        });
    }
});