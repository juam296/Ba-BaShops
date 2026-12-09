<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/verificar_rol.php';
require_once __DIR__ . '/../config/conexion.php';

$usuario = exigirRol([3]); // 3 = proveedor
$idProveedor = (int)$usuario['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

$estado = trim((string)($_GET['estado'] ?? 'todos'));
$estadosValidos = ['pendiente', 'en_preparacion', 'despachado', 'recibido'];

try {
    $sql = 'SELECT pb.id, pb.id_tienda, pb.total, pb.estado, pb.codigo_guia, pb.fecha_pedido,
                   u.nombre AS representante_tienda,
                   COALESCE(u.nombre_negocio, u.nombre) AS nombre_tienda
            FROM pedidos_b2b pb
            INNER JOIN usuarios u ON u.id = pb.id_tienda
            WHERE pb.id_proveedor = :id_proveedor';
    $params = [':id_proveedor' => $idProveedor];

    if ($estado !== '' && $estado !== 'todos' && in_array($estado, $estadosValidos, true)) {
        $sql .= ' AND pb.estado = :estado';
        $params[':estado'] = $estado;
    }

    $sql .= ' ORDER BY pb.fecha_pedido DESC, pb.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();

    if (!empty($pedidos)) {
        $idsPedidos = array_map(static fn($p) => (int)$p['id'], $pedidos);
        $placeholders = implode(',', array_fill(0, count($idsPedidos), '?'));

        $stmtDet = $pdo->prepare(
            "SELECT db.id_pedido_b2b, db.id_prenda, db.cantidad, db.precio_unitario, db.subtotal,
                    p.titulo, p.talla, p.color
             FROM detalle_b2b db
             INNER JOIN prendas p ON p.id = db.id_prenda
             WHERE db.id_pedido_b2b IN ($placeholders)"
        );
        $stmtDet->execute($idsPedidos);
        $detalles = $stmtDet->fetchAll();

        $detallesPorPedido = [];
        foreach ($detalles as $det) {
            $idPed = (int)$det['id_pedido_b2b'];
            $detallesPorPedido[$idPed][] = [
                'id_prenda'       => (int)$det['id_prenda'],
                'titulo'          => (string)$det['titulo'],
                'talla'           => (string)$det['talla'],
                'color'           => (string)$det['color'],
                'cantidad'        => (int)$det['cantidad'],
                'precio_unitario' => (float)$det['precio_unitario'],
                'subtotal'        => (float)$det['subtotal'],
            ];
        }

        foreach ($pedidos as &$pedido) {
            $idPed = (int)$pedido['id'];
            $pedido['items'] = $detallesPorPedido[$idPed] ?? [];
        }
        unset($pedido);
    }

    echo json_encode([
        'ok'      => true,
        'pedidos' => $pedidos,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Error al cargar los pedidos recibidos.']);
}