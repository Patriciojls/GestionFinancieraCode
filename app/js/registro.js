// registro.js — validación del formulario de registro.php
const form = document.getElementById('formRegistro');
const nombre = document.getElementById('nombre');
const correo = document.getElementById('correo');
const password = document.getElementById('password');
const confirmar = document.getElementById('confirmar');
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
  quitarError(nombre);
  quitarError(correo);
  quitarError(password);
  quitarError(confirmar);

  if (nombre.value.trim() === '') {
    mostrarError(nombre, 'El nombre es obligatorio.');
    primerError = nombre;
  } else if (nombre.value.trim().length < 3) {
    mostrarError(nombre, 'El nombre debe tener al menos 3 caracteres.');
    primerError = nombre;
  }

  if (correo.value.trim() === '') {
    mostrarError(correo, 'El correo es obligatorio.');
    if (primerError === null) primerError = correo;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(correo.value.trim())) {
    mostrarError(correo, 'Escribe un correo válido (ej. nombre@correo.com).');
    if (primerError === null) primerError = correo;
  }

  if (password.value === '') {
    mostrarError(password, 'La contraseña es obligatoria.');
    if (primerError === null) primerError = password;
  } else if (password.value.length < 8 || !/[A-Za-z]/.test(password.value) || !/[0-9]/.test(password.value)) {
    mostrarError(password, 'Mínimo 8 caracteres, con letras y números.');
    if (primerError === null) primerError = password;
  }

  if (confirmar.value === '') {
    mostrarError(confirmar, 'Confirma tu contraseña.');
    if (primerError === null) primerError = confirmar;
  } else if (confirmar.value !== password.value) {
    mostrarError(confirmar, 'Las contraseñas no coinciden.');
    if (primerError === null) primerError = confirmar;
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
    confirmar.type = 'text';
  } else {
    password.type = 'password';
    confirmar.type = 'password';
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
