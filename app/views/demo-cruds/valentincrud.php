<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../../models/Suscripcion.php';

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
$planes = [];
$metodos = [];
$historial = [];
$activa = null;   // la fila del historial que está activa (si hay)
try {
    $suscripcionModel = new Suscripcion();
    $planes = $suscripcionModel->planes();
    $metodos = $suscripcionModel->metodos;
    $historial = $suscripcionModel->historial($_SESSION['id_usuario']);
    foreach ($historial as $fila) {
        if ($fila['estado'] == 'Activo' && $activa === null) {
            $activa = $fila;
        }
    }
} catch (PDOException $e) {
    $mensaje = 'No se pudo cargar la suscripción. Intenta más tarde.';
    $tipo = 'error';
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Suscripción — GFI</title>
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
        <h2 class="mt-3"><i class="fas fa-crown"></i> Suscripción</h2>
        <p class="text-secondary">Elige tu plan, cámbialo o cancélalo cuando quieras</p>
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

        <!-- Plan actual -->
        <div class="card mb-4">
          <div class="card-body">
            <h5 class="card-title">Mi plan actual</h5>
            <?php if ($activa): ?>
              <h3 class="text-warning"><?php echo htmlspecialchars($activa['nombre_plan']); ?></h3>
              <p class="mb-1">$<?php echo number_format($activa['precio_mensual'], 2); ?> al mes</p>
              <p class="text-secondary">Vigente hasta el <?php echo $activa['fecha_fin']; ?></p>
              <button type="button" class="btn btn-danger" id="btnCancelarPlan">Cancelar suscripción</button>
            <?php else: ?>
              <p class="text-secondary mb-0">No tienes un plan activo. Elige uno para empezar.</p>
            <?php endif; ?>
          </div>
        </div>

        <!-- Formulario: contratar o cambiar plan -->
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Contratar o cambiar plan</h5>

            <form id="formSuscripcion" method="POST" action="../../controllers/SuscripcionController.php" novalidate>
              <input type="hidden" name="accion" value="guardar">

              <div class="mb-3">
                <label for="id_membresia" class="form-label">Plan</label>
                <select class="form-select" id="id_membresia" name="id_membresia">
                  <option value="">Selecciona un plan...</option>
                  <?php foreach ($planes as $plan): ?>
                    <option value="<?php echo $plan['id_membresia']; ?>"><?php echo htmlspecialchars($plan['nombre_plan']); ?> — $<?php echo number_format($plan['precio_mensual'], 2); ?>/mes</option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback" id="error-id_membresia"></div>
              </div>

              <div class="mb-3">
                <label for="metodo_pago" class="form-label">Método de pago</label>
                <select class="form-select" id="metodo_pago" name="metodo_pago">
                  <option value="">Selecciona un método...</option>
                  <?php foreach ($metodos as $metodo): ?>
                    <option value="<?php echo $metodo; ?>"><?php echo $metodo; ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback" id="error-metodo_pago"></div>
              </div>

              <button type="submit" class="btn btn-success">Guardar plan</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Historial -->
      <div class="col-md-8 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Historial de suscripciones</h5>

            <?php if (count($historial) == 0): ?>
              <p class="text-secondary mb-0">Todavía no tienes suscripciones.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-striped align-middle">
                  <thead>
                    <tr>
                      <th>Plan</th>
                      <th>Precio</th>
                      <th>Método</th>
                      <th>Inicio</th>
                      <th>Fin</th>
                      <th>Estado</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($historial as $fila): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($fila['nombre_plan']); ?></td>
                        <td>$<?php echo number_format($fila['precio_mensual'], 2); ?></td>
                        <td><?php echo $fila['metodo_pago']; ?></td>
                        <td><?php echo $fila['fecha_inicio']; ?></td>
                        <td><?php echo $fila['fecha_fin']; ?></td>
                        <td>
                          <?php if ($fila['estado'] == 'Activo'): ?>
                            <span class="badge text-bg-success">Activo</span>
                          <?php elseif ($fila['estado'] == 'Cancelado'): ?>
                            <span class="badge text-bg-danger">Cancelado</span>
                          <?php else: ?>
                            <span class="badge text-bg-secondary">Vencido</span>
                          <?php endif; ?>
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

  <!-- Modal: confirmar guardar plan -->
  <div class="modal fade" id="modalGuardar" tabindex="-1" aria-labelledby="modalGuardarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalGuardarTitulo">Guardar plan</h5>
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

  <!-- Modal: confirmar cancelar suscripción (lleva su propio formulario) -->
  <div class="modal fade" id="modalCancelar" tabindex="-1" aria-labelledby="modalCancelarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="../../controllers/SuscripcionController.php">
          <input type="hidden" name="accion" value="cancelar">
          <div class="modal-header">
            <h5 class="modal-title" id="modalCancelarTitulo">Cancelar suscripción</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">¿Seguro que deseas cancelar tu suscripción? Se conservará en tu historial.</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Volver</button>
            <button type="submit" class="btn btn-danger">Sí, cancelar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/valentincrud.js"></script>
</body>
</html>
