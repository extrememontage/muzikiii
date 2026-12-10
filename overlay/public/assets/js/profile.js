/* Profile page: AJAX forms with inline errors, photo upload, sign-out-other-devices. */
(function () {
  const clear = f => { f.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid')); f.querySelectorAll('.invalid-feedback').forEach(x => x.textContent = ''); };
  const show = (f, errs) => Object.entries(errs || {}).forEach(([k, m]) => {
    const fb = f.querySelector('[data-for="' + k + '"]'), inp = f.querySelector('[name="' + k + '"]');
    if (fb) fb.textContent = m; if (inp) inp.classList.add('is-invalid');
  });

  document.querySelectorAll('form[data-pf]').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault(); clear(f);
    const btn = f.querySelector('button[type=submit]'); btn.disabled = true;
    try {
      const d = await api(f.getAttribute('action'), { method: 'POST', body: new FormData(f) });
      notify('success', d.message);
      const name = f.querySelector('[name=name]'); if (name) document.getElementById('pName').textContent = name.value.trim();
      if (f.hasAttribute('data-reset')) f.reset();
      if (d.redirect) setTimeout(() => location.href = d.redirect, 600);
    } catch (err) { show(f, err && err.errors); }
    btn.disabled = false;
  }));

  const pick = document.getElementById('avatarPick'), file = document.getElementById('avatarFile');
  pick?.addEventListener('click', () => file.click());
  file?.addEventListener('change', async () => {
    const f = file.files[0]; if (!f) return;
    if (f.size > 2 * 1048576 || !/\.(jpe?g|png|webp)$/i.test(f.name)) { notify('warning', 'Use a JPG, PNG or WebP photo up to 2 MB.'); file.value = ''; return; }
    const fd = new FormData(); fd.set('avatar', f); pick.disabled = true;
    try {
      const d = await api(file.dataset.url, { method: 'POST', body: fd });
      notify('success', d.message);
      document.getElementById('avatarBox').innerHTML = '<img class="avatar shadow-sm" width="112" height="112" alt="" src="' + d.url + '">';
      setTimeout(() => location.reload(), 700);
    } catch (e) {}
    pick.disabled = false; file.value = '';
  });

  document.getElementById('avatarDel')?.addEventListener('click', e => confirmAction('Remove photo?', 'Your initial will be shown instead.', async () => {
    try { const d = await api(e.currentTarget.dataset.url, { method: 'POST' }); notify('success', d.message); setTimeout(() => location.reload(), 600); } catch (err) {}
  }));

  document.getElementById('signOutOthers')?.addEventListener('click', e => confirmAction('Sign out other devices?', 'Every other browser or phone signed in to your account will need to log in again.', async () => {
    try { const d = await api(e.currentTarget.dataset.url, { method: 'POST' }); notify('success', d.message); } catch (err) {}
  }));
})();
