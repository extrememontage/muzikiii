/* Auth pages: tab switching, password toggle + strength meter, AJAX submit with inline errors (Notiflix for messages). */
(function () {
  const box = document.getElementById('box'), seg = document.getElementById('seg');
  function mode(m) {
    if (!box) return;
    box.dataset.mode = m; seg.dataset.mode = m;
    document.getElementById('ttl').textContent = m === 'login' ? 'Welcome back' : 'Create your account';
    document.title = (m === 'login' ? 'Log in' : 'Create account') + ' · Mziki Library';
    history.replaceState(null, '', m === 'login' ? '/login' : '/register');
  }
  document.querySelectorAll('[data-tab]').forEach(b => b.addEventListener('click', e => { e.preventDefault(); mode(b.dataset.tab); }));

  document.querySelectorAll('.pw .tg').forEach(t => t.addEventListener('click', () => {
    const i = t.parentElement.querySelector('input'), show = i.type === 'password';
    i.type = show ? 'text' : 'password'; t.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
  }));

  document.querySelectorAll('.pw-meter').forEach(i => i.addEventListener('input', () => {
    const v = i.value; let s = 0;
    if (v.length >= 10) s++; if (v.length >= 14) s++; if (/[A-Za-z]/.test(v) && /\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v) && /[A-Z]/.test(v)) s++;
    const wrap = i.closest('.pw').nextElementSibling, bar = wrap.querySelector('i'), txt = wrap.nextElementSibling;
    bar.style.width = (v ? s * 25 : 0) + '%'; bar.style.background = ['#c0392b', '#e67e22', '#f1c40f', '#16A879', '#16A879'][s];
    txt.textContent = v ? ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'][s] : 'At least 10 characters with a letter and a number.';
  }));

  const clear = f => f.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid')) || f.querySelectorAll('.invalid-feedback').forEach(e => e.textContent = '');
  const show = (f, errs) => Object.entries(errs || {}).forEach(([k, m]) => {
    const fb = f.querySelector('[data-for="' + k + '"]'), inp = f.querySelector('[name="' + k + '"]');
    if (fb) fb.textContent = m; if (inp) inp.classList.add('is-invalid');
  });

  document.querySelectorAll('form[data-ajax]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault(); clear(f);
    const errs = {};
    f.querySelectorAll('input[required]').forEach(i => { if (!i.checkValidity()) errs[i.name] = i.type === 'checkbox' ? 'Please accept to continue.' : (i.validity.typeMismatch ? 'Enter a valid email.' : 'This field is required.'); });
    const p = f.querySelector('[name=password]'), c = f.querySelector('[name=password_confirm]');
    if (p && c && p.value !== c.value) errs.password_confirm = 'Passwords do not match.';
    if (Object.keys(errs).length) { show(f, errs); notify('warning', 'Please check the highlighted fields.'); return; }

    const btn = f.querySelector('button[type=submit]'), lbl = btn.querySelector('.lbl'), old = lbl.textContent;
    btn.disabled = true; lbl.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Please wait…';
    try {
      const d = await api(f.getAttribute('action'), { method: 'POST', body: new FormData(f) });
      notify('success', d.message);
      if (d.redirect) setTimeout(() => location.href = d.redirect, 700); else f.reset();
    } catch (err) { show(f, err && err.errors); }
    finally { btn.disabled = false; lbl.textContent = old; }
  }));
})();
