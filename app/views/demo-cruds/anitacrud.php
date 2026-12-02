<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../../models/Meta.php';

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
$metas = [];
try {
    $metaModel = new Meta();
    $metas = $metaModel->obtenerPorUsuario($_SESSION['id_usuario']);
} catch (PDOException $e) {
    $mensaje = 'No se pudieron cargar las metas. Intenta más tarde.';
    $tipo = 'error';
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Metas de ahorro — GFI</title>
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
        <h2 class="mt-3"><i class="fas fa-piggy-bank"></i> Metas de ahorro</h2>
        <p class="text-secondary">Administra tus metas y da seguimiento a tu progreso</p>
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
      <!-- Formulario -->
      <div class="col-md-4 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title" id="tituloFormulario">Nueva meta</h5>

            <form id="formMeta" method="POST" action="../../controllers/MetaController.php" novalidate>
              <input type="hidden" name="accion" id="accion" value="crear">
              <input type="hidden" name="id_meta" id="id_meta" value="">

              <div class="mb-3">
                <label for="nombre" class="form-label">Nombre de la meta</label>
                <input type="text" class="form-control" id="nombre" name="nombre" maxlength="255" placeholder="Ej. Viaje a Cancún">
                <div class="invalid-feedback" id="error-nombre"></div>
              </div>

              <div class="mb-3">
                <label for="monto_objetivo" class="form-label">Monto objetivo</label>
                <input type="text" class="form-control" id="monto_objetivo" name="monto_objetivo" placeholder="0.00">
                <div class="invalid-feedback" id="error-monto_objetivo"></div>
              </div>

              <!-- Este campo solo se muestra al editar -->
              <div class="mb-3 d-none" id="grupoAhorrado">
                <label for="monto_actual_ahorrado" class="form-label">Monto ahorrado hasta hoy</label>
                <input type="text" class="form-control" id="monto_actual_ahorrado" name="monto_actual_ahorrado" value="0" placeholder="0.00">
                <div class="invalid-feedback" id="error-monto_actual_ahorrado"></div>
              </div>

              <div class="mb-3">
                <label for="fecha_limite" class="form-label">Fecha límite</label>
                <input type="date" class="form-control" id="fecha_limite" name="fecha_limite">
                <div class="invalid-feedback" id="error-fecha_limite"></div>
              </div>

              <button type="submit" class="btn btn-success" id="btnGuardar">Guardar meta</button>
              <button type="button" class="btn btn-secondary d-none" id="btnCancelar">Cancelar</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Lista -->
      <div class="col-md-8 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Mis metas</h5>

            <?php if (count($metas) == 0): ?>
              <p class="text-secondary mb-0">Todavía no tienes metas registradas.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-striped align-middle">
                  <thead>
                    <tr>
                      <th>Meta</th>
                      <th>Objetivo</th>
                      <th>Ahorrado</th>
                      <th style="min-width:120px;">Progreso</th>
                      <th>Fecha límite</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($metas as $fila): ?>
                      <?php
                        // Porcentaje de avance (máximo 100)
                        $porcentaje = 0;
                        if ($fila['monto_objetivo'] > 0) {
                            $porcentaje = round($fila['monto_actual_ahorrado'] / $fila['monto_objetivo'] * 100);
                        }
                        if ($porcentaje > 100) {
                            $porcentaje = 100;
                        }
                      ?>
                      <tr>
                        <td><?php echo htmlspecialchars($fila['nombre']); ?></td>
                        <td>$<?php echo number_format($fila['monto_objetivo'], 2); ?></td>
                        <td>$<?php echo number_format($fila['monto_actual_ahorrado'], 2); ?></td>
                        <td>
                          <div class="progress" role="progressbar" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar <?php echo $porcentaje == 100 ? 'bg-success' : 'bg-warning'; ?>" style="width: <?php echo $porcentaje; ?>%"><?php echo $porcentaje; ?>%</div>
                          </div>
                        </td>
                        <td><?php echo $fila['fecha_limite']; ?></td>
                        <td>
                          <button type="button" class="btn btn-sm btn-primary btn-editar"
                            data-id="<?php echo $fila['id_meta']; ?>"
                            data-nombre="<?php echo htmlspecialchars($fila['nombre']); ?>"
                            data-objetivo="<?php echo $fila['monto_objetivo']; ?>"
                            data-ahorrado="<?php echo $fila['monto_actual_ahorrado']; ?>"
                            data-fecha="<?php echo $fila['fecha_limite']; ?>">Editar</button>
                          <button type="button" class="btn btn-sm btn-danger btn-eliminar"
                            data-id="<?php echo $fila['id_meta']; ?>"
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
        <form method="POST" action="../../controllers/MetaController.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_meta" id="idEliminar" value="">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEliminarTitulo">Eliminar meta</h5>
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
  <script src="../../js/anitacrud.js"></script>
</body>
</html>
