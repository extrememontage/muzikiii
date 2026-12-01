/* Notiflix wrapper + CSRF-aware fetch helper used across all pages. */
(function () {
  Notiflix.Notify.init({ position: 'right-bottom', borderRadius: '12px', timeout: 3000, clickToClose: true,
    success: { background: '#16A879' }, info: { background: '#1677D2' }, failure: { background: '#c0392b' } });

  window.notify = (type, msg) => Notiflix.Notify[type] ? Notiflix.Notify[type](msg) : Notiflix.Notify.info(msg);
  window.confirmAction = (title, text, onOk) => Notiflix.Confirm.show(title, text, 'Yes', 'Cancel', onOk, () => {}, { okButtonBackground: '#1677D2' });

  const meta = n => document.querySelector('meta[name="' + n + '"]');
  /** fetch() that sends the CSRF token, rotates it, and reports errors via Notiflix. */
  window.api = async function (url, opts = {}) {
    const h = Object.assign({ 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, opts.headers || {});
    h['X-CSRF-TOKEN'] = meta('csrf-hash').content;
    let res;
    try { res = await fetch(url, Object.assign({}, opts, { headers: h, credentials: 'same-origin' })); }
    catch (e) { notify('failure', 'Network error'); throw e; }
    const fresh = res.headers.get('X-CSRF-TOKEN'); if (fresh) meta('csrf-hash').content = fresh;
    const data = await res.json().catch(() => ({}));
    if (!res.ok) { notify('failure', data.message || 'Request failed (' + res.status + ')'); throw data; }
    return data;
  };

  (window.__flash || []).forEach(f => notify(f.type, f.message));
})();
