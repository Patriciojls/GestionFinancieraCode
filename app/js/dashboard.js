function handleLogout() {
  fetch('../controllers/AuthController.php?accion=logout')
    .then(() => window.location.href = 'login.php')
    .catch(() => window.location.href = 'login.php');
}
