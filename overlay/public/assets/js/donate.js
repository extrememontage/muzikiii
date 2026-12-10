/* Donate page: amount chips, M-Pesa STK Push request and status polling. The server confirms payment; this page only displays it. */
(function () {
  const form = document.getElementById('donateForm'); if (!form) return;
  const $ = id => document.getElementById(id), amt = $('amount');
  const show = id => ['donateCard', 'waitCard', 'okCard', 'failCard'].forEach(c => $(c).classList.toggle('d-none', c !== id));
  const clear = () => { form.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid')); form.querySelectorAll('.invalid-feedback').forEach(e => e.textContent = ''); };
  const err = errs => Object.entries(errs || {}).forEach(([k, m]) => { const fb = form.querySelector('[data-for="' + k + '"]'), i = form.querySelector('[name="' + k + '"]'); if (fb) fb.textContent = m; if (i) i.classList.add('is-invalid'); });

  document.querySelectorAll('#amountChips .chip').forEach(c => c.addEventListener('click', () => {
    amt.value = c.dataset.amt; document.querySelectorAll('#amountChips .chip').forEach(x => x.classList.toggle('on', x === c));
  }));
  amt.addEventListener('input', () => document.querySelectorAll('#amountChips .chip').forEach(x => x.classList.toggle('on', x.dataset.amt === amt.value)));

  let timer = null;
  const poll = (ref, tries = 0) => {
    timer = setTimeout(async () => {
      try {
        const r = await fetch((form.dataset.statusUrl || '/donate/status').replace(/\/$/, '') + '/' + ref, { headers: { Accept: 'application/json' } });
        const d = await r.json();
        if (d.status === 'paid') { $('okAmt').textContent = Number(d.amount).toLocaleString(); $('okRcpt').textContent = d.receipt || '—'; show('okCard'); notify('success', 'Thank you for your donation!'); return; }
        if (d.status === 'failed' || d.status === 'cancelled') { $('failMsg').textContent = d.status === 'cancelled' ? 'You cancelled the payment.' : 'The payment was not completed.'; show('failCard'); return; }
      } catch (e) { /* keep trying */ }
      if (tries >= 45) { $('failMsg').textContent = 'We have not received confirmation yet. If money was taken, it will be confirmed automatically. Reference ' + ref + '.'; show('failCard'); return; }
      poll(ref, tries + 1);
    }, tries === 0 ? 4000 : 3000);
  };

  form.addEventListener('submit', async e => {
    e.preventDefault(); clear();
    const errs = {};
    if (!amt.value || +amt.value < 10) errs.amount = 'The minimum donation is KES 10.';
    if (!form.phone.value.trim()) errs.phone = 'Enter your M-Pesa number.';
    if (Object.keys(errs).length) { err(errs); return; }
    const btn = $('donateBtn'); btn.disabled = true;
    try {
      const d = await api(form.getAttribute('action'), { method: 'POST', body: new FormData(form) });
      $('waitRef').textContent = d.reference; show('waitCard'); notify('info', d.message); poll(d.reference);
    } catch (x) { err(x && x.errors); }
    btn.disabled = false;
  });
  $('retryBtn').addEventListener('click', () => { clearTimeout(timer); show('donateCard'); });
})();

/* Manual payment guide: copy buttons for the Paybill, account and Till numbers. */
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
  const v = b.dataset.copy;
  try { await navigator.clipboard.writeText(v); } catch (e) { const t = document.createElement('textarea'); t.value = v; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (x) {} t.remove(); }
  const old = b.innerHTML; b.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(() => { b.innerHTML = old; }, 1500);
}));
