// dashboard.js — cierre de sesión (cliente + servidor) de dashboard.php
document.addEventListener('DOMContentLoaded', function () {
  const btnAbrir = document.getElementById('btnCerrarSesion');
  const btnOk    = document.getElementById('btnConfirmarLogout');

  // 1) Pedir confirmación antes de cerrar sesión
  btnAbrir.addEventListener('click', function () {
    $('#modalLogout').modal('show');
  });

  // 2) Al confirmar: cerrar en el servidor y limpiar el cliente
  btnOk.addEventListener('click', function () {
    btnOk.disabled = true;

    const datos = new URLSearchParams();
    datos.append('accion', 'logout');

    fetch('../controllers/AuthController.php', {
      method: 'POST',
      body: datos,
      credentials: 'same-origin'
    })
      .catch(function () { /* aun si falla la red, se limpia el cliente */ })
      .finally(function () {
        limpiarCliente();
        // replace() no deja el dashboard en el historial: "atrás" no regresa aquí
        window.location.replace('login.php');
      });
  });

  // 3) Resumen financiero del mes
  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
  const meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
  document.getElementById('nombreMes').textContent = meses[new Date().getMonth()] + ' ' + new Date().getFullYear();

  fetch('../controllers/ResumenController.php?accion=resumen', { credentials: 'same-origin' })
    .then(function (resp) { return resp.json(); })
    .then(function (r) {
      if (r.sesion_expirada) { window.location.replace('login.php'); return; }
      if (!r.exito) throw new Error(r.mensaje);
      document.getElementById('resIngresos').textContent = dinero.format(r.ingresos);
      document.getElementById('resEgresos').textContent  = dinero.format(r.egresos);
      const bal = document.getElementById('resBalance');
      bal.textContent = dinero.format(r.balance);
      bal.className = 'mb-0 mt-2 ' + (r.balance < 0 ? 'text-danger' : 'text-success');
      document.getElementById('resDeuda').textContent = dinero.format(r.deuda);
      pintarMetas(r.metas);
    })
    .catch(function () {
      document.getElementById('resMetas').textContent = 'No se pudo cargar el resumen.';
    });

  function pintarMetas(metas) {
    const cont = document.getElementById('resMetas');
    cont.innerHTML = '';
    if (metas.length === 0) {
      cont.textContent = 'Aún no tienes metas. Crea una en la sección Metas.';
      return;
    }
    metas.forEach(function (m) {
      const objetivo = parseFloat(m.monto_objetivo), ahorrado = parseFloat(m.monto_actual_ahorrado);
      const pct = Math.min(100, Math.round((ahorrado / objetivo) * 100));
      const fila = document.createElement('div');
      fila.className = 'mb-3';
      const titulo = document.createElement('div');
      titulo.className = 'd-flex justify-content-between';
      const nombre = document.createElement('span'); nombre.textContent = m.nombre;
      const monto = document.createElement('small'); monto.style.color = '#888';
      monto.textContent = dinero.format(ahorrado) + ' de ' + dinero.format(objetivo);
      titulo.appendChild(nombre); titulo.appendChild(monto);
      const barra = document.createElement('div'); barra.className = 'progress';
      const relleno = document.createElement('div'); relleno.className = 'progress-bar bg-warning text-dark';
      relleno.style.width = pct + '%'; relleno.textContent = pct + '%';
      barra.appendChild(relleno);
      fila.appendChild(titulo); fila.appendChild(barra);
      cont.appendChild(fila);
    });
  }

  function limpiarCliente() {
    try { sessionStorage.clear(); } catch (e) {}
    try { localStorage.clear(); }   catch (e) {}
  }
});

// Si el navegador restaura el dashboard desde su caché (botón "atrás"), recargar:
// el servidor ya no tiene sesión y mandará al login.
window.addEventListener('pageshow', function (e) {
  if (e.persisted) window.location.reload();
});
