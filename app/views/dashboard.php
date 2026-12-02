<?php
session_start();

// Evita que el navegador guarde esta página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

require_once '../models/Resumen.php';

// Datos del resumen del mes
$ingresos = 0;
$egresos = 0;
$deuda = 0;
$metas = [];
$error = '';
try {
    $resumenModel = new Resumen();
    $ingresos = $resumenModel->ingresosMes($_SESSION['id_usuario']);
    $egresos = $resumenModel->egresosMes($_SESSION['id_usuario']);
    $deuda = $resumenModel->deudaPendiente($_SESSION['id_usuario']);
    $metas = $resumenModel->metas($_SESSION['id_usuario']);
} catch (PDOException $e) {
    $error = 'No se pudo cargar el resumen. Intenta más tarde.';
}
$balance = $ingresos - $egresos;

// Nombre del mes actual
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$nombreMes = $meses[date('n') - 1] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — GFI</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #0f0f0f; }
  </style>
</head>
<body>
  <div class="container py-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="mb-0">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre']); ?></h2>
        <p class="text-secondary mb-0">Tu plataforma de gestión financiera</p>
      </div>
      <div class="d-flex align-items-center gap-3">
        <img src="../img/logo_web.png" alt="GFI" height="55" class="d-none d-sm-block">
        <button type="button" class="btn btn-warning fw-bold" data-bs-toggle="modal" data-bs-target="#modalLogout">
          <i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión
        </button>
      </div>
    </div>

    <!-- Navegación a las secciones -->
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="demo-cruds/valentincrud.php" class="btn btn-outline-warning"><i class="fas fa-crown me-2"></i>Mi membresía</a>
      <a href="demo-cruds/aldrickcrud.php" class="btn btn-outline-warning"><i class="fas fa-arrow-down me-2"></i>Ingresos</a>
      <a href="demo-cruds/egresoscrud.php" class="btn btn-outline-warning"><i class="fas fa-arrow-up me-2"></i>Egresos</a>
      <a href="demo-cruds/azrielcrud.php" class="btn btn-outline-warning"><i class="fas fa-credit-card me-2"></i>Deudas</a>
      <a href="demo-cruds/anitacrud.php" class="btn btn-outline-warning"><i class="fas fa-piggy-bank me-2"></i>Metas</a>
      <a href="demo-cruds/patriciocrud.php" class="btn btn-outline-warning"><i class="fas fa-quote-right me-2"></i>Testimonios</a>
    </div>

    <?php if ($error != ''): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Resumen del mes -->
    <h5 class="mb-3">Resumen de <?php echo $nombreMes; ?></h5>
    <div class="row">
      <div class="col-md-6 col-lg-3 mb-3">
        <div class="card h-100"><div class="card-body">
          <small class="text-secondary text-uppercase"><i class="fas fa-arrow-down text-success me-1"></i> Ingresos</small>
          <h3 class="mt-2 mb-0">$<?php echo number_format($ingresos, 2); ?></h3>
        </div></div>
      </div>
      <div class="col-md-6 col-lg-3 mb-3">
        <div class="card h-100"><div class="card-body">
          <small class="text-secondary text-uppercase"><i class="fas fa-arrow-up text-danger me-1"></i> Egresos</small>
          <h3 class="mt-2 mb-0">$<?php echo number_format($egresos, 2); ?></h3>
        </div></div>
      </div>
      <div class="col-md-6 col-lg-3 mb-3">
        <div class="card h-100"><div class="card-body">
          <small class="text-secondary text-uppercase"><i class="fas fa-balance-scale text-warning me-1"></i> Balance</small>
          <h3 class="mt-2 mb-0 <?php echo $balance < 0 ? 'text-danger' : 'text-success'; ?>">$<?php echo number_format($balance, 2); ?></h3>
        </div></div>
      </div>
      <div class="col-md-6 col-lg-3 mb-3">
        <div class="card h-100"><div class="card-body">
          <small class="text-secondary text-uppercase"><i class="fas fa-credit-card text-warning me-1"></i> Deuda pendiente</small>
          <h3 class="mt-2 mb-0">$<?php echo number_format($deuda, 2); ?></h3>
        </div></div>
      </div>
    </div>

    <!-- Avance de metas -->
    <h5 class="mt-3 mb-3">Avance de mis metas</h5>
    <div class="card">
      <div class="card-body">
        <?php if (count($metas) == 0): ?>
          <p class="text-secondary mb-0">Aún no tienes metas. Crea una en la sección Metas.</p>
        <?php endif; ?>

        <?php foreach ($metas as $meta): ?>
          <?php
            $porcentaje = 0;
            if ($meta['monto_objetivo'] > 0) {
                $porcentaje = round($meta['monto_actual_ahorrado'] / $meta['monto_objetivo'] * 100);
            }
            if ($porcentaje > 100) {
                $porcentaje = 100;
            }
          ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between">
              <span><?php echo htmlspecialchars($meta['nombre']); ?></span>
              <small class="text-secondary">$<?php echo number_format($meta['monto_actual_ahorrado'], 2); ?> de $<?php echo number_format($meta['monto_objetivo'], 2); ?></small>
            </div>
            <div class="progress" role="progressbar" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar bg-warning text-dark" style="width: <?php echo $porcentaje; ?>%"><?php echo $porcentaje; ?>%</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Modal de confirmación: cerrar sesión (lleva su propio formulario) -->
  <div class="modal fade" id="modalLogout" tabindex="-1" aria-labelledby="modalLogoutTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="formLogout" method="POST" action="../controllers/AuthController.php">
          <input type="hidden" name="accion" value="logout">
          <div class="modal-header">
            <h5 class="modal-title" id="modalLogoutTitulo">Cerrar sesión</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">¿Seguro que deseas cerrar tu sesión?</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-warning">Sí, cerrar sesión</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/dashboard.js"></script>
</body>
</html>
