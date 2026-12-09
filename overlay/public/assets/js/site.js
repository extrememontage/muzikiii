/* Public site behaviour: design switch, favourites, live search, logout confirm, share, resend verification. */
(function () {
  const root = document.documentElement;
  const label = () => { const b = document.querySelector('#designBtn span'); if (b) b.textContent = root.dataset.design === 'glass' ? 'Clean mode' : 'Glass mode'; };
  label();
  document.getElementById('designBtn')?.addEventListener('click', () => {
    root.dataset.design = root.dataset.design === 'glass' ? 'clean' : 'glass';
    try { localStorage.setItem('design', root.dataset.design); } catch (e) {}
    label();
  });

  // Favourites (event delegation so live-search results keep working)
  document.addEventListener('click', async e => {
    const b = e.target.closest('.fav, .fav-lg'); if (!b) return;
    e.preventDefault();
    try {
      const d = await api('/music/' + b.dataset.slug + '/favorite', { method: 'POST' });
      b.classList.toggle('on', d.favorited);
      const i = b.querySelector('i'); if (i) i.className = 'bi ' + (d.favorited ? 'bi-heart-fill' : 'bi-heart');
      const t = b.querySelector('span'); if (t) t.textContent = d.favorited ? 'Favourited' : 'Add to favourites';
      notify('success', d.message);
    } catch (err) { if (err && err.message && /log in/i.test(err.message)) setTimeout(() => location.href = '/login', 900); }
  });

  // Live search on the library page
  const form = document.getElementById('libform'), box = document.getElementById('results');
  if (form && box) {
    let timer, ctl;
    const run = async () => {
      const qs = new URLSearchParams(new FormData(form)); [...qs.keys()].forEach(k => { if (!qs.get(k)) qs.delete(k); });
      const url = form.getAttribute('action') + (qs.toString() ? '?' + qs : '');
      ctl?.abort(); ctl = new AbortController(); box.style.opacity = .5;
      try {
        const r = await fetch(url + (qs.toString() ? '&' : '?') + 'partial=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: ctl.signal });
        box.innerHTML = await r.text(); history.replaceState(null, '', url);
      } catch (e) { if (e.name !== 'AbortError') notify('failure', 'Search failed. Please try again.'); }
      box.style.opacity = 1;
    };
    form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 300); });
    form.addEventListener('submit', e => { e.preventDefault(); run(); });
  }

  document.getElementById('logoutForm')?.addEventListener('submit', e => { e.preventDefault(); confirmAction('Logout', 'Sign out of your account?', () => e.target.submit()); });

  document.getElementById('shareBtn')?.addEventListener('click', async () => {
    const data = { title: document.title, url: location.href };
    try { if (navigator.share) await navigator.share(data); else { await navigator.clipboard.writeText(data.url); notify('success', 'Link copied'); } } catch (e) {}
  });

  document.getElementById('resendBtn')?.addEventListener('click', async () => {
    try { const d = await api('/resend-verification', { method: 'POST' }); notify('success', d.message); } catch (e) {}
  });
})();
