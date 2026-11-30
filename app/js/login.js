// login.js — validación de login.php
document.addEventListener('DOMContentLoaded', function () {
  const form      = document.getElementById('formLogin');
  const campos    = [
    { el: document.getElementById('inputCorreo'), validar: validarCorreo },
    { el: document.getElementById('inputPass'),   validar: validarPassword }
  ];
  const btnOjo    = document.getElementById('togglePassBtn');
  const btnOk     = document.getElementById('btnConfirmar');

  // ----- Ver / ocultar contraseña -----
  btnOjo.addEventListener('click', function () {
    const input = document.getElementById('inputPass');
    const icon  = document.getElementById('passIcon');
    input.type = input.type === 'password' ? 'text' : 'password';
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
  });

  // ----- Reglas de cada campo (devuelven '' si es válido) -----
  function validarCorreo(v) {
    if (v === '') return 'El correo es obligatorio.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Escribe un correo válido (ej. nombre@correo.com).';
    return '';
  }
  function validarPassword(v) {
    if (v === '') return 'La contraseña es obligatoria.';
    return '';
  }

  // ----- Mostrar / quitar error (recuadro rojo + mensaje debajo) -----
  function marcarError(input, mensaje) {
    const fb = document.getElementById('err-' + input.name);
    input.classList.add('is-invalid');
    fb.textContent = mensaje;
    fb.classList.add('d-block');
  }
  function limpiarError(input) {
    const fb = document.getElementById('err-' + input.name);
    input.classList.remove('is-invalid');
    fb.textContent = '';
    fb.classList.remove('d-block');
  }

  // Valida todos los campos; lleva el foco al primero inválido
  function validarFormulario() {
    let primerInvalido = null;
    campos.forEach(function (c) {
      const valor   = c.el.type === 'password' ? c.el.value : c.el.value.trim();
      const mensaje = c.validar(valor);
      if (mensaje) {
        marcarError(c.el, mensaje);
        if (!primerInvalido) primerInvalido = c.el;
      } else {
        limpiarError(c.el);
      }
    });
    if (primerInvalido) { primerInvalido.focus(); return false; }
    return true;
  }

  // Quitar el error en cuanto el usuario corrige
  campos.forEach(function (c) {
    c.el.addEventListener('input', function () { limpiarError(c.el); });
  });

  // ----- Envío: validar -> modal -> enviar -----
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (validarFormulario()) {
      $('#modalConfirmar').modal('show');
    }
  });

  btnOk.addEventListener('click', function () {
    btnOk.disabled = true;      // evita doble envío
    form.submit();              // submit() nativo no vuelve a disparar el evento 'submit'
  });
});
