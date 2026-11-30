// registro.js — validación de registro.php
document.addEventListener('DOMContentLoaded', function () {
  const form   = document.getElementById('formRegistro');
  const inPass = document.getElementById('inputPass');
  const inConf = document.getElementById('inputConfirmar');
  const btnOjo = document.getElementById('togglePassBtn');
  const btnOk  = document.getElementById('btnConfirmar');

  const campos = [
    { el: document.getElementById('inputNombre'), validar: validarNombre },
    { el: document.getElementById('inputCorreo'), validar: validarCorreo },
    { el: inPass,                                 validar: validarPassword },
    { el: inConf,                                 validar: validarConfirmar }
  ];

  // ----- Ver / ocultar contraseña (afecta ambos campos) -----
  btnOjo.addEventListener('click', function () {
    const icon = document.getElementById('passIcon');
    const tipo = inPass.type === 'password' ? 'text' : 'password';
    inPass.type = tipo;
    inConf.type = tipo;
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
  });

  // ----- Reglas de cada campo (devuelven '' si es válido) -----
  function validarNombre(v) {
    if (v === '') return 'El nombre es obligatorio.';
    if (v.length < 3) return 'El nombre debe tener al menos 3 caracteres.';
    if (!/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]+$/.test(v)) return 'El nombre solo puede contener letras y espacios.';
    return '';
  }
  function validarCorreo(v) {
    if (v === '') return 'El correo es obligatorio.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Escribe un correo válido (ej. nombre@correo.com).';
    return '';
  }
  function validarPassword(v) {
    if (v === '') return 'La contraseña es obligatoria.';
    if (v.length < 8) return 'La contraseña debe tener mínimo 8 caracteres.';
    if (!/[A-Za-z]/.test(v) || !/[0-9]/.test(v)) return 'Usa al menos una letra y un número.';
    return '';
  }
  function validarConfirmar(v) {
    if (v === '') return 'Confirma tu contraseña.';
    if (v !== inPass.value) return 'Las contraseñas no coinciden.';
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

  function validarFormulario() {
    let primerInvalido = null;
    campos.forEach(function (c) {
      const esPass  = c.el.type === 'password' || c.el === inPass || c.el === inConf;
      const valor   = esPass ? c.el.value : c.el.value.trim();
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

  campos.forEach(function (c) {
    c.el.addEventListener('input', function () {
      limpiarError(c.el);
      // si cambia la contraseña, la confirmación debe revalidarse
      if (c.el === inPass && inConf.value !== '') limpiarError(inConf);
    });
  });

  // ----- Envío: validar -> modal -> enviar -----
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (validarFormulario()) {
      $('#modalConfirmar').modal('show');
    }
  });

  btnOk.addEventListener('click', function () {
    btnOk.disabled = true;
    form.submit();
  });
});
