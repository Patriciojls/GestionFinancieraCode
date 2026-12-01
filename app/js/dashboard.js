// dashboard.js — cierre de sesión del lado del cliente (dashboard.php)
// El modal de confirmación y el cierre en el servidor los hacen Bootstrap y AuthController.php.
const formLogout = document.getElementById('formLogout');

// Al confirmar el cierre de sesión, se borra lo que el navegador haya guardado
formLogout.addEventListener('submit', function () {
  sessionStorage.clear();
  localStorage.clear();
});
