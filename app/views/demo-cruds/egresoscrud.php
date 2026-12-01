<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Protege la página: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

// Token CSRF para las operaciones que modifican datos
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Egresos — GFI</title>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8'); ?>">

  <link rel="preconnect" href="https://fonts.gstatic.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    /* Estilos específicos para la página de Egresos */
    .egresos-wrapper {
      padding: 2rem;
      min-height: 100vh;
      background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 100%);
    }

    .egresos-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .egresos-title {
      color: #fff;
      font-size: 2rem;
      font-weight: 800;
      margin: 0;
    }

    .egresos-subtitle {
      color: #888;
      font-size: 0.9rem;
      margin-top: 0.5rem;
    }

    .btn-nuevo-egreso {
      background: #ff4444; /* Rojo para egresos */
      color: #fff;
      border: none;
      padding: 0.8rem 1.5rem;
      border-radius: 8px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }

    .btn-nuevo-egreso:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(255, 68, 68, 0.3);
      color: #fff;
      text-decoration: none;
    }

    /* Tarjetas de Resumen */
    .resumen-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .resumen-card {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 12px;
      padding: 1.5rem;
      transition: all 0.3s;
    }

    .resumen-card:hover {
      transform: translateY(-4px);
      border-color: #ff4444;
    }

    .resumen-icon {
      width: 48px;
      height: 48px;
      background: rgba(255, 68, 68, 0.1);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      color: #ff4444;
      margin-bottom: 1rem;
    }

    .resumen-label {
      color: #888;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin: 0;
    }

    .resumen-valor {
      color: #ff4444;
      font-size: 1.8rem;
      font-weight: 800;
      margin: 0.2rem 0 0 0;
    }

    /* Tabla de Egresos */
    .tabla-egresos {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 12px;
      overflow: hidden;
    }

    .tabla-header {
      padding: 1.2rem 1.5rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .tabla-titulo {
      color: #fff;
      font-size: 1.2rem;
      font-weight: 700;
      margin: 0;
    }

    .table {
      margin: 0;
      color: #fff;
    }

    .table thead th {
      background: rgba(255, 255, 255, 0.02);
      color: #888;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border: none;
      padding: 1rem 1.5rem;
      font-weight: 700;
    }

    .table tbody td {
      padding: 1.2rem 1.5rem;
      border-top: 1px solid rgba(255, 255, 255, 0.05);
      vertical-align: middle;
    }

    .table tbody tr:hover {
      background: rgba(255, 255, 255, 0.02);
    }

    .categoria-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 700;
      background: rgba(255, 68, 68, 0.1);
      color: #ff4444;
    }

    .monto-egreso {
      color: #ff4444;
      font-weight: 700;
      font-size: 1.05rem;
    }

    .acciones-cell {
      display: flex;
      gap: 0.5rem;
    }

    .btn-action {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #fff;
      width: 36px;
      height: 36px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .btn-action:hover { background: rgba(255, 255, 255, 0.1); }
    .btn-action.edit:hover { color: #f4a820; border-color: #f4a820; }
    .btn-action.delete:hover { color: #ff4444; border-color: #ff4444; }

    /* Modales */
    .modal-content {
      background: #1a1a1a;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
    }
    .modal-header { border-bottom: 1px solid rgba(255, 255, 255, 0.1); padding: 1.5rem; }
    .modal-title { color: #fff; font-weight: 700; }
    .modal-body { padding: 1.5rem; }
    .modal-footer { border-top: 1px solid rgba(255, 255, 255, 0.1); padding: 1.5rem; }
    .close { color: #fff; opacity: 0.8; }
    .close:hover { color: #ff4444; opacity: 1; }

    .form-label-custom { color: #fff; font-weight: 600; margin-bottom: 0.5rem; display: block; }
    .form-input-custom, .form-select-custom {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #fff;
      padding: 0.8rem 1rem;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s;
    }
    .form-input-custom:focus, .form-select-custom:focus {
      outline: none;
      border-color: #ff4444;
      background: rgba(255, 255, 255, 0.05);
    }
    .form-select-custom option { background: #1a1a1a; color: #fff; }

    .btn-submit-red {
      background: #ff4444; color: #fff; border: none;
      padding: 0.8rem 2rem; border-radius: 8px; font-weight: 700;
      cursor: pointer; transition: all 0.3s;
    }
    .btn-submit-red:hover { background: #ff0000; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255, 68, 68, 0.3); }

    .btn-cancel {
      background: rgba(255, 255, 255, 0.05); color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.1);
      padding: 0.8rem 2rem; border-radius: 8px; font-weight: 600;
      cursor: pointer; transition: all 0.3s; text-decoration: none;
    }
    .btn-cancel:hover { background: rgba(255, 255, 255, 0.1); color: #fff; text-decoration: none; }

    .btn-delete-confirm {
      background: #ff4444; color: #fff; border: none;
      padding: 0.8rem 2rem; border-radius: 8px; font-weight: 700;
      cursor: pointer; transition: all 0.3s;
    }
    .btn-delete-confirm:hover { background: #ff0000; }
  
    /* ===== Validación, avisos y estados vacíos ===== */
    .form-input-custom, .form-select-custom { margin-bottom: 0; }
    .form-input-custom.is-invalid, .form-select-custom.is-invalid {
      border-color: #ff4444;
      box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.15);
    }
    .invalid-feedback { color: #ff7777; font-size: .78rem; font-weight: 700; margin-top: .35rem; }

    #alertaGlobal {
      position: fixed; top: 1rem; left: 50%; transform: translateX(-50%);
      z-index: 2000; min-width: 280px; max-width: 90%;
      padding: .8rem 1.2rem; border-radius: 8px; font-size: .9rem; font-weight: 700;
      box-shadow: 0 6px 24px rgba(0,0,0,.5); display: none;
    }
    #alertaGlobal.ok  { background: #1e3a28; border: 1px solid #27ae60; color: #6fe3a0; }
    #alertaGlobal.err { background: #3a1e1e; border: 1px solid #ff4444; color: #ff9a9a; }

    .sin-datos { color: #888; text-align: center; padding: 2rem 1rem !important; }
    .btn-confirm-ok { background: #f4a820; color: #111; border: none; padding: .8rem 2rem;
      border-radius: 8px; font-weight: 700; cursor: pointer; }
    .btn-confirm-ok:hover { background: #d4880a; }
  </style>
</head>

<body>
  <div id="alertaGlobal" role="alert"></div>

  <div class="egresos-wrapper">

    <!-- Header -->
    <div class="egresos-header">
      <div>
        <h2 class="egresos-title">
          <i class="fas fa-arrow-up" style="color: #ff4444;"></i>
          Registro de Egresos
        </h2>
        <p class="egresos-subtitle">Administra y visualiza todo el dinero que sale de tus cuentas</p>
      </div>
      <div style="display: flex; gap: 1rem; align-items: center;">
        <a href="../dashboard.php" class="btn-cancel">
          <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
        <button type="button" class="btn-nuevo-egreso" id="btnNuevoEgreso">
          <i class="fas fa-plus"></i> Registrar Egreso
        </button>
      </div>
    </div>

    <!-- Resumen -->
    <div class="resumen-grid">
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-calendar-check"></i></div>
        <p class="resumen-label">Egresos del Mes</p>
        <p class="resumen-valor" id="resTotalMes">$0.00</p>
      </div>
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-chart-line"></i></div>
        <p class="resumen-label">Promedio por Egreso (mes)</p>
        <p class="resumen-valor" id="resPromedio">$0.00</p>
      </div>
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-wallet"></i></div>
        <p class="resumen-label">Total Acumulado (Año)</p>
        <p class="resumen-valor" id="resTotalAnio">$0.00</p>
      </div>
    </div>

    <!-- Tabla (READ) -->
    <div class="tabla-egresos">
      <div class="tabla-header">
        <h3 class="tabla-titulo">Historial de Salidas</h3>
      </div>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Categoría</th>
              <th>Descripción</th>
              <th class="text-right">Monto</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody id="tbodyEgresos">
            <tr><td colspan="5" class="sin-datos">Cargando egresos...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- MODAL: FORMULARIO (crear / editar) -->
  <div class="modal fade" id="modalFormEgreso" tabindex="-1" role="dialog" aria-labelledby="tituloFormEgreso" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="tituloFormEgreso"><i class="fas fa-plus-circle" style="color: #ff4444;"></i> Registrar Nuevo Egreso</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <form id="formEgreso" novalidate>
            <input type="hidden" name="id_gasto" id="inputId" value="">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label-custom" for="inputFecha">Fecha</label>
                  <input type="date" class="form-input-custom" id="inputFecha" name="fecha">
                  <div class="invalid-feedback" id="err-fecha"></div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label-custom" for="inputMonto">Monto ($)</label>
                  <input type="number" class="form-input-custom" id="inputMonto" name="monto" placeholder="0.00" min="0.01" step="0.01">
                  <div class="invalid-feedback" id="err-monto"></div>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label-custom" for="inputCategoria">Categoría</label>
              <select class="form-select-custom" id="inputCategoria" name="categoria">
                <option value="">Selecciona una categoría...</option>
                <option value="renta">🏠 Renta / Hipoteca</option>
                <option value="alimentacion">🍽️ Alimentación</option>
                <option value="transporte">⛽ Transporte</option>
                <option value="servicios">💡 Servicios (luz, agua, internet)</option>
                <option value="entretenimiento">🎬 Entretenimiento</option>
                <option value="otros">📦 Otros gastos</option>
              </select>
              <div class="invalid-feedback" id="err-categoria"></div>
            </div>
            <div class="form-group mb-0">
              <label class="form-label-custom" for="inputDescripcion">Descripción (Opcional)</label>
              <input type="text" class="form-input-custom" id="inputDescripcion" name="descripcion" maxlength="255" placeholder="Ej: Pago de renta, Compra de despensa...">
              <div class="invalid-feedback" id="err-descripcion"></div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-dismiss="modal">Cancelar</button>
          <button type="submit" form="formEgreso" class="btn-submit-red" id="btnGuardar">
            <i class="fas fa-save mr-2"></i> Guardar Egreso
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: CONFIRMAR GUARDADO (antes de enviar el formulario) -->
  <div class="modal fade" id="modalConfirmar" tabindex="-1" role="dialog" aria-labelledby="tituloConfirmar" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="tituloConfirmar"><i class="fas fa-question-circle" style="color: #f4a820;"></i> Confirmar</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
        </div>
        <div class="modal-body" id="textoConfirmar"></div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn-confirm-ok" id="btnConfirmarGuardar">
            <i class="fas fa-check mr-2"></i> Sí, continuar
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: ELIMINAR (DELETE) -->
  <div class="modal fade" id="modalEliminarEgreso" tabindex="-1" role="dialog" aria-labelledby="tituloEliminar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header" style="background: rgba(255, 68, 68, 0.1);">
          <h5 class="modal-title" id="tituloEliminar"><i class="fas fa-exclamation-triangle" style="color: #ff4444;"></i> ¿Confirmar eliminación?</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <p style="color: #fff; margin-bottom: 0.5rem;" id="textoEliminar">¿Estás seguro de que deseas eliminar este egreso?</p>
          <p style="color: #888; font-size: 0.9rem; margin-bottom: 0;">
            <strong style="color: #ff4444;">Advertencia:</strong> Esta acción no se puede deshacer. El monto se restará de tu balance total de egresos.
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn-delete-confirm" id="btnConfirmarEliminar">
            <i class="fas fa-trash mr-2"></i> Sí, Eliminar
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/egresoscrud.js"></script>
</body>
</html>
