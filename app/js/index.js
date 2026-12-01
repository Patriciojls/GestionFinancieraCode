// Navbar scroll
window.addEventListener('scroll', function() {
  const nav = document.getElementById('navbar');
  const btn = document.getElementById('back-to-top');
  if (window.scrollY > 60) {
    nav.classList.add('scrolled');
    btn.classList.add('visible');
  } else {
    nav.classList.remove('scrolled');
    btn.classList.remove('visible');
  }

  // Active nav link
  const sections = ['hero','nosotros','modulos','porque','precios','equipo','testimonios','contacto'];
  let current = '';
  sections.forEach(id => {
    const el = document.getElementById(id);
    if (el && window.scrollY >= el.offsetTop - 100) current = id;
  });
  document.querySelectorAll('.nav-link-custom').forEach(link => {
    link.classList.remove('active');
    if (link.getAttribute('href') === '#' + current) link.classList.add('active');
  });
});

// Mobile menu
function toggleMenu() {
  const m = document.getElementById('navmenu-mobile');
  m.classList.toggle('d-none');
}
function closeMenu() {
  document.getElementById('navmenu-mobile').classList.add('d-none');
}

// Fade-up on scroll
const fadeEls = document.querySelectorAll('.fade-up');
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('visible');
      observer.unobserve(e.target);
    }
  });
}, { threshold: 0.12 });
fadeEls.forEach(el => observer.observe(el));

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    e.preventDefault();
    const target = document.querySelector(a.getAttribute('href'));
    if (target) target.scrollIntoView({ behavior: 'smooth' });
  });
});


// ===== Formulario de contacto =====
const formContacto = document.getElementById('formContacto');
const nombre = document.getElementById('nombre');
const correo = document.getElementById('correo');
const telefono = document.getElementById('telefono');
const mensaje = document.getElementById('mensaje');
const modalContacto = new bootstrap.Modal(document.getElementById('modalContacto'));

// Poner el recuadro rojo y el mensaje debajo del campo
function mostrarError(input, texto) {
  input.classList.add('is-invalid');
  document.getElementById('error-' + input.id).textContent = texto;
}

// Quitar el error de un campo
function quitarError(input) {
  input.classList.remove('is-invalid');
  document.getElementById('error-' + input.id).textContent = '';
}

// Revisa los campos; devuelve true si todo está bien
function validarContacto() {
  let primerError = null;
  quitarError(nombre);
  quitarError(correo);
  quitarError(telefono);
  quitarError(mensaje);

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

  // El teléfono es opcional, pero si se escribe debe tener 10 dígitos
  if (telefono.value.trim() !== '' && !/^[0-9]{10}$/.test(telefono.value.trim())) {
    mostrarError(telefono, 'El teléfono debe tener 10 dígitos.');
    if (primerError === null) primerError = telefono;
  }

  if (mensaje.value.trim() === '') {
    mostrarError(mensaje, 'El mensaje es obligatorio.');
    if (primerError === null) primerError = mensaje;
  } else if (mensaje.value.trim().length < 10) {
    mostrarError(mensaje, 'El mensaje debe tener al menos 10 caracteres.');
    if (primerError === null) primerError = mensaje;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Al enviar: validar y luego pedir confirmación
formContacto.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validarContacto()) {
    modalContacto.show();
  }
});

// Si confirma, se envía al servidor
document.getElementById('btnConfirmarContacto').addEventListener('click', function () {
  formContacto.submit();
});

// Mensaje de resultado: el controlador regresa a esta página con ?contacto=ok o ?contacto=error
if (window.location.search.includes('contacto=ok')) {
  document.getElementById('alertaContacto').classList.remove('d-none');
}
if (window.location.search.includes('contacto=error')) {
  document.getElementById('alertaContactoError').classList.remove('d-none');
}
