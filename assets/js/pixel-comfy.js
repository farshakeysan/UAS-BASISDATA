(() => {
  const navToggle = document.getElementById('pc-nav-toggle');
  const landingNav = document.getElementById('pc-nav-links');
  if (navToggle && landingNav) {
    const closeLandingNav = () => {
      document.body.classList.remove('pc-nav-open');
      navToggle.setAttribute('aria-expanded', 'false');
      navToggle.setAttribute('aria-label', 'Buka menu');
    };
    navToggle.addEventListener('click', () => {
      const open = document.body.classList.toggle('pc-nav-open');
      navToggle.setAttribute('aria-expanded', String(open));
      navToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
    landingNav.querySelectorAll('a').forEach(link => link.addEventListener('click', closeLandingNav));
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeLandingNav(); });
  }
  document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    button.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyikan';
  }));
  document.querySelectorAll('[data-loading-form]').forEach(form => form.addEventListener('submit', event => {
    if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
    const button = form.querySelector('[type="submit"]');
    if (button) { button.disabled = true; button.dataset.label = button.innerHTML; button.innerHTML = 'Memproses…'; }
  }));
  const password = document.querySelector('.pc-register input[name="password"]');
  if (password) password.addEventListener('input', () => {
    const value = password.value;
    const score = [value.length >= 8, /[A-Z]/.test(value), /[0-9]/.test(value), /[^A-Za-z0-9]/.test(value)].filter(Boolean).length;
    const bar = document.querySelector('.pc-strength i');
    const label = document.querySelector('.pc-strength-label');
    const labels = ['Gunakan setidaknya 8 karakter.', 'Perlu diperkuat.', 'Cukup kuat.', 'Kuat.', 'Sangat kuat.'];
    if (bar) { bar.style.width = `${score * 25}%`; bar.style.background = score < 2 ? '#c58d70' : score < 4 ? '#d2aa67' : '#82977b'; }
    if (label) label.textContent = labels[score];
  });
  document.querySelectorAll('.pc-register input').forEach(input => input.addEventListener('input', () => {
    if (input.name !== 'username' && input.type !== 'email') return;
    const error = document.querySelector(`[data-error="${input.name}"]`);
    if (error) error.textContent = input.validity.valid ? '' : (input.name === 'email' ? 'Format email belum valid.' : 'Username minimal 3 karakter.');
  }));
  const toggle = document.getElementById('iconNavbarSidenav');
  const body = document.body;
  if (toggle && body.classList.contains('pc-dashboard')) {
    const backdrop = document.querySelector('.pc-drawer-backdrop');
    const close = () => body.classList.remove('pc-sidebar-open');
    toggle.addEventListener('click', event => { event.preventDefault(); body.classList.toggle('pc-sidebar-open'); });
    if (backdrop) backdrop.addEventListener('click', close);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    const currentPage = new URLSearchParams(window.location.search).get('page') || 'home';
    document.querySelectorAll('#sidenav-main .nav-link').forEach(link => {
      const page = new URL(link.href, window.location.href).searchParams.get('page') || 'home';
      if (page === currentPage) { link.classList.add('active'); link.setAttribute('aria-current', 'page'); }
    });
    toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', body.classList.contains('pc-sidebar-open') ? 'false' : 'true'));
    if (backdrop) backdrop.addEventListener('click', () => toggle.setAttribute('aria-expanded', 'false'));
    document.addEventListener('keydown', event => { if (event.key === 'Escape') toggle.setAttribute('aria-expanded', 'false'); });
  }
  document.querySelectorAll('a[href*="logout.php"]').forEach(link => link.addEventListener('click', event => {
    if (typeof Swal === 'undefined') return;
    event.preventDefault();
    Swal.fire({title:'Keluar dari perpustakaan?',text:'Kamu bisa masuk kembali kapan saja.',icon:'question',showCancelButton:true,confirmButtonText:'Keluar',cancelButtonText:'Tetap di sini',confirmButtonColor:'#82977b',cancelButtonColor:'#b9ad9d',customClass:{popup:'pc-swal'}}).then(result=>{if(result.isConfirmed)location.href=link.href;});
  }));
})();
