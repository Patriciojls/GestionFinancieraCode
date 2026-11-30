// Único JS que queda exclusivamente para la UI del ojito (no toca el backend)
function togglePass() {
  const input = document.getElementById('inputPass');
  const icon  = document.getElementById('passIcon');
  input.type = input.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash');
}
