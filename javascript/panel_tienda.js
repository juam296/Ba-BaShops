document.addEventListener('DOMContentLoaded', () => {
  cargarDatosTienda();
});

function mostrarAlerta(mensaje, tipo = 'success') {
  document.getElementById('mensajeAlerta').innerHTML = `
    <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
      ${mensaje}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

async function cargarDatosTienda() {
  try {
    const res = await fetch('../modelos/tienda_operaciones.php?accion=listar_todo');
    const data = await res.json();

    if (!data.success) {
      window.location.href = data.redirect || 'login.html';
      return;
    }

    renderCatalogoB2B(data.catalogo_b2b);
    renderPedidosTienda(data.pedidos_b2b);
    renderInventarioTienda(data.inventario);
  } catch (err) {
    mostrarAlerta('Error al cargar los datos de la tienda.', 'danger');
  }
}

function renderCatalogoB2B(prendas) {
  const cont = document.getElementById('contenedorCatalogoB2B');
  if (!prendas.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">No hay prendas mayoristas disponibles por ahora.</p></div>';
    return;
  }

  cont.innerHTML = prendas.map(p => {
    const imgSrc = p.imagen_url ? `../${p.imagen_url}` : '../assets/img/sin-imagen.png';
    return `
      <div class="col-md-4">
        <div class="card border shadow-sm h-100">
          <img src="${imgSrc}" class="card-img-top" alt="${p.titulo}" style="height: 180px; object-fit: cover;" onerror="this.style.display='none'">
          <div class="card-body d-flex flex-column">
            <h6 class="text-primary mb-1">${p.titulo}</h6>
            <small class="text-muted mb-2">Proveedor: ${p.proveedor_nombre} | ${p.categoria_nombre || 'General'}</small>
            <p class="small mb-2">${p.descripcion || 'Sin descripción'}</p>
            <div class="small mb-2">
              <div><strong>Talla / Color:</strong> ${p.talla} / ${p.color}</div>
              <div><strong>Precio Mayorista:</strong> $${Number(p.precio_mayorista).toLocaleString('es-CO')}</div>
              <div><strong>Lote mínimo:</strong> ${p.lote_minimo} unid. | <strong>Stock:</strong> ${p.stock_mayorista}</div>
            </div>
            <div class="mt-auto pt-2 border-top">
              <div class="input-group input-group-sm">
                <input type="number" id="cant_b2b_${p.id_prenda}" class="form-control" min="${p.lote_minimo}" max="${p.stock_mayorista}" value="${p.lote_minimo}">
                <button class="btn btn-primary" onclick="pedirLoteB2B(${p.id_prenda})">Pedir Lote</button>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  }).join('');
}

async function pedirLoteB2B(idPrenda) {
  const cant = document.getElementById(`cant_b2b_${idPrenda}`).value;
  const fd = new FormData();
  fd.append('accion', 'crear_pedido_b2b');
  fd.append('id_prenda', idPrenda);
  fd.append('cantidad', cant);

  const res = await fetch('../modelos/tienda_operaciones.php', { method: 'POST', body: fd });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosTienda();
}

function renderPedidosTienda(pedidos) {
  const cont = document.getElementById('contenedorPedidosTienda');
  if (!pedidos.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">Aún no has realizado pedidos mayoristas.</p></div>';
    return;
  }

  cont.innerHTML = pedidos.map(ped => {
    const itemsHtml = (ped.items || []).map(it =>
      `<li>${it.titulo} (${it.talla} - ${it.color}) x <strong>${it.cantidad} unid.</strong> — $${Number(it.precio_unitario).toLocaleString('es-CO')}</li>`
    ).join('');

    const puedeRecibir = ped.estado === 'despachado';

    return `
      <div class="col-md-6">
        <div class="card border shadow-sm p-3 h-100">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="text-primary mb-0">Pedido B2B #${ped.id_pedido_b2b} — ${ped.proveedor_nombre}</h6>
            <span class="badge bg-info text-dark">${ped.estado.toUpperCase()}</span>
          </div>
          <p class="text-muted small mb-2">Guía de envío: <strong>${ped.guia_envio || 'Pendiente por asignar'}</strong></p>
          <ul class="small mb-2">${itemsHtml}</ul>
          <p class="fw-bold mb-3">Total: $${Number(ped.total).toLocaleString('es-CO')}</p>

          ${puedeRecibir
            ? `<button class="btn btn-primary btn-sm" onclick="confirmarRecepcion(${ped.id_pedido_b2b})">Confirmar Recepción a Inventario</button>`
            : `<small class="text-muted">${ped.estado === 'recibido' ? 'Sumado al inventario de la tienda.' : 'Disponible para confirmar cuando el proveedor lo marque como despachado.'}</small>`
          }
        </div>
      </div>`;
  }).join('');
}

async function confirmarRecepcion(idPedido) {
  const fd = new FormData();
  fd.append('accion', 'confirmar_recepcion');
  fd.append('id_pedido_b2b', idPedido);

  const res = await fetch('../modelos/tienda_operaciones.php', { method: 'POST', body: fd });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosTienda();
}

function renderInventarioTienda(items) {
  const tbody = document.getElementById('tablaInventarioTienda');
  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Tu inventario está vacío. Confirma la recepción de un pedido B2B.</td></tr>';
    return;
  }

  tbody.innerHTML = items.map(it => `
    <tr>
      <td class="fw-semibold">${it.titulo}</td>
      <td>${it.categoria_nombre || 'General'}</td>
      <td>${it.talla} / ${it.color}</td>
      <td><span class="badge bg-light text-dark border">${it.stock_tienda} unid.</span></td>
      <td style="width: 150px;">
        <input type="number" id="precio_inv_${it.id_inventario}" class="form-control form-control-sm" min="100" step="100" value="${it.precio_venta}">
      </td>
      <td style="width: 150px;">
        <select id="vis_inv_${it.id_inventario}" class="form-select form-select-sm">
          <option value="1" ${parseInt(it.visible_publico, 10) === 1 ? 'selected' : ''}>Visible</option>
          <option value="0" ${parseInt(it.visible_publico, 10) === 0 ? 'selected' : ''}>Oculto</option>
        </select>
      </td>
      <td>
        <button class="btn btn-primary btn-sm" onclick="guardarInventario(${it.id_inventario})">Guardar</button>
      </td>
    </tr>
  `).join('');
}

async function guardarInventario(idInv) {
  const precio = document.getElementById(`precio_inv_${idInv}`).value;
  const visible = document.getElementById(`vis_inv_${idInv}`).value;

  const fd = new FormData();
  fd.append('accion', 'actualizar_inventario');
  fd.append('id_inventario', idInv);
  fd.append('precio_venta', precio);
  fd.append('visible_publico', visible);

  const res = await fetch('../modelos/tienda_operaciones.php', { method: 'POST', body: fd });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosTienda();
}