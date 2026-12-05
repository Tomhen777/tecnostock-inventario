<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDBConnection();

// Indicadores generales
$totalProductosActivos = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE estado = 1")->fetchColumn();
$totalCategoriasActivas = (int)$pdo->query("SELECT COUNT(*) FROM categorias WHERE estado = 1")->fetchColumn();
$totalMovimientos = (int)$pdo->query("SELECT COUNT(*) FROM movimientos")->fetchColumn();

// Productos activos con stock bajo (stock_actual < stock_minimo)
$stmtStockBajo = $pdo->query("
    SELECT p.id_producto, p.codigo, p.nombre, p.stock_actual, p.stock_minimo, c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON p.id_categoria = c.id_categoria
    WHERE p.estado = 1 AND p.stock_actual < p.stock_minimo
    ORDER BY (p.stock_minimo - p.stock_actual) DESC, p.nombre ASC
");
$productosStockBajo = $stmtStockBajo->fetchAll();

// Últimos 5 movimientos
$stmtUltimosMov = $pdo->query("
    SELECT m.fecha_hora, m.tipo, m.cantidad, m.observacion,
           p.codigo, p.nombre AS producto,
           u.nombre AS usuario
    FROM movimientos m
    INNER JOIN productos p ON m.id_producto = p.id_producto
    INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
    ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
    LIMIT 5
");
$ultimosMovimientos = $stmtUltimosMov->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Panel de Control</h1>
        <p class="text-muted mb-0">Resumen general del inventario de TecnoStock</p>
    </div>
    <div class="d-flex gap-2">
        <a href="producto_form.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Nuevo Producto
        </a>
        <a href="movimientos.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left-right me-1"></i> Registrar Movimiento
        </a>
    </div>
</div>

<!-- Tarjetas resumen -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Productos Activos</div>
                <div class="fs-2 fw-bold text-primary"><?= $totalProductosActivos ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Alertas de Stock Bajo</div>
                <div class="fs-2 fw-bold <?= count($productosStockBajo) > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= count($productosStockBajo) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Categorías Activas</div>
                <div class="fs-2 fw-bold text-dark"><?= $totalCategoriasActivas ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Movimientos Registrados</div>
                <div class="fs-2 fw-bold text-secondary"><?= $totalMovimientos ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Alerta de Stock Bajo -->
<?php if (count($productosStockBajo) > 0): ?>
<div class="alert alert-danger border-danger shadow-sm mb-4" role="alert">
    <div class="d-flex align-items-center mb-2">
        <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
        <strong>¡Atención! Hay <?= count($productosStockBajo) ?> producto(s) con stock bajo el mínimo definido:</strong>
    </div>
    <div class="table-responsive bg-white rounded border">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-center">Stock Actual</th>
                    <th class="text-center">Stock Mínimo</th>
                    <th class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productosStockBajo as $p): ?>
                <tr>
                    <td><code><?= htmlspecialchars($p['codigo']) ?></code></td>
                    <td class="fw-semibold"><?= htmlspecialchars($p['nombre']) ?></td>
                    <td><?= htmlspecialchars($p['categoria']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-danger"><?= (int)$p['stock_actual'] ?></span>
                    </td>
                    <td class="text-center"><?= (int)$p['stock_minimo'] ?></td>
                    <td class="text-end">
                        <a href="movimientos.php?producto=<?= (int)$p['id_producto'] ?>" class="btn btn-sm btn-outline-danger">
                            Reponer stock
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="alert alert-success shadow-sm mb-4" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    Todos los productos activos mantienen un nivel de stock igual o superior al mínimo definido.
</div>
<?php endif; ?>

<!-- Últimos movimientos -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Últimos Movimientos de Inventario</h2>
        <a href="movimientos.php" class="btn btn-sm btn-link text-decoration-none">Ver todos</a>
    </div>
    <div class="card-body p-0">
        <?php if (count($ultimosMovimientos) === 0): ?>
            <p class="text-muted p-3 mb-0">Aún no se han registrado movimientos.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Tipo</th>
                        <th>Producto</th>
                        <th class="text-center">Cantidad</th>
                        <th>Usuario</th>
                        <th>Observación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimosMovimientos as $m): ?>
                    <tr>
                        <td class="small text-muted"><?= htmlspecialchars($m['fecha_hora']) ?></td>
                        <td>
                            <?php if ($m['tipo'] === 'entrada'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Entrada</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Salida</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <code><?= htmlspecialchars($m['codigo']) ?></code>
                            <?= htmlspecialchars($m['producto']) ?>
                        </td>
                        <td class="text-center fw-semibold"><?= (int)$m['cantidad'] ?></td>
                        <td class="small"><?= htmlspecialchars($m['usuario']) ?></td>
                        <td class="small text-muted"><?= htmlspecialchars($m['observacion'] ?: '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
