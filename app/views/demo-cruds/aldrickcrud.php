<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../../models/Ingreso.php';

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
$ingresos = [];
$resumen = ['total_mes' => 0, 'promedio_mes' => 0, 'total_anio' => 0];
$categorias = [];
try {
    $ingresoModel = new Ingreso();
    $categorias = $ingresoModel->categorias;
    $ingresos = $ingresoModel->obtenerPorUsuario($_SESSION['id_usuario']);
    $resumen = $ingresoModel->resumen($_SESSION['id_usuario']);
} catch (PDOException $e) {
    $mensaje = 'No se pudieron cargar los ingresos. Intenta más tarde.';
    $tipo = 'error';
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ingresos — GFI</title>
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
        <h2 class="mt-3"><i class="fas fa-arrow-down"></i> Ingresos</h2>
        <p class="text-secondary">Administra y visualiza todo el dinero que entra a tus cuentas</p>
      </div>
      <img src="../../img/logo_web.png" alt="GFI" height="55" class="d-none d-sm-block">
    </div>

    <!-- Mensaje de éxito o error -->
    <?php if ($mensaje != ''): ?>
      <div class="alert alert-<?php echo $tipo == 'exito' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($mensaje); ?>
      </div>
    <?php endif; ?>

    <!-- Tarjetas de resumen -->
    <div class="row mb-4">
      <div class="col-md-4 mb-3">
        <div class="card"><div class="card-body">
          <p class="text-secondary mb-1">Ingresos del mes</p>
          <h4 class="text-warning mb-0">$<?php echo number_format($resumen['total_mes'], 2); ?></h4>
        </div></div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card"><div class="card-body">
          <p class="text-secondary mb-1">Promedio por ingreso (mes)</p>
          <h4 class="text-warning mb-0">$<?php echo number_format($resumen['promedio_mes'], 2); ?></h4>
        </div></div>
      </div>
      <div class="col-md-4 mb-3">
        <div class="card"><div class="card-body">
          <p class="text-secondary mb-1">Total acumulado (año)</p>
          <h4 class="text-warning mb-0">$<?php echo number_format($resumen['total_anio'], 2); ?></h4>
        </div></div>
      </div>
    </div>

    <div class="row">
      <!-- Formulario -->
      <div class="col-md-4 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title" id="tituloFormulario">Nuevo ingreso</h5>

            <form id="formIngreso" method="POST" action="../../controllers/IngresoController.php" novalidate>
              <input type="hidden" name="accion" id="accion" value="crear">
              <input type="hidden" name="id_ingreso" id="id_ingreso" value="">

              <div class="mb-3">
                <label for="monto" class="form-label">Monto</label>
                <input type="text" class="form-control" id="monto" name="monto" placeholder="0.00">
                <div class="invalid-feedback" id="error-monto"></div>
              </div>

              <div class="mb-3">
                <label for="fecha" class="form-label">Fecha</label>
                <input type="date" class="form-control" id="fecha" name="fecha">
                <div class="invalid-feedback" id="error-fecha"></div>
              </div>

              <div class="mb-3">
                <label for="categoria" class="form-label">Fuente</label>
                <select class="form-select" id="categoria" name="categoria">
                  <option value="">Selecciona una fuente...</option>
                  <?php foreach ($categorias as $clave => $texto): ?>
                    <option value="<?php echo $clave; ?>"><?php echo $texto; ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback" id="error-categoria"></div>
              </div>

              <div class="mb-3">
                <label for="descripcion" class="form-label">Descripción (opcional)</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="2" maxlength="255"></textarea>
                <div class="invalid-feedback" id="error-descripcion"></div>
              </div>

              <button type="submit" class="btn btn-success" id="btnGuardar">Agregar ingreso</button>
              <button type="button" class="btn btn-secondary d-none" id="btnCancelar">Cancelar</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Lista -->
      <div class="col-md-8 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Mis ingresos</h5>

            <?php if (count($ingresos) == 0): ?>
              <p class="text-secondary mb-0">Todavía no tienes ingresos registrados.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-striped align-middle">
                  <thead>
                    <tr>
                      <th>Fecha</th>
                      <th>Fuente</th>
                      <th>Descripción</th>
                      <th>Monto</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($ingresos as $fila): ?>
                      <tr>
                        <td><?php echo $fila['fecha']; ?></td>
                        <td><?php echo isset($categorias[$fila['categoria']]) ? $categorias[$fila['categoria']] : $fila['categoria']; ?></td>
                        <td><?php echo htmlspecialchars($fila['descripcion']); ?></td>
                        <td class="text-success">+$<?php echo number_format($fila['monto'], 2); ?></td>
                        <td>
                          <button type="button" class="btn btn-sm btn-primary btn-editar"
                            data-id="<?php echo $fila['id_ingreso']; ?>"
                            data-monto="<?php echo $fila['monto']; ?>"
                            data-fecha="<?php echo $fila['fecha']; ?>"
                            data-categoria="<?php echo $fila['categoria']; ?>"
                            data-descripcion="<?php echo htmlspecialchars($fila['descripcion']); ?>">Editar</button>
                          <button type="button" class="btn btn-sm btn-danger btn-eliminar"
                            data-id="<?php echo $fila['id_ingreso']; ?>"
                            data-monto="<?php echo number_format($fila['monto'], 2); ?>">Eliminar</button>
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

  <!-- Modal: confirmar guardar (agregar o editar) -->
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
          <button type="button" class="btn btn-success" id="btnConfirmarGuardar">Sí, guardar</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: confirmar eliminar (lleva su propio formulario) -->
  <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="../../controllers/IngresoController.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_ingreso" id="idEliminar" value="">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEliminarTitulo">Eliminar ingreso</h5>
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
  <script src="../../js/aldrickcrud.js"></script>
</body>
</html>
