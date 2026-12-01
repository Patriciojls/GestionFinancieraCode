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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8'); ?>">
  <title>Suscripción — GFI</title>

  <link rel="preconnect" href="https://fonts.gstatic.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    /* Estilos específicos para la página de Suscripción */
    .suscripcion-wrapper {
      padding: 2rem;
      min-height: 100vh;
      background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 100%);
    }

    .suscripcion-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .suscripcion-title {
      color: #fff;
      font-size: 2rem;
      font-weight: 800;
      margin: 0;
    }

    .suscripcion-subtitle {
      color: #888;
      font-size: 0.9rem;
      margin-top: 0.5rem;
    }

    .btn-nueva-suscripcion {
      background: #f4a820;
      color: #0f0f0f;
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

    .btn-nueva-suscripcion:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(244, 168, 32, 0.3);
      color: #0f0f0f;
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
      border-color: #f4a820;
    }

    .resumen-icon {
      width: 48px;
      height: 48px;
      background: rgba(244, 168, 32, 0.1);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      color: #f4a820;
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
      color: #f4a820;
      font-size: 1.8rem;
      font-weight: 800;
      margin: 0.2rem 0 0 0;
    }

    /* Tabla de Suscripciones */
    .tabla-suscripciones {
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

    .plan-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 700;
      background: rgba(244, 168, 32, 0.1);
      color: #f4a820;
    }

    .estado-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 700;
    }
    .estado-activo { background: rgba(74, 222, 128, 0.1); color: #4ade80; }
    .estado-cancelado { background: rgba(255, 68, 68, 0.1); color: #ff4444; }

    .monto-suscripcion {
      color: #fff;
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
    .close:hover { color: #f4a820; opacity: 1; }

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
      border-color: #f4a820;
      background: rgba(255, 255, 255, 0.05);
    }
    .form-select-custom option { background: #1a1a1a; color: #fff; }

    .btn-submit-gold {
      background: #f4a820; color: #0f0f0f; border: none;
      padding: 0.8rem 2rem; border-radius: 8px; font-weight: 700;
      cursor: pointer; transition: all 0.3s;
    }
    .btn-submit-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(244, 168, 32, 0.3); }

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

    /* ===== Validación, avisos y modal de confirmación ===== */
    .form-input-custom.is-invalid, .form-select-custom.is-invalid {
      border-color: #e74c3c;
      box-shadow: 0 0 0 3px rgba(231,76,60,.15);
    }
    .invalid-feedback { color: #ff6b6b; font-size: .78rem; font-weight: bold; margin-top: .3rem; }

    #alertaGlobal {
      position: fixed; top: 1rem; left: 50%; transform: translateX(-50%);
      z-index: 2000; min-width: 280px; max-width: 90%;
      padding: .8rem 1.2rem; border-radius: 8px; font-size: .9rem; font-weight: bold;
      box-shadow: 0 6px 24px rgba(0,0,0,.5); display: none;
    }
    #alertaGlobal.ok  { background: #1e3a28; border: 1px solid #27ae60; color: #6fe3a0; }
    #alertaGlobal.err { background: #3a1e1e; border: 1px solid #e74c3c; color: #ff9a9a; }
    .estado-vencido { background: rgba(136, 136, 136, 0.15); color: #aaa; }
    .btn-modal-ok { background: #f4a820; color: #0f0f0f; border: none; padding: .8rem 2rem; border-radius: 8px; font-weight: 700; }
    .btn-modal-ok.peligro { background: #ff4444; color: #fff; }
    .sin-datos { color: #888; text-align: center; padding: 2rem 1rem; }
  </style>
</head>
<body style="font-family:'Inter',sans-serif; background:#0f0f0f; color:#fff;">

  <div id="alertaGlobal" role="alert"></div>

  <div class="suscripcion-wrapper">

    <!-- Header -->
    <div class="suscripcion-header">
      <div>
        <h2 class="suscripcion-title">
          <i class="fas fa-star" style="color: #f4a820;"></i>
          Suscripción
        </h2>
        <p class="suscripcion-subtitle">Administra tu membresía y el historial de tu plan</p>
      </div>
      <div style="display: flex; gap: 1rem; align-items: center;">
        <a href="../dashboard.php" class="btn-cancel">
          <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
        <button type="button" class="btn-nueva-suscripcion" id="btnAbrirPlan">
          <i class="fas fa-plus"></i> Contratar / Cambiar Plan
        </button>
      </div>
    </div>

    <!-- Resumen -->
    <div class="resumen-grid">
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-gem"></i></div>
        <p class="resumen-label">Plan Actual</p>
        <p class="resumen-valor" style="font-size:1.4rem;" id="resPlan">—</p>
      </div>
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-dollar-sign"></i></div>
        <p class="resumen-label">Costo Mensual</p>
        <p class="resumen-valor" id="resCosto">—</p>
      </div>
      <div class="resumen-card">
        <div class="resumen-icon"><i class="fas fa-calendar-alt"></i></div>
        <p class="resumen-label">Vigente hasta</p>
        <p class="resumen-valor" style="font-size:1.4rem;" id="resFecha">—</p>
      </div>
    </div>

    <!-- Tabla (READ) -->
    <div class="tabla-suscripciones">
      <div class="tabla-header">
        <h3 class="tabla-titulo">Historial de Suscripción</h3>
      </div>

      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Plan</th>
              <th>Método de Pago</th>
              <th class="text-right">Monto</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody id="tablaHistorial">
            <tr><td colspan="6" class="sin-datos">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  <!-- ===== Modal: contratar / cambiar plan (CREATE / UPDATE) ===== -->
  <div class="modal fade" id="modalPlan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-gem" style="color: #f4a820;"></i> Contratar / Cambiar Plan</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="alert py-2 mb-3" role="alert" id="avisoPlanActual" style="display:none; background:rgba(244,168,32,0.1); border:1px solid rgba(244,168,32,0.3); color:#f4a820; font-size:0.85rem;"></div>
          <form id="formPlan" novalidate>
            <div class="form-group">
              <label class="form-label-custom" for="f_plan">Plan</label>
              <select class="form-select-custom" id="f_plan" name="id_membresia"></select>
              <div class="invalid-feedback" id="err-f_plan"></div>
            </div>
            <div class="form-group">
              <label class="form-label-custom" for="f_metodo">Método de Pago</label>
              <select class="form-select-custom" id="f_metodo" name="metodo_pago">
                <option value="">Selecciona cómo vas a pagar...</option>
                <option value="Tarjeta">Tarjeta de Crédito / Débito</option>
                <option value="PayPal">PayPal</option>
                <option value="OXXO">Pago en OXXO</option>
              </select>
              <div class="invalid-feedback" id="err-f_metodo"></div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn-submit-gold" form="formPlan">
            <i class="fas fa-save mr-2"></i> Confirmar
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Modal de confirmación (contratar / cambiar / cancelar) ===== -->
  <div class="modal fade" id="modalConfirmar" tabindex="-1" role="dialog" aria-labelledby="modalTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitulo">Confirmar</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span>&times;</span></button>
        </div>
        <div class="modal-body" id="modalTexto"></div>
        <div class="modal-footer">
          <button type="button" class="btn-cancel" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn-modal-ok" id="btnModalOk">Aceptar</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/valentincrud.js"></script>
</body>
</html>
