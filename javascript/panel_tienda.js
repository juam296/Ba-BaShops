let categoriasDisponibles = [];
let catalogoActual = [];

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

    categoriasDisponibles = data.categorias || [];
    catalogoActual = data.catalogo_b2b || [];

    renderCatalogoB2B(catalogoActual);
    renderPedidosTienda(data.pedidos_b2b || []);
    renderInventarioTienda(data.inventario || []);
  } catch (err) {
    mostrarAlerta('Error al cargar los datos de la tienda.', 'danger');
  }
}

// HU 12: Catálogo B2B con cálculo en tiempo real y validación de lote mínimo
function renderCatalogoB2B(prendas) {
  const cont = document.getElementById('contenedorCatalogoB2B');
  if (!prendas.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">No hay prendas mayoristas disponibles por ahora.</p></div>';
    return;
  }

  cont.innerHTML = prendas.map(p => {
    const imgSrc = p.imagen_url ? `../${p.imagen_url}` : '../assets/img/sin-imagen.png';
    const totalInicial = Number(p.precio_mayorista) * Number(p.lote_minimo);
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
              <div><strong>Lote mínimo:</strong> <span class="badge bg-secondary">${p.lote_minimo} unid.</span> | <strong>Stock:</strong> ${p.stock_mayorista}</div>
            </div>
            <div class="mt-auto pt-2 border-top">
              <div class="d-flex justify-content-between small mb-2">
                <span class="text-muted">Total orden:</span>
                <strong class="text-primary" id="subtotal_b2b_${p.id_prenda}">$${totalInicial.toLocaleString('es-CO')}</strong>
              </div>
              <div class="input-group input-group-sm">
                <input type="number" id="cant_b2b_${p.id_prenda}" class="form-control"
                       min="${p.lote_minimo}" max="${p.stock_mayorista}" value="${p.lote_minimo}"
                       oninput="actualizarSubtotalB2B(${p.id_prenda}, ${p.precio_mayorista})">
                <button class="btn btn-primary" onclick="pedirLoteB2B(${p.id_prenda})">Pedir Lote</button>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  }).join('');
}

function actualizarSubtotalB2B(idPrenda, precioMayorista) {
  const cant = parseInt(document.getElementById(`cant_b2b_${idPrenda}`)?.value || '0', 10);
  const el = document.getElementById(`subtotal_b2b_${idPrenda}`);
  if (el) {
    const subtotal = cant > 0 ? cant * Number(precioMayorista) : 0;
    el.textContent = `$${subtotal.toLocaleString('es-CO')}`;
  }
}

async function pedirLoteB2B(idPrenda) {
  const prenda = catalogoActual.find(p => Number(p.id_prenda) === Number(idPrenda));
  const cant = parseInt(document.getElementById(`cant_b2b_${idPrenda}`).value || '0', 10);

  if (!prenda) return;

  if (cant < Number(prenda.lote_minimo)) {
    mostrarAlerta(`La cantidad mínima para "${prenda.titulo}" es de ${prenda.lote_minimo} unidades.`, 'warning');
    return;
  }

  if (cant > Number(prenda.stock_mayorista)) {
    mostrarAlerta(`Solo hay ${prenda.stock_mayorista} unidades disponibles en stock del proveedor.`, 'warning');
    return;
  }

  const total = (cant * Number(prenda.precio_mayorista)).toLocaleString('es-CO');
  if (!confirm(`¿Confirmar orden mayorista de ${cant} unid. de "${prenda.titulo}" por $${total}?`)) {
    return;
  }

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

// HU 14 (PVP y Categorización) + HU 16 (Dashboard y Alertas de Inventario)
function renderInventarioTienda(items) {
  const resumenBox = document.getElementById('resumenInventarioTienda');
  const tbody = document.getElementById('tablaInventarioTienda');

  const totalReferencias = items.length;
  const totalUnidades = items.reduce((acc, it) => acc + parseInt(it.stock_tienda || 0, 10), 0);
  const stockBajo = items.filter(it => {
    const st = parseInt(it.stock_tienda || 0, 10);
    return st > 0 && st <= 5;
  }).length;
  const agotadas = items.filter(it => parseInt(it.stock_tienda || 0, 10) === 0).length;

  if (resumenBox) {
    resumenBox.innerHTML = `
      <div class="col-md-3 col-6">
        <div class="border rounded p-3 bg-light">
          <div class="small text-muted">Referencias en Tienda</div>
          <div class="fs-4 fw-bold text-primary">${totalReferencias}</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="border rounded p-3 bg-light">
          <div class="small text-muted">Unidades Disponibles</div>
          <div class="fs-4 fw-bold text-dark">${totalUnidades}</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="border rounded p-3 bg-warning-subtle border-warning">
          <div class="small text-dark">Stock Bajo (≤ 5 unid.)</div>
          <div class="fs-4 fw-bold text-warning-emphasis">${stockBajo}</div>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <div class="border rounded p-3 bg-danger-subtle border-danger">
          <div class="small text-danger">Agotadas (0 unid.)</div>
          <div class="fs-4 fw-bold text-danger">${agotadas}</div>
        </div>
      </div>`;
  }

  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Tu inventario está vacío. Confirma la recepción de un pedido B2B.</td></tr>';
    return;
  }

  tbody.innerHTML = items.map(it => {
    const stock = parseInt(it.stock_tienda || 0, 10);
    let badgeStock = `<span class="badge bg-success-subtle text-success border border-success">${stock} unid.</span>`;
    let filaClase = '';

    if (stock === 0) {
      badgeStock = `<span class="badge bg-danger">0 unid. · Agotado</span>`;
      filaClase = 'table-danger';
    } else if (stock <= 5) {
      badgeStock = `<span class="badge bg-warning text-dark">${stock} unid. · Stock bajo</span>`;
      filaClase = 'table-warning';
    }

    const opcionesCat = categoriasDisponibles.length
      ? categoriasDisponibles.map(c =>
          `<option value="${c.id_categoria}" ${Number(c.id_categoria) === Number(it.id_categoria) ? 'selected' : ''}>${c.nombre}</option>`
        ).join('')
      : `<option value="">${it.categoria_nombre || 'General'}</option>`;

    return `
      <tr class="${filaClase}">
        <td class="fw-semibold">${it.titulo}</td>
        <td style="width: 170px;">
          <select id="cat_inv_${it.id_inventario}" class="form-select form-select-sm">
            ${opcionesCat}
          </select>
        </td>
        <td>${it.talla} / ${it.color}</td>
        <td>${badgeStock}</td>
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
      </tr>`;
  }).join('');
}

async function guardarInventario(idInv) {
  const precio = document.getElementById(`precio_inv_${idInv}`).value;
  const visible = document.getElementById(`vis_inv_${idInv}`).value;
  const idCategoria = document.getElementById(`cat_inv_${idInv}`)?.value || '';

  const fd = new FormData();
  fd.append('accion', 'actualizar_inventario');
  fd.append('id_inventario', idInv);
  fd.append('precio_venta', precio);
  fd.append('visible_publico', visible);
  if (idCategoria) fd.append('id_categoria', idCategoria);

  const res = await fetch('../modelos/tienda_operaciones.php', { method: 'POST', body: fd });
  const data = await res.json();
  mostrarAlerta(data.message, data.success ? 'success' : 'danger');
  if (data.success) cargarDatosTienda();
}