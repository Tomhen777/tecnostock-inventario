<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$paginaActual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Sistema de Inventario</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Estilos propios -->
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<?php if (!empty($_SESSION['id_usuario'])): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-box-seam me-1"></i> TecnoStock
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTecnoStock">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarTecnoStock">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'index.php' ? 'active fw-semibold' : '' ?>" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i> Panel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($paginaActual, ['productos.php', 'producto_form.php']) ? 'active fw-semibold' : '' ?>" href="productos.php">
                        <i class="bi bi-tags me-1"></i> Productos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'movimientos.php' ? 'active fw-semibold' : '' ?>" href="movimientos.php">
                        <i class="bi bi-arrow-left-right me-1"></i> Movimientos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'categorias.php' ? 'active fw-semibold' : '' ?>" href="categorias.php">
                        <i class="bi bi-folder2-open me-1"></i> Categorías
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center text-white gap-3">
                <span class="small">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario') ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Salir
                </a>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container my-4 flex-grow-1">
