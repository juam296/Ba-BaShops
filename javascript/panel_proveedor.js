let listaPrendas = [];
let listaPedidos = [];
let estadoFiltroPedido = 'todos';

document.addEventListener('DOMContentLoaded', () => {
  cargarDatosProveedor();

  document.getElementById('formPrenda').addEventListener('submit', guardarPrenda);
  document.getElementById('btnCancelarEdicion').addEventListener('click', resetearFormulario);
});

function mostrarAlerta(mensaje, tipo = 'success') {
  document.getElementById('mensajeAlerta').innerHTML = `
    <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
      ${mensaje}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

async function cargarDatosProveedor() {
  try {
    const res = await fetch('../modelos/proveedor_operaciones.php?accion=listar_todo', {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();

    if (!data.success) {
      window.location.href = data.redirect || 'login.html';
      return;
    }

    // Llenar selector de categorías
    const selectCat = document.getElementById('id_categoria');
    selectCat.innerHTML = (data.categorias || [])
      .map(c => `<option value="${c.id_categoria}">${c.nombre}</option>`)
      .join('');

    listaPrendas = data.prendas || [];
    listaPedidos = data.pedidos || [];

    renderPrendas(listaPrendas);
    renderPedidos(listaPedidos);
  } catch (err) {
    mostrarAlerta('Error al cargar los datos del panel.', 'danger');
  }
}

function renderPrendas(prendas) {
  const tbody = document.getElementById('tablaPrendas');
  if (!prendas.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Aún no has registrado prendas.</td></tr>';
    return;
  }

  tbody.innerHTML = prendas.map(p => {
    const badgeEstado = p.estado === 'publicado'
      ? '<span class="badge bg-primary">Publicado</span>'
      : '<span class="badge bg-secondary">Borrador</span>';

    const stockNum = parseInt(p.stock_mayorista, 10) || 0;
    const loteNum = parseInt(p.lote_minimo, 10) || 0;
    const esStockBajo = stockNum <= 5 || (loteNum > 0 && stockNum <= loteNum);

    const alertaStock = esStockBajo
      ? `<span class="text-danger fw-bold">${stockNum} (Stock bajo)</span>`
      : `${stockNum}`;

    return `
      <tr class="${esStockBajo ? 'table-warning' : ''}">
        <td>
          <div class="fw-semibold">${p.titulo}</div>
          <small class="text-muted">${p.descripcion || ''}</small>
        </td>
        <td>${p.categoria_nombre || 'General'}</td>
        <td>${p.talla} / ${p.color}</td>
        <td class="fw-semibold">$${Number(p.precio_mayorista).toLocaleString('es-CO')}</td>
        <td>Mín: ${loteNum} | Stock: ${alertaStock}</td>
        <td>${badgeEstado}</td>
        <td>
          <button class="btn btn-outline-primary btn-sm" onclick="editarPrenda(${p.id_prenda})">Editar</button>
        </td>
      </tr>`;
  }).join('');
}

function editarPrenda(idPrenda) {
  const p = listaPrendas.find(item => parseInt(item.id_prenda, 10) === idPrenda);
  if (!p) return;

  document.getElementById('tituloFormPrenda').textContent = 'Editar Prenda #' + p.id_prenda;
  document.getElementById('id_prenda').value = p.id_prenda;
  document.getElementById('titulo').value = p.titulo;
  document.getElementById('id_categoria').value = p.id_categoria;
  document.getElementById('talla').value = p.talla;
  document.getElementById('color').value = p.color;
  document.getElementById('precio_mayorista').value = p.precio_mayorista;
  document.getElementById('lote_minimo').value = p.lote_minimo;
  document.getElementById('stock_mayorista').value = p.stock_mayorista;
  document.getElementById('descripcion').value = p.descripcion || '';
  document.getElementById('estado').value = p.estado;

  document.getElementById('btnGuardarPrenda').textContent = 'Actualizar Prenda';
  document.getElementById('btnCancelarEdicion').classList.remove('d-none');
}

function resetearFormulario() {
  document.getElementById('formPrenda').reset();
  document.getElementById('id_prenda').value = '0';
  document.getElementById('tituloFormPrenda').textContent = 'Nueva Prenda Mayorista';
  document.getElementById('btnGuardarPrenda').textContent = 'Guardar Prenda';
  document.getElementById('btnCancelarEdicion').classList.add('d-none');
}

async function guardarPrenda(e) {
  e.preventDefault();
  const btn = document.getElementById('btnGuardarPrenda');
  btn.disabled = true;

  try {
    const fd = new FormData(e.target);
    fd.append('accion', 'guardar_prenda');

    const res = await fetch('../modelos/proveedor_operaciones.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      mostrarAlerta(data.message, 'success');
      resetearFormulario();
      cargarDatosProveedor();
    } else {
      mostrarAlerta(data.message, 'danger');
    }
  } catch (err) {
    mostrarAlerta('Error de red al guardar la prenda.', 'danger');
  } finally {
    btn.disabled = false;
  }
}

function filtrarPedidosPorEstado(estado) {
  estadoFiltroPedido = estado;
  renderPedidos(listaPedidos);
}

function renderPedidos(pedidos) {
  const cont = document.getElementById('contenedorPedidosB2B');
  const pedidosFiltrados = estadoFiltroPedido === 'todos'
    ? pedidos
    : pedidos.filter(ped => ped.estado === estadoFiltroPedido);

  const barraFiltro = `
    <div class="col-12 mb-2">
      <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filtrar pedidos por estado">
        <button type="button" class="btn ${estadoFiltroPedido === 'todos' ? 'btn-primary' : 'btn-outline-primary'}" onclick="filtrarPedidosPorEstado('todos')">Todos (${pedidos.length})</button>
        <button type="button" class="btn ${estadoFiltroPedido === 'pendiente' ? 'btn-primary' : 'btn-outline-primary'}" onclick="filtrarPedidosPorEstado('pendiente')">Pendiente</button>
        <button type="button" class="btn ${estadoFiltroPedido === 'en_preparacion' ? 'btn-primary' : 'btn-outline-primary'}" onclick="filtrarPedidosPorEstado('en_preparacion')">En preparación</button>
        <button type="button" class="btn ${estadoFiltroPedido === 'despachado' ? 'btn-primary' : 'btn-outline-primary'}" onclick="filtrarPedidosPorEstado('despachado')">Despachado</button>
        <button type="button" class="btn ${estadoFiltroPedido === 'recibido' ? 'btn-primary' : 'btn-outline-primary'}" onclick="filtrarPedidosPorEstado('recibido')">Recibido</button>
      </div>
    </div>`;

  if (!pedidosFiltrados.length) {
    cont.innerHTML = barraFiltro + '<div class="col-12"><p class="text-muted mb-0">No hay pedidos mayoristas en este estado.</p></div>';
    return;
  }

  cont.innerHTML = barraFiltro + pedidosFiltrados.map(ped => {
    const itemsHtml = (ped.items || []).map(it =>
      `<li>${it.titulo} (${it.talla} - ${it.color}) x <strong>${it.cantidad} unid.</strong> — $${Number(it.precio_unitario).toLocaleString('es-CO')} c/u</li>`
    ).join('');

    const bloqueado = ped.estado === 'recibido';

    return `
      <div class="col-md-6">
        <div class="card border shadow-sm p-3 h-100">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="text-primary mb-0">Orden B2B #${ped.id_pedido_b2b} — ${ped.tienda_nombre}</h6>
            <span class="badge bg-info text-dark">${ped.estado.toUpperCase()}</span>
          </div>
          <p class="text-muted small mb-2">Dirección: ${ped.tienda_dir || 'N/A'} | Tel: ${ped.tienda_tel || 'N/A'}</p>
          <ul class="small mb-2">${itemsHtml}</ul>
          <p class="fw-bold mb-3">Total Mayorista: $${Number(ped.total).toLocaleString('es-CO')}</p>

          ${bloqueado
            ? `<div class="alert alert-success py-2 small mb-0">Pedido recibido por la tienda. Guía: ${ped.guia_envio || 'N/A'}</div>`
            : `
            <div class="row g-2 align-items-end">
              <div class="col-5">
                <label class="form-label small mb-1">Estado Envío</label>
                <select id="est_${ped.id_pedido_b2b}" class="form-select form-select-sm">
                  <option value="pendiente" ${ped.estado === 'pendiente' ? 'selected' : ''}>Pendiente</option>
                  <option value="en_preparacion" ${ped.estado === 'en_preparacion' ? 'selected' : ''}>En preparación</option>
                  <option value="despachado" ${ped.estado === 'despachado' ? 'selected' : ''}>Despachado</option>
                </select>
              </div>
              <div class="col-4">
                <label class="form-label small mb-1">Código Guía</label>
                <input type="text" id="guia_${ped.id_pedido_b2b}" class="form-control form-control-sm" value="${ped.guia_envio || ''}" placeholder="Ej: GUIA-01">
              </div>
              <div class="col-3 d-grid">
                <button class="btn btn-primary btn-sm" onclick="actualizarEnvio(${ped.id_pedido_b2b})">Guardar</button>
              </div>
            </div>`
          }
        </div>
      </div>`;
  }).join('');
}

async function actualizarEnvio(idPedido) {
  const estado = document.getElementById(`est_${idPedido}`).value;
  const guia = document.getElementById(`guia_${idPedido}`).value;

  const fd = new FormData();
  fd.append('accion', 'actualizar_envio');
  fd.append('id_pedido_b2b', idPedido);
  fd.append('estado', estado);
  fd.append('guia_envio', guia);

  const res = await fetch('../modelos/proveedor_operaciones.php', { method: 'POST', body: fd });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosProveedor();
}