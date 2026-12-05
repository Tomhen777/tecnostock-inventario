<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDBConnection();
$mensaje = '';
$tipoMensaje = 'success';

// Cambio de estado (desactivar / reactivar) - Nunca se elimina físicamente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['id_producto'])) {
    $idProducto = (int)$_POST['id_producto'];
    $accion = $_POST['accion'];

    if ($idProducto > 0 && in_array($accion, ['desactivar', 'activar'], true)) {
        $nuevoEstado = ($accion === 'activar') ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE productos SET estado = :estado WHERE id_producto = :id");
        $stmt->execute([':estado' => $nuevoEstado, ':id' => $idProducto]);
        $mensaje = $nuevoEstado === 1
            ? 'Producto reactivado correctamente.'
            : 'Producto desactivado correctamente (el historial se conserva intacto).';
    }
}

// Filtros de búsqueda
$busqueda = trim($_GET['q'] ?? '');
$idCategoria = (int)($_GET['categoria'] ?? 0);
$estadoFiltro = $_GET['estado'] ?? '1'; // Por defecto muestra activos

// Cargar categorías para el filtro
$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC")->fetchAll();

// Construir consulta dinámica segura con PDO
$sql = "
    SELECT p.*, c.nombre AS nombre_categoria
    FROM productos p
    INNER JOIN categorias c ON p.id_categoria = c.id_categoria
    WHERE 1=1
";
$params = [];

if ($busqueda !== '') {
    $sql .= " AND (p.codigo LIKE :busqueda1 OR p.nombre LIKE :busqueda2)";
    $params[':busqueda1'] = '%' . $busqueda . '%';
    $params[':busqueda2'] = '%' . $busqueda . '%';
}

if ($idCategoria > 0) {
    $sql .= " AND p.id_categoria = :id_categoria";
    $params[':id_categoria'] = $idCategoria;
}

if ($estadoFiltro === '1' || $estadoFiltro === '0') {
    $sql .= " AND p.estado = :estado";
    $params[':estado'] = (int)$estadoFiltro;
}

$sql .= " ORDER BY p.estado DESC, p.nombre ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Catálogo de Productos</h1>
        <p class="text-muted mb-0">Consulta, búsqueda, edición y control de estado de productos</p>
    </div>
    <a href="producto_form.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Registrar Producto
    </a>
</div>

<?php if ($mensaje !== ''): ?>
<div class="alert alert-<?= $tipoMensaje ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mensaje) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Barra de búsqueda y filtros -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="productos.php" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Buscar por código o nombre</label>
                <input type="text" class="form-control" id="q" name="q"
                       value="<?= htmlspecialchars($busqueda) ?>"
                       placeholder="Ej: TEC-001 o Cable USB-C">
            </div>
            <div class="col-md-3">
                <label for="categoria" class="form-label small fw-semibold">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="0">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id_categoria'] ?>" <?= $idCategoria === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="estado" class="form-label small fw-semibold">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="1" <?= $estadoFiltro === '1' ? 'selected' : '' ?>>Activos</option>
                    <option value="0" <?= $estadoFiltro === '0' ? 'selected' : '' ?>>Desactivados</option>
                    <option value="todos" <?= $estadoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i> Buscar
                </button>
                <a href="productos.php" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($productos) === 0): ?>
            <div class="p-4 text-center text-muted">
                No se encontraron productos con los filtros seleccionados.
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center">Stock Actual</th>
                        <th class="text-center">Stock Mín.</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                    <?php
                        $esStockBajo = ((int)$p['estado'] === 1) && ((int)$p['stock_actual'] < (int)$p['stock_minimo']);
                    ?>
                    <tr class="<?= $esStockBajo ? 'table-danger' : '' ?>">
                        <td><code><?= htmlspecialchars($p['codigo']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($p['nombre']) ?></div>
                            <?php if (!empty($p['descripcion'])): ?>
                                <div class="small text-muted text-truncate" style="max-width: 260px;">
                                    <?= htmlspecialchars($p['descripcion']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['nombre_categoria']) ?></td>
                        <td class="text-end">$<?= number_format((float)$p['precio'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <span class="fw-bold <?= $esStockBajo ? 'text-danger' : '' ?>">
                                <?= (int)$p['stock_actual'] ?>
                            </span>
                            <?php if ($esStockBajo): ?>
                                <span class="badge bg-danger ms-1" title="Stock bajo el mínimo">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Bajo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-muted"><?= (int)$p['stock_minimo'] ?></td>
                        <td class="text-center">
                            <?php if ((int)$p['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Desactivado</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="producto_form.php?id=<?= (int)$p['id_producto'] ?>"
                               class="btn btn-sm btn-outline-primary" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="productos.php" class="d-inline"
                                  onsubmit="return confirm('¿Confirmas cambiar el estado de este producto?');">
                                <input type="hidden" name="id_producto" value="<?= (int)$p['id_producto'] ?>">
                                <?php if ((int)$p['estado'] === 1): ?>
                                    <input type="hidden" name="accion" value="desactivar">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar">
                                        <i class="bi bi-slash-circle"></i>
                                    </button>
                                <?php else: ?>
                                    <input type="hidden" name="accion" value="activar">
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Reactivar">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
