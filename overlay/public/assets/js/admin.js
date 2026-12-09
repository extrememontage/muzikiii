/* Admin behaviour: quick-action buttons, AJAX forms with inline errors, mobile sidebar. */
(function () {
  document.getElementById('sideBtn')?.addEventListener('click', () => document.getElementById('side').classList.toggle('open'));
  document.getElementById('logoutForm')?.addEventListener('submit', e => { e.preventDefault(); confirmAction('Logout', 'Sign out of the admin panel?', () => e.target.submit()); });

  const run = (fn, msg) => msg ? confirmAction('Please confirm', msg, fn) : fn();

  // <button class="js-act" data-url data-confirm data-remove="selector"> posts, then reloads (or removes a row)
  document.addEventListener('click', e => {
    const b = e.target.closest('.js-act'); if (!b) return;
    e.preventDefault();
    run(async () => {
      b.disabled = true;
      try {
        const d = await api(b.dataset.url, { method: 'POST' });
        notify('success', d.message);
        if (b.dataset.remove) b.closest(b.dataset.remove)?.remove(); else setTimeout(() => location.reload(), 500);
      } catch (err) { b.disabled = false; }
    }, b.dataset.confirm);
  });

  const clear = f => { f.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid')); f.querySelectorAll('.invalid-feedback').forEach(x => x.textContent = ''); };
  const show = (f, errs) => Object.entries(errs || {}).forEach(([k, m]) => {
    const fb = f.querySelector('[data-for="' + k + '"]'), inp = f.querySelector('[name="' + k + '"], [name="' + k + '[]"]');
    if (fb) fb.textContent = m; if (inp) inp.classList.add('is-invalid');
  });

  document.querySelectorAll('form[data-admin-form]').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); clear(f);
    const sub = e.submitter, send = async () => {
      const fd = new FormData(f); if (sub && sub.name) fd.set(sub.name, sub.value);
      const btns = f.querySelectorAll('button[type=submit]'); btns.forEach(b => b.disabled = true);
      try {
        const d = await api(f.getAttribute('action'), { method: 'POST', body: fd });
        if (d.redirect) location.href = d.redirect; else { notify('success', d.message); setTimeout(() => location.reload(), 600); }
      } catch (err) { show(f, err && err.errors); const first = f.querySelector('.is-invalid'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      btns.forEach(b => b.disabled = false);
    };
    run(send, sub && sub.dataset.confirm);
  }));

  // Replace a document: hidden file input per button
  document.querySelectorAll('.js-replace').forEach(b => b.addEventListener('click', () => {
    const inp = document.createElement('input'); inp.type = 'file'; inp.accept = '.pdf,.doc,.docx,.odt,.txt,.jpg,.jpeg,.png';
    inp.onchange = async () => {
      if (!inp.files[0]) return;
      if (inp.files[0].size > 20 * 1048576) { notify('warning', 'Maximum file size is 20 MB.'); return; }
      const fd = new FormData(); fd.set('file', inp.files[0]);
      try { const d = await api(b.dataset.url, { method: 'POST', body: fd }); notify('success', d.message); setTimeout(() => location.reload(), 600); } catch (e) {}
    };
    inp.click();
  }));
})();
