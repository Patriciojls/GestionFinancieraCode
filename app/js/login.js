// login.js — validación del formulario de login.php
const form = document.getElementById('formLogin');
const correo = document.getElementById('correo');
const password = document.getElementById('password');
const btnVer = document.getElementById('btnVerPassword');
const btnConfirmar = document.getElementById('btnConfirmar');
const modal = new bootstrap.Modal(document.getElementById('modalConfirmar'));

// Poner el recuadro rojo y el mensaje debajo del campo
function mostrarError(input, mensaje) {
  input.classList.add('is-invalid');
  document.getElementById('error-' + input.id).textContent = mensaje;
}

// Quitar el error de un campo
function quitarError(input) {
  input.classList.remove('is-invalid');
  document.getElementById('error-' + input.id).textContent = '';
}

// Revisa los campos; devuelve true si todo está bien
function validar() {
  let primerError = null;
  quitarError(correo);
  quitarError(password);

  if (correo.value.trim() === '') {
    mostrarError(correo, 'El correo es obligatorio.');
    primerError = correo;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(correo.value.trim())) {
    mostrarError(correo, 'Escribe un correo válido (ej. nombre@correo.com).');
    primerError = correo;
  }

  if (password.value === '') {
    mostrarError(password, 'La contraseña es obligatoria.');
    if (primerError === null) {
      primerError = password;
    }
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Ver / ocultar la contraseña
btnVer.addEventListener('click', function () {
  if (password.type === 'password') {
    password.type = 'text';
  } else {
    password.type = 'password';
  }
});

// Al enviar: primero validar, luego pedir confirmación en el modal
form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validar()) {
    modal.show();
  }
});

// Si confirma en el modal, ahora sí se envía al servidor
btnConfirmar.addEventListener('click', function () {
  form.submit();
});
