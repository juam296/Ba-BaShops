document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('formRegistroCliente');
  const alerta = document.getElementById('alerta');
  const btn = document.getElementById('btnRegistrar');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    alerta.innerHTML = '';

    const pass = document.getElementById('password').value;
    const conf = document.getElementById('confirmar_password').value;

    if (pass.length < 6) {
      alerta.innerHTML = '<div class="alert alert-warning">La contraseña debe tener mínimo 6 caracteres.</div>';
      return;
    }
    if (pass !== conf) {
      alerta.innerHTML = '<div class="alert alert-warning">Las contraseñas no coinciden.</div>';
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Registrando...';

    try {
      const res = await fetch('../modelos/registro.php', {
        method: 'POST',
        body: new FormData(form)
      });
      const data = await res.json();

      if (data.success) {
        alerta.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
        form.reset();
        setTimeout(() => { window.location.href = 'login.html'; }, 1500);
      } else {
        alerta.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
      }
    } catch (err) {
      alerta.innerHTML = '<div class="alert alert-danger">Error de red al conectar con el servidor.</div>';
    } finally {
      btn.disabled = false;
      btn.textContent = 'Crear Cuenta';
    }
  });
});