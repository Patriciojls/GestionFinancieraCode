<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../../models/Deuda.php';

// Mensaje que dejó el controlador (se muestra una sola vez)
$mensaje = '';
$tipo = '';
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipo = $_SESSION['tipo'];
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo']);
}

// Datos de la página
$deudas = [];
try {
    $deudaModel = new Deuda();
    $deudas = $deudaModel->obtenerPorUsuario($_SESSION['id_usuario']);
} catch (PDOException $e) {
    $mensaje = 'No se pudieron cargar las deudas. Intenta más tarde.';
    $tipo = 'error';
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Deudas — GFI</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #0f0f0f; }
  </style>
</head>
<body>
  <div class="container py-4">

    <!-- Encabezado: título a la izquierda y logo a la derecha -->
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <a href="../dashboard.php" class="text-warning text-decoration-none"><i class="fas fa-arrow-left"></i> Volver al dashboard</a>
        <h2 class="mt-3"><i class="fas fa-credit-card"></i> Deudas</h2>
        <p class="text-secondary">Registra tus deudas y lleva el control de tus pagos</p>
      </div>
      <img src="../../img/logo_web.png" alt="GFI" height="55" class="d-none d-sm-block">
    </div>

    <!-- Mensaje de éxito o error -->
    <?php if ($mensaje != ''): ?>
      <div class="alert alert-<?php echo $tipo == 'exito' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($mensaje); ?>
      </div>
    <?php endif; ?>

    <div class="row">
      <div class="col-md-4 mb-4">

        <!-- Formulario: nueva deuda -->
        <div class="card mb-4">
          <div class="card-body">
            <h5 class="card-title">Nueva deuda</h5>

            <form id="formDeuda" method="POST" action="../../controllers/DeudaController.php" novalidate>
              <input type="hidden" name="accion" value="crear">

              <div class="mb-3">
                <label for="nombre" class="form-label">Nombre de la deuda</label>
                <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" placeholder="Ej. Préstamo del banco">
                <div class="invalid-feedback" id="error-nombre"></div>
              </div>

              <div class="mb-3">
                <label for="monto_total" class="form-label">Monto total</label>
                <input type="text" class="form-control" id="monto_total" name="monto_total" placeholder="0.00">
                <div class="invalid-feedback" id="error-monto_total"></div>
              </div>

              <div class="mb-3">
                <label for="tasa_interes_anual" class="form-label">Tasa de interés anual (%)</label>
                <input type="text" class="form-control" id="tasa_interes_anual" name="tasa_interes_anual" placeholder="0">
                <div class="invalid-feedback" id="error-tasa_interes_anual"></div>
              </div>

              <div class="mb-3">
                <label for="pago_mensual" class="form-label">Pago mensual</label>
                <input type="text" class="form-control" id="pago_mensual" name="pago_mensual" placeholder="0.00">
                <div class="invalid-feedback" id="error-pago_mensual"></div>
              </div>

              <div class="mb-3">
                <label for="fecha_inicio" class="form-label">Fecha de inicio</label>
                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio">
                <div class="invalid-feedback" id="error-fecha_inicio"></div>
              </div>

              <button type="submit" class="btn btn-success">Registrar deuda</button>
            </form>
          </div>
        </div>

        <!-- Formulario: registrar abono -->
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Registrar abono</h5>

            <form id="formAbono" method="POST" action="../../controllers/DeudaController.php" novalidate>
              <input type="hidden" name="accion" value="abonar">

              <div class="mb-3">
                <label for="id_deuda" class="form-label">Deuda</label>
                <select class="form-select" id="id_deuda" name="id_deuda">
                  <option value="">Selecciona una deuda...</option>
                  <?php foreach ($deudas as $fila): ?>
                    <?php if ($fila['saldo_pendiente'] > 0): ?>
                      <option value="<?php echo $fila['id_deuda']; ?>"><?php echo htmlspecialchars($fila['nombre']); ?> (saldo $<?php echo number_format($fila['saldo_pendiente'], 2); ?>)</option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback" id="error-id_deuda"></div>
              </div>

              <div class="mb-3">
                <label for="abono" class="form-label">Monto del abono</label>
                <input type="text" class="form-control" id="abono" name="abono" placeholder="0.00">
                <div class="invalid-feedback" id="error-abono"></div>
              </div>

              <button type="submit" class="btn btn-primary">Registrar abono</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Lista -->
      <div class="col-md-8 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Mis deudas</h5>

            <?php if (count($deudas) == 0): ?>
              <p class="text-secondary mb-0">Todavía no tienes deudas registradas.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-striped align-middle">
                  <thead>
                    <tr>
                      <th>Deuda</th>
                      <th>Monto total</th>
                      <th>Saldo pendiente</th>
                      <th>Interés</th>
                      <th>Pago mensual</th>
                      <th>Inicio</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($deudas as $fila): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($fila['nombre']); ?></td>
                        <td>$<?php echo number_format($fila['monto_total'], 2); ?></td>
                        <td class="<?php echo $fila['saldo_pendiente'] > 0 ? 'text-danger' : 'text-success'; ?>">
                          $<?php echo number_format($fila['saldo_pendiente'], 2); ?>
                        </td>
                        <td><?php echo $fila['tasa_interes_anual']; ?>%</td>
                        <td>$<?php echo number_format($fila['pago_mensual'], 2); ?></td>
                        <td><?php echo $fila['fecha_inicio']; ?></td>
                        <td>
                          <?php if ($fila['saldo_pendiente'] > 0): ?>
                            <button type="button" class="btn btn-sm btn-primary btn-abonar"
                              data-id="<?php echo $fila['id_deuda']; ?>">Abonar</button>
                          <?php else: ?>
                            <span class="badge text-bg-success">Pagada</span>
                          <?php endif; ?>
                          <button type="button" class="btn btn-sm btn-danger btn-eliminar"
                            data-id="<?php echo $fila['id_deuda']; ?>"
                            data-nombre="<?php echo htmlspecialchars($fila['nombre']); ?>">Eliminar</button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: confirmar guardar (nueva deuda o abono) -->
  <div class="modal fade" id="modalGuardar" tabindex="-1" aria-labelledby="modalGuardarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalGuardarTitulo">Confirmar</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" id="modalGuardarTexto"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-success" id="btnConfirmarGuardar">Sí, continuar</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: confirmar eliminar (lleva su propio formulario) -->
  <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="../../controllers/DeudaController.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_deuda" id="idEliminar" value="">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEliminarTitulo">Eliminar deuda</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body" id="textoEliminar"></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-danger">Sí, eliminar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/azrielcrud.js"></script>
</body>
</html>
