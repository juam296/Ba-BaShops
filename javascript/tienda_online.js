let prendasCatalogo = [];
let carrito = JSON.parse(localStorage.getItem('babashops_carrito') || '[]');

document.addEventListener('DOMContentLoaded', () => {
  actualizarBadgeCarrito();
  renderCarritoModal();
  cargarDatosCliente();

  document.getElementById('buscarPrenda').addEventListener('input', aplicarFiltros);
  document.getElementById('filtroCategoria').addEventListener('change', aplicarFiltros);
});

function mostrarAlerta(mensaje, tipo = 'success') {
  document.getElementById('mensajeAlerta').innerHTML = `
    <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
      ${mensaje}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

async function cargarDatosCliente() {
  try {
    const res = await fetch('../modelos/cliente_operaciones.php?accion=listar_todo');
    const data = await res.json();

    if (!data.success) {
      window.location.href = data.redirect || 'login.html';
      return;
    }

    const selCat = document.getElementById('filtroCategoria');
    selCat.innerHTML = '<option value="0">Todas las categorías</option>' +
      data.categorias.map(c => `<option value="${c.id_categoria}">${c.nombre}</option>`).join('');

    prendasCatalogo = data.catalogo;
    renderCatalogo(prendasCatalogo);
    renderMisPedidos(data.pedidos);
  } catch (err) {
    mostrarAlerta('Error al cargar la tienda.', 'danger');
  }
}

function aplicarFiltros() {
  const texto = document.getElementById('buscarPrenda').value.trim().toLowerCase();
  const catId = parseInt(document.getElementById('filtroCategoria').value, 10);

  const filtradas = prendasCatalogo.filter(p => {
    const coincideCat = catId === 0 || parseInt(p.id_categoria, 10) === catId;
    const coincideTexto = !texto ||
      (p.titulo || '').toLowerCase().includes(texto) ||
      (p.color || '').toLowerCase().includes(texto) ||
      (p.tienda_nombre || '').toLowerCase().includes(texto);
    return coincideCat && coincideTexto;
  });

  renderCatalogo(filtradas);
}

function renderCatalogo(items) {
  const cont = document.getElementById('contenedorCatalogo');
  if (!items.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">No hay prendas disponibles con ese filtro.</p></div>';
    return;
  }

  function renderCatalogo(items) {
  const cont = document.getElementById('contenedorCatalogo');
  if (!items.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">No hay prendas disponibles con ese filtro.</p></div>';
    return;
  }

  cont.innerHTML = items.map(p => {
    const imgSrc = p.imagen_url ? `../${p.imagen_url}` : '../assets/img/sin-imagen.png';
    return `
      <div class="col-md-4">
        <div class="card border shadow-sm h-100">
          <img src="${imgSrc}" class="card-img-top" alt="${p.titulo}" style="height: 180px; object-fit: cover;" onerror="this.style.display='none'">
          <div class="card-body d-flex flex-column">
            <h6 class="text-primary mb-1">${p.titulo}</h6>
            <small class="text-muted mb-2">${p.tienda_nombre} | ${p.categoria_nombre || 'General'}</small>
            <p class="small mb-2">${p.descripcion || 'Sin descripción'}</p>
            <div class="small mb-2">
              <div><strong>Talla / Color:</strong> ${p.talla} / ${p.color}</div>
              <div><strong>Stock:</strong> ${p.stock_tienda} unid.</div>
            </div>

            <!-- 👇 REEMPLAZA DESDE AQUÍ HASTA EL CIERRE DE card-body POR EL BLOQUE DE LA CAPTURA -->
            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center gap-2">
              <span class="fw-bold text-primary">$${Number(p.precio_venta).toLocaleString('es-CO')}</span>
              <div class="d-flex gap-1">
                <button class="btn btn-outline-secondary btn-sm" onclick="verDetallePrenda(${p.id_inventario})">Detalle</button>
                <button class="btn btn-primary btn-sm" onclick="agregarAlCarrito(${p.id_inventario})">Agregar</button>
              </div>
            </div>
          </div>
        </div>
      </div>`;
  }).join('');
}
}

function agregarAlCarrito(idInventario) {
  const prenda = prendasCatalogo.find(item => parseInt(item.id_inventario, 10) === idInventario);
  if (!prenda) return;

  const existente = carrito.find(c => c.id_inventario === idInventario);
  const maxStock = parseInt(prenda.stock_tienda, 10);

  if (existente) {
    if (existente.cantidad + 1 > maxStock) {
      mostrarAlerta('No puedes agregar más unidades que el stock disponible.', 'warning');
      return;
    }
    existente.cantidad += 1;
  } else {
    carrito.push({
      id_inventario: idInventario,
      titulo: prenda.titulo,
      talla: prenda.talla,
      color: prenda.color,
      precio_venta: parseFloat(prenda.precio_venta),
      max_stock: maxStock,
      cantidad: 1
    });
  }

  guardarCarrito();
  mostrarAlerta(`"${prenda.titulo}" agregado al carrito.`, 'success');
}

function guardarCarrito() {
  localStorage.setItem('babashops_carrito', JSON.stringify(carrito));
  actualizarBadgeCarrito();
  renderCarritoModal();
}

function actualizarBadgeCarrito() {
  const totalUnidades = carrito.reduce((acc, item) => acc + item.cantidad, 0);
  document.getElementById('contadorCarrito').textContent = totalUnidades;
}

function renderCarritoModal() {
  <div class="d-flex align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidadCarrito(${idx}, -1)">-</button>
            <span class="btn btn-light disabled fw-semibold">${item.cantidad}</span>
            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidadCarrito(${idx}, 1)">+</button>
          </div>
          <span class="fw-semibold">$${Number(subtotal).toLocaleString('es-CO')}</span>
          <button class="btn btn-outline-danger btn-sm" onclick="quitarItemCarrito(${idx})">X</button>
        </div>
  const cuerpo = document.getElementById('cuerpoCarrito');
  const totalEl = document.getElementById('totalCarrito');
}

  function cambiarCantidadCarrito(index, delta) {
  const item = carrito[index];
  if (!item) return;

  const nuevaCant = item.cantidad + delta;
  if (nuevaCant <= 0) {
    quitarItemCarrito(index);
    return;
  }

  if (item.max_stock && nuevaCant > item.max_stock) {
    mostrarAlerta(`Máximo ${item.max_stock} unidades disponibles para "${item.titulo}".`, 'warning');
    return;
  }

  item.cantidad = nuevaCant;
  guardarCarrito();
}

  if (!carrito.length) {
    cuerpo.innerHTML = '<p class="text-muted mb-0">Tu carrito está vacío.</p>';
    totalEl.textContent = '0';
    return;
  }

  let total = 0;
  cuerpo.innerHTML = carrito.map((item, idx) => {
    const subtotal = item.precio_venta * item.cantidad;
    total += subtotal;
    return `
      <div class="d-flex justify-content-between align-items-center border-bottom py-2">
        <div>
          <div class="fw-semibold">${item.titulo} <small class="text-muted">(${item.talla} - ${item.color})</small></div>
          <small class="text-muted">$${Number(item.precio_venta).toLocaleString('es-CO')} x ${item.cantidad} unid.</small>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="fw-semibold">$${Number(subtotal).toLocaleString('es-CO')}</span>
          <button class="btn btn-outline-danger btn-sm" onclick="quitarItemCarrito(${idx})">X</button>
        </div>
      </div>`;
  }).join('');

  totalEl.textContent = Number(total).toLocaleString('es-CO');
}

function verDetallePrenda(idInventario) {
  const prenda = prendasCatalogo.find(item => parseInt(item.id_inventario, 10) === parseInt(idInventario, 10));
  if (!prenda) return;

  const imgSrc = prenda.imagen_url ? `../${prenda.imagen_url}` : '../assets/img/sin-imagen.png';
  const stock = parseInt(prenda.stock_tienda || 0, 10);

  document.getElementById('detalleTitulo').textContent = prenda.titulo;
  document.getElementById('cuerpoDetallePrenda').innerHTML = `
    <div class="text-center mb-3">
      <img src="${imgSrc}" alt="${prenda.titulo}" class="img-fluid rounded" style="max-height: 240px; object-fit: cover;" onerror="this.style.display='none'">
    </div>
    <p class="small text-muted mb-2">Tienda: <strong>${prenda.tienda_nombre}</strong> | Categoría: <strong>${prenda.categoria_nombre || 'General'}</strong></p>
    <p class="small mb-3">${prenda.descripcion || 'Sin descripción disponible.'}</p>
    <div class="row g-2 small bg-light p-2 rounded border mb-2">
      <div class="col-6"><strong>Talla:</strong> ${prenda.talla}</div>
      <div class="col-6"><strong>Color:</strong> ${prenda.color}</div>
      <div class="col-6"><strong>Stock disponible:</strong> <span class="badge bg-success">${stock} unid.</span></div>
      <div class="col-6"><strong>Precio:</strong> <span class="fw-bold text-primary">$${Number(prenda.precio_venta).toLocaleString('es-CO')}</span></div>
    </div>
  `;

  const btnAdd = document.getElementById('btnDetalleAgregar');
  btnAdd.disabled = stock <= 0;
  btnAdd.onclick = () => {
    agregarAlCarrito(parseInt(idInventario, 10));
    const modalEl = document.getElementById('modalDetallePrenda');
    const modalInst = bootstrap.Modal.getInstance(modalEl);
    if (modalInst) modalInst.hide();
  };

  const modalDetalle = new bootstrap.Modal(document.getElementById('modalDetallePrenda'));
  modalDetalle.show();
}

function quitarItemCarrito(index) {
  carrito.splice(index, 1);
  guardarCarrito();
}

function vaciarCarrito() {
  carrito = [];
  guardarCarrito();
}

async function confirmarCompra() {
  if (!carrito.length) {
    mostrarAlerta('Tu carrito está vacío.', 'warning');
    return;
  }

  const btn = document.getElementById('btnCheckout');
  btn.disabled = true;

  try {
    const fd = new FormData();
    fd.append('accion', 'checkout');
    fd.append('carrito', JSON.stringify(carrito));

    const res = await fetch('../modelos/cliente_operaciones.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (data.success) {
      vaciarCarrito();
      const modalEl = document.getElementById('modalCarrito');
      const modalInst = bootstrap.Modal.getInstance(modalEl);
      if (modalInst) modalInst.hide();
      mostrarAlerta(data.message, 'success');
      cargarDatosCliente();
    } else {
      mostrarAlerta(data.message, 'danger');
    }
  } catch (err) {
    mostrarAlerta('Error de red al confirmar la compra.', 'danger');
  } finally {
    btn.disabled = false;
  }
}

function renderMisPedidos(pedidos) {
  const cont = document.getElementById('contenedorMisPedidos');
  if (!pedidos.length) {
    cont.innerHTML = '<div class="col-12"><p class="text-muted mb-0">Aún no has realizado compras.</p></div>';
    return;
  }

  cont.innerHTML = pedidos.map(ped => {
    const itemsHtml = (ped.items || []).map(it =>
      `<li>${it.titulo} (${it.talla} - ${it.color}) x <strong>${it.cantidad}</strong> — $${Number(it.precio_unitario).toLocaleString('es-CO')} c/u</li>`
    ).join('');

    return `
      <div class="col-md-6">
        <div class="card border shadow-sm p-3 h-100">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="text-primary mb-0">Pedido #${ped.id_pedido_b2c} — ${ped.tienda_nombre}</h6>
            <span class="badge bg-primary">${ped.estado.toUpperCase()}</span>
          </div>
          <p class="text-muted small mb-2">Fecha: ${ped.fecha}</p>
          <ul class="small mb-2">${itemsHtml}</ul>
          <p class="fw-bold mb-0">Total Pagado: $${Number(ped.total).toLocaleString('es-CO')}</p>
        </div>
      </div>`;
  }).join('');
}