<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/sesion_guard.php';

verificarSesion([1]); // Solo rol Cliente
$idCliente = (int)($_SESSION['id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? 0);
if ($idCliente <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.', 'redirect' => 'login.html']);
    exit;
}

try {
    // 1. LISTAR CATÁLOGO PÚBLICO, CATEGORÍAS E HISTORIAL DE PEDIDOS DEL CLIENTE
    if ($accion === 'listar_todo') {
        $categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll();

        $stmtCat = $pdo->query("
            SELECT it.id_inventario, it.id_tienda, it.id_prenda, it.stock_tienda, it.precio_venta,
                   pr.titulo, pr.descripcion, pr.talla, pr.color, pr.imagen_url, pr.id_categoria,
                   c.nombre AS categoria_nombre, u.nombre_negocio AS tienda_nombre
            FROM inventario_tienda it
            INNER JOIN prendas pr ON it.id_prenda = pr.id_prenda
            INNER JOIN usuarios u ON it.id_tienda = u.id
            LEFT JOIN categorias c ON pr.id_categoria = c.id_categoria
            WHERE it.visible_publico = 1 AND it.stock_tienda > 0 AND pr.estado = 'publicado'
            ORDER BY it.id_inventario DESC
        ");
        $catalogo = $stmtCat->fetchAll();

        $stmtPedidos = $pdo->prepare("
            SELECT pb.id_pedido_b2c, pb.total, pb.estado, pb.fecha, u.nombre_negocio AS tienda_nombre
            FROM pedidos_b2c pb
            INNER JOIN usuarios u ON pb.id_tienda = u.id
            WHERE pb.id_cliente = :id_cli
            ORDER BY pb.id_pedido_b2c DESC
        ");
        $stmtPedidos->execute([':id_cli' => $idCliente]);
        $pedidos = $stmtPedidos->fetchAll();

        $stmtDet = $pdo->prepare("
            SELECT d.cantidad, d.precio_unitario, pr.titulo, pr.talla, pr.color
            FROM detalle_b2c d
            INNER JOIN prendas pr ON d.id_prenda = pr.id_prenda
            WHERE d.id_pedido_b2c = :id_ped
        ");
        foreach ($pedidos as &$ped) {
            $stmtDet->execute([':id_ped' => $ped['id_pedido_b2c']]);
            $ped['items'] = $stmtDet->fetchAll();
        }

        echo json_encode([
            'success'    => true,
            'categorias' => $categorias,
            'catalogo'   => $catalogo,
            'pedidos'    => $pedidos
        ]);
        exit;
    }

    // 2. PROCESAR CHECKOUT / COMPRA DEL CLIENTE
    if ($accion === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawCarrito = $_POST['carrito'] ?? '[]';
        $carrito = json_decode($rawCarrito, true);

        if (!is_array($carrito) || empty($carrito)) {
            echo json_encode(['success' => false, 'message' => 'Tu carrito está vacío.']);
            exit;
        }

        // Agrupar ítems por id_tienda para generar pedidos limpios por tienda
        $porTienda = [];
        foreach ($carrito as $item) {
            $idInv = (int)($item['id_inventario'] ?? 0);
            $cant  = (int)($item['cantidad'] ?? 0);
            if ($idInv <= 0 || $cant <= 0) {
                continue;
            }
            $porTienda[$idInv] = ($porTienda[$idInv] ?? 0) + $cant;
        }

        if (empty($porTienda)) {
            echo json_encode(['success' => false, 'message' => 'No hay cantidades válidas en el carrito.']);
            exit;
        }

        $pdo->beginTransaction();

        $gruposTienda = [];
        foreach ($porTienda as $idInv => $cantSolicitada) {
            $stmtInv = $pdo->prepare("
                SELECT id_inventario, id_tienda, id_prenda, stock_tienda, precio_venta
                FROM inventario_tienda
                WHERE id_inventario = :id_inv AND visible_publico = 1 FOR UPDATE
            ");
            $stmtInv->execute([':id_inv' => $idInv]);
            $fila = $stmtInv->fetch();

            if (!$fila) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Una de las prendas ya no está disponible.']);
                exit;
            }

            if ($cantSolicitada > (int)$fila['stock_tienda']) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Stock insuficiente para una de las prendas seleccionadas.']);
                exit;
            }

            $idTienda = (int)$fila['id_tienda'];
            $gruposTienda[$idTienda][] = [
                'id_inventario' => $idInv,
                'id_prenda'     => (int)$fila['id_prenda'],
                'cantidad'      => $cantSolicitada,
                'precio_venta'  => (float)$fila['precio_venta']
            ];
        }

        $idsCreados = [];
        foreach ($gruposTienda as $idTienda => $productos) {
            $totalPedido = 0;
            foreach ($productos as $prod) {
                $totalPedido += $prod['precio_venta'] * $prod['cantidad'];
            }

            $stmtPed = $pdo->prepare("
                INSERT INTO pedidos_b2c (id_cliente, id_tienda, total, estado)
                VALUES (:id_cli, :id_tie, :total, 'confirmado')
            ");
            $stmtPed->execute([
                ':id_cli' => $idCliente,
                ':id_tie' => $idTienda,
                ':total'  => $totalPedido
            ]);
            $idPedido = (int)$pdo->lastInsertId();
            $idsCreados[] = '#' . $idPedido;

            $stmtDet = $pdo->prepare("
                INSERT INTO detalle_b2c (id_pedido_b2c, id_prenda, cantidad, precio_unitario)
                VALUES (:id_ped, :id_pre, :cant, :precio)
            ");
            $stmtDesc = $pdo->prepare("
                UPDATE inventario_tienda
                SET stock_tienda = stock_tienda - :cant
                WHERE id_inventario = :id_inv
            ");

            foreach ($productos as $prod) {
                $stmtDet->execute([
                    ':id_ped' => $idPedido,
                    ':id_pre' => $prod['id_prenda'],
                    ':cant'   => $prod['cantidad'],
                    ':precio' => $prod['precio_venta']
                ]);
                $stmtDesc->execute([
                    ':cant'   => $prod['cantidad'],
                    ':id_inv' => $prod['id_inventario']
                ]);
            }
        }

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Compra confirmada. Pedido(s) generado(s): ' . implode(', ', $idsCreados) . '.'
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Acción no reconocida.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al procesar la compra.']);
}