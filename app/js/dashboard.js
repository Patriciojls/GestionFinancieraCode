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
