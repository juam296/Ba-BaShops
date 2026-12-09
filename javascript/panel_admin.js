document.addEventListener('DOMContentLoaded', () => {
  cargarDatosAdmin();
});

function mostrarAlerta(mensaje, tipo = 'success') {
  document.getElementById('mensajeAlerta').innerHTML = `
    <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
      ${mensaje}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

async function cargarDatosAdmin() {
  try {
    const res = await fetch('../modelos/admin_operaciones.php?accion=listar_todo', {
      credentials: 'same-origin'
    });
    const data = await res.json();

    if (!data.success) {
      window.location.href = data.redirect || 'login.html';
      return;
    }

    document.getElementById('badgePendientes').textContent = data.pendientes.length;
    renderSolicitudes(data.pendientes);
    renderUsuarios(data.usuarios);
  } catch (err) {
    mostrarAlerta('Error al cargar los datos del panel de administración.', 'danger');
  }
}

function renderSolicitudes(pendientes) {
  const tbody = document.getElementById('tablaSolicitudes');
  if (!pendientes.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay solicitudes pendientes por revisar.</td></tr>';
    return;
  }

  tbody.innerHTML = pendientes.map(p => `
    <tr>
      <td><span class="badge bg-primary">${p.nombre_rol.toUpperCase()}</span></td>
      <td>
        <div class="fw-semibold">${p.nombre_negocio || 'Sin nombre'}</div>
        <small class="text-muted">NIT: ${p.nit || 'N/A'}</small>
      </td>
      <td>
        <div>${p.nombre}</div>
        <small class="text-muted">Doc: ${p.documento || 'N/A'}</small>
      </td>
      <td>
        <div>${p.correo}</div>
        <small class="text-muted">${p.telefono || ''} ${p.direccion ? '— ' + p.direccion : ''}</small>
      </td>
      <td>
        <div class="d-flex gap-2">
          <button class="btn btn-primary btn-sm" onclick="decidirSolicitud(${p.id}, 'aprobado')">Aprobar</button>
          <button class="btn btn-outline-danger btn-sm" onclick="decidirSolicitud(${p.id}, 'rechazado')">Rechazar</button>
        </div>
      </td>
    </tr>
  `).join('');
}

async function decidirSolicitud(idUsuario, decision) {
  const fd = new FormData();
  fd.append('accion', 'decidir_solicitud');
  fd.append('id_usuario', idUsuario);
  fd.append('decision', decision);

  const res = await fetch('../modelos/admin_operaciones.php', {
    method: 'POST',
    body: fd,
    credentials: 'same-origin'
  });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosAdmin();
}

function renderUsuarios(usuarios) {
  const tbody = document.getElementById('tablaUsuarios');
  if (!usuarios.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados.</td></tr>';
    return;
  }

  tbody.innerHTML = usuarios.map(u => {
    const badgeEstado = u.estado === 'activo'
      ? '<span class="badge bg-success">Activo</span>'
      : '<span class="badge bg-secondary">Inactivo</span>';

    const siguienteEstado = u.estado === 'activo' ? 'inactivo' : 'activo';
    const textoBoton = u.estado === 'activo' ? 'Suspender' : 'Activar';
    const claseBoton = u.estado === 'activo' ? 'btn-outline-danger' : 'btn-outline-primary';

    return `
      <tr>
        <td>#${u.id}</td>
        <td class="fw-semibold">${u.nombre}</td>
        <td>${u.correo}</td>
        <td>${u.nombre_rol}</td>
        <td><span class="badge bg-light text-dark border">${u.estado_aprobacion}</span></td>
        <td>${badgeEstado}</td>
        <td>
          <button class="btn ${claseBoton} btn-sm" onclick="cambiarEstadoUsuario(${u.id}, '${siguienteEstado}')">${textoBoton}</button>
        </td>
      </tr>
    `;
  }).join('');
}

async function cambiarEstadoUsuario(idUsuario, estado) {
  const fd = new FormData();
  fd.append('accion', 'cambiar_estado_usuario');
  fd.append('id_usuario', idUsuario);
  fd.append('estado', estado);

  const res = await fetch('../modelos/admin_operaciones.php', {
    method: 'POST',
    body: fd,
    credentials: 'same-origin'
  });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosAdmin();
}