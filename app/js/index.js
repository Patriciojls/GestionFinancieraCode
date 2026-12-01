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
