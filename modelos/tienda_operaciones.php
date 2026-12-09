<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/sesion_guard.php';

verificarSesion([2]); // Solo rol Tienda
$idTienda = (int)($_SESSION['id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? 0);
if ($idTienda <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.', 'redirect' => 'login.html']);
    exit;
}
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

try {
    // 1. LISTAR CATÁLOGO B2B, PEDIDOS B2B DE LA TIENDA E INVENTARIO DE LA TIENDA
    if ($accion === 'listar_todo') {
        $stmtCatalogo = $pdo->query("
            SELECT p.*, c.nombre AS categoria_nombre, u.nombre_negocio AS proveedor_nombre
            FROM prendas p
            LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
            INNER JOIN usuarios u ON p.id_proveedor = u.id
            WHERE p.estado = 'publicado' AND p.stock_mayorista > 0
            ORDER BY p.id_prenda DESC
        ");
        $catalogoB2B = $stmtCatalogo->fetchAll();

        $stmtPedidos = $pdo->prepare("
            SELECT pb.*, u.nombre_negocio AS proveedor_nombre
            FROM pedidos_b2b pb
            INNER JOIN usuarios u ON pb.id_proveedor = u.id
            WHERE pb.id_tienda = :id_tienda
            ORDER BY pb.id_pedido_b2b DESC
        ");
        $stmtPedidos->execute([':id_tienda' => $idTienda]);
        $pedidosB2B = $stmtPedidos->fetchAll();

        $stmtDet = $pdo->prepare("
            SELECT d.cantidad, d.precio_unitario, pr.titulo, pr.talla, pr.color
            FROM detalle_b2b d
            INNER JOIN prendas pr ON d.id_prenda = pr.id_prenda
            WHERE d.id_pedido_b2b = :id_ped
        ");
        foreach ($pedidosB2B as &$ped) {
            $stmtDet->execute([':id_ped' => $ped['id_pedido_b2b']]);
            $ped['items'] = $stmtDet->fetchAll();
        }

        $stmtInv = $pdo->prepare("
            SELECT it.*, pr.titulo, pr.talla, pr.color, pr.imagen_url, pr.precio_mayorista, c.nombre AS categoria_nombre
            FROM inventario_tienda it
            INNER JOIN prendas pr ON it.id_prenda = pr.id_prenda
            LEFT JOIN categorias c ON pr.id_categoria = c.id_categoria
            WHERE it.id_tienda = :id_tienda
            ORDER BY it.id_inventario DESC
        ");
        $stmtInv->execute([':id_tienda' => $idTienda]);
        $inventario = $stmtInv->fetchAll();

        $stmtCats = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC");
        $categorias = $stmtCats->fetchAll();

        echo json_encode([
            'success'      => true,
            'catalogo_b2b' => $catalogoB2B,
            'pedidos_b2b'  => $pedidosB2B,
            'inventario'   => $inventario
        ]);
        exit;
    }

    // 2. CREAR PEDIDO MAYORISTA B2B
    if ($accion === 'crear_pedido_b2b' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPrenda = (int)($_POST['id_prenda'] ?? 0);
        $cantidad = (int)($_POST['cantidad'] ?? 0);

        if ($idPrenda <= 0 || $cantidad <= 0) {
            echo json_encode(['success' => false, 'message' => 'Selecciona una prenda y una cantidad válida.']);
            exit;
        }

        $pdo->beginTransaction();

        $stmtPrenda = $pdo->prepare("SELECT * FROM prendas WHERE id_prenda = :id AND estado = 'publicado' FOR UPDATE");
        $stmtPrenda->execute([':id' => $idPrenda]);
        $prenda = $stmtPrenda->fetch();

        if (!$prenda) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'La prenda no está disponible.']);
            exit;
        }

        if ($cantidad < (int)$prenda['lote_minimo']) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'La cantidad debe ser al menos el lote mínimo (' . $prenda['lote_minimo'] . ' unidades).']);
            exit;
        }

        if ($cantidad > (int)$prenda['stock_mayorista']) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Stock mayorista insuficiente (' . $prenda['stock_mayorista'] . ' disponibles).']);
            exit;
        }

        $precioUnit = (float)$prenda['precio_mayorista'];
        $total = $precioUnit * $cantidad;

        $stmtPedido = $pdo->prepare("
            INSERT INTO pedidos_b2b (id_tienda, id_proveedor, total, estado)
            VALUES (:id_tienda, :id_prov, :total, 'pendiente')
        ");
        $stmtPedido->execute([
            ':id_tienda' => $idTienda,
            ':id_prov'   => (int)$prenda['id_proveedor'],
            ':total'     => $total
        ]);
        $idPedidoB2B = (int)$pdo->lastInsertId();

        $stmtDetalle = $pdo->prepare("
            INSERT INTO detalle_b2b (id_pedido_b2b, id_prenda, cantidad, precio_unitario)
            VALUES (:id_ped, :id_pre, :cant, :precio)
        ");
        $stmtDetalle->execute([
            ':id_ped' => $idPedidoB2B,
            ':id_pre' => $idPrenda,
            ':cant'   => $cantidad,
            ':precio' => $precioUnit
        ]);

        $stmtStock = $pdo->prepare("
            UPDATE prendas SET stock_mayorista = stock_mayorista - :cant WHERE id_prenda = :id_pre
        ");
        $stmtStock->execute([
            ':cant'   => $cantidad,
            ':id_pre' => $idPrenda
        ]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Pedido mayorista #' . $idPedidoB2B . ' enviado al proveedor.']);
        exit;
    }

    // 3. CONFIRMAR RECEPCIÓN DE PEDIDO B2B Y SUMAR A INVENTARIO DE LA TIENDA
    if ($accion === 'confirmar_recepcion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPedido = (int)($_POST['id_pedido_b2b'] ?? 0);
        if ($idPedido <= 0) {
            echo json_encode(['success' => false, 'message' => 'Pedido no válido.']);
            exit;
        }

        $pdo->beginTransaction();

        $stmtPed = $pdo->prepare("
            SELECT * FROM pedidos_b2b
            WHERE id_pedido_b2b = :id AND id_tienda = :id_tienda FOR UPDATE
        ");
        $stmtPed->execute([':id' => $idPedido, ':id_tienda' => $idTienda]);
        $pedido = $stmtPed->fetch();

        if (!$pedido) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Pedido no encontrado.']);
            exit;
        }

        if ($pedido['estado'] !== 'despachado') {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Solo puedes confirmar recepción de pedidos en estado despachado.']);
            exit;
        }

        $stmtItems = $pdo->prepare("SELECT id_prenda, cantidad, precio_unitario FROM detalle_b2b WHERE id_pedido_b2b = :id_ped");
        $stmtItems->execute([':id_ped' => $idPedido]);
        $items = $stmtItems->fetchAll();

        foreach ($items as $item) {
            $idPrenda = (int)$item['id_prenda'];
            $cant = (int)$item['cantidad'];
            $precioSugerido = round((float)$item['precio_unitario'] * 1.35, 2);

            $stmtExiste = $pdo->prepare("
                SELECT id_inventario, stock_tienda
                FROM inventario_tienda
                WHERE id_tienda = :id_tienda AND id_prenda = :id_prenda
                LIMIT 1
            ");
            $stmtExiste->execute([':id_tienda' => $idTienda, ':id_prenda' => $idPrenda]);
            $invRow = $stmtExiste->fetch();

            if ($invRow) {
                $pdo->prepare("
                    UPDATE inventario_tienda
                    SET stock_tienda = stock_tienda + :cant
                    WHERE id_inventario = :id_inv
                ")->execute([':cant' => $cant, ':id_inv' => $invRow['id_inventario']]);
            } else {
                $pdo->prepare("
                    INSERT INTO inventario_tienda (id_tienda, id_prenda, stock_tienda, precio_venta, visible_publico)
                    VALUES (:id_tienda, :id_prenda, :cant, :precio_venta, 1)
                ")->execute([
                    ':id_tienda'    => $idTienda,
                    ':id_prenda'    => $idPrenda,
                    ':cant'         => $cant,
                    ':precio_venta' => $precioSugerido
                ]);
            }
        }

        $pdo->prepare("UPDATE pedidos_b2b SET estado = 'recibido' WHERE id_pedido_b2b = :id")
            ->execute([':id' => $idPedido]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Recepción confirmada. Las unidades ya están en tu inventario.']);
        exit;
    }

   if ($accion === 'actualizar_inventario' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idInv = (int)($_POST['id_inventario'] ?? 0);
        $precioVenta = (float)($_POST['precio_venta'] ?? 0);
        $visible = ((int)($_POST['visible_publico'] ?? 1)) === 1 ? 1 : 0;
        $idCategoria = (int)($_POST['id_categoria'] ?? 0);

        if ($idInv <= 0 || $precioVenta <= 0) {
            echo json_encode(['success' => false, 'message' => 'Ingresa un precio de venta válido.']);
            exit;
        }

        // Actualiza precio y visibilidad en inventario_tienda
        $stmt = $pdo->prepare("
            UPDATE inventario_tienda
            SET precio_venta = :precio, visible_publico = :vis
            WHERE id_inventario = :id_inv AND id_tienda = :id_tienda
        ");
        $stmt->execute([
            ':precio'    => $precioVenta,
            ':vis'       => $visible,
            ':id_inv'    => $idInv,
            ':id_tienda' => $idTienda
        ]);

        // Asocia la categoría seleccionada (HU 14) en prendas o inventario_tienda según tu esquema
        if ($idCategoria > 0) {
            $stmtPrenda = $pdo->prepare("SELECT id_prenda FROM inventario_tienda WHERE id_inventario = :id_inv AND id_tienda = :id_tienda");
            $stmtPrenda->execute([':id_inv' => $idInv, ':id_tienda' => $idTienda]);
            $rowInv = $stmtPrenda->fetch();
            if ($rowInv) {
                $pdo->prepare("UPDATE prendas SET id_categoria = :cat WHERE id_prenda = :id_p")
                    ->execute([':cat' => $idCategoria, ':id_p' => $rowInv['id_prenda']]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Precio, categoría y visibilidad actualizados.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Acción no reconocida.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno en el servidor.']);
}