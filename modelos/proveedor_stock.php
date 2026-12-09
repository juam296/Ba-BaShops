<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/verificar_rol.php';
require_once __DIR__ . '/../config/conexion.php';

$usuario = exigirRol([3]); // 3 = proveedor
$idProveedor = (int)$usuario['usuario_id'];
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $accion = $_GET['accion'] ?? 'listar';

        if ($accion === 'categorias') {
            $stmtCat = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre ASC');
            echo json_encode(['ok' => true, 'categorias' => $stmtCat->fetchAll()]);
            exit;
        }

        $stmt = $pdo->prepare(
            'SELECT p.id, p.titulo, p.descripcion, p.talla, p.color,
                    p.precio_mayorista, p.lote_minimo, p.stock_mayorista, p.estado,
                    c.id AS id_categoria, c.nombre AS categoria
             FROM prendas p
             LEFT JOIN categorias c ON c.id = p.id_categoria
             WHERE p.id_proveedor = :id_proveedor
             ORDER BY p.id DESC'
        );
        $stmt->execute([':id_proveedor' => $idProveedor]);
        $prendas = $stmt->fetchAll();

        foreach ($prendas as &$prenda) {
            $stock = (int)$prenda['stock_mayorista'];
            $lote  = (int)$prenda['lote_minimo'];
            $prenda['stock_bajo'] = ($stock <= 5) || ($stock <= $lote);
        }
        unset($prenda);

        echo json_encode(['ok' => true, 'prendas' => $prendas]);
        exit;
    }

    if ($metodo === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $idPrenda = (int)($input['id_prenda'] ?? 0);
        $talla    = trim((string)($input['talla'] ?? ''));
        $color    = trim((string)($input['color'] ?? ''));
        $stock    = filter_var($input['stock_mayorista'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        if ($idPrenda <= 0 || $talla === '' || $color === '' || $stock === false) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Datos inválidos para actualizar el stock.']);
            exit;
        }

        $stmtCheck = $pdo->prepare('SELECT id FROM prendas WHERE id = :id AND id_proveedor = :id_proveedor LIMIT 1');
        $stmtCheck->execute([
            ':id'           => $idPrenda,
            ':id_proveedor' => $idProveedor,
        ]);

        if (!$stmtCheck->fetch()) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Prenda no encontrada o no pertenece a tu cuenta.']);
            exit;
        }

        $stmtUpdate = $pdo->prepare(
            'UPDATE prendas
             SET talla = :talla, color = :color, stock_mayorista = :stock
             WHERE id = :id AND id_proveedor = :id_proveedor'
        );
        $stmtUpdate->execute([
            ':talla'        => $talla,
            ':color'        => $color,
            ':stock'        => $stock,
            ':id'           => $idPrenda,
            ':id_proveedor' => $idProveedor,
        ]);

        echo json_encode([
            'ok'      => true,
            'message' => 'Stock, talla y color actualizados correctamente.',
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Error al gestionar el stock mayorista.']);
}