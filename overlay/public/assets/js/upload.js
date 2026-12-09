/* Upload portal: client-side checks, progress upload, inline errors, list actions. Server re-validates everything. */
(function () {
  const meta = n => document.querySelector('meta[name="' + n + '"]').content;
  const EXT = ['pdf', 'doc', 'docx', 'odt', 'txt', 'jpg', 'jpeg', 'png'];
  const clear = f => { f.querySelectorAll('.is-invalid').forEach(e => e.classList.remove('is-invalid')); f.querySelectorAll('.invalid-feedback').forEach(e => e.textContent = ''); };
  const show = (f, errs) => Object.entries(errs || {}).forEach(([k, m]) => {
    const fb = f.querySelector('[data-for="' + k + '"]'), inp = f.querySelector('[name="' + k + '"], [name="' + k + '[]"]');
    if (fb) fb.textContent = m; if (inp) inp.classList.add('is-invalid');
  });

  const form = document.getElementById('upForm');
  if (form) {
    const ly = document.getElementById('lyrics'), cnt = document.getElementById('lyCount');
    const upd = () => cnt.textContent = ly.value.length; ly.addEventListener('input', upd); upd();

    form.querySelectorAll('input[type=file]').forEach(inp => inp.addEventListener('change', () => {
      const max = (+inp.dataset.max || 20) * 1048576, allowed = inp.dataset.ext ? inp.dataset.ext.split(',') : EXT;
      for (const f of inp.files) {
        const ext = f.name.split('.').pop().toLowerCase();
        if (!allowed.includes(ext) || f.size > max) { notify('warning', f.name + ': allowed types ' + allowed.join(', ').toUpperCase() + ', max ' + inp.dataset.max + ' MB'); inp.value = ''; return; }
      }
      if (inp.dataset.count && inp.files.length > +inp.dataset.count) { notify('warning', 'You can add up to ' + inp.dataset.count + ' files at a time.'); inp.value = ''; }
    }));

    form.addEventListener('submit', e => {
      e.preventDefault(); clear(form);
      const action = e.submitter ? e.submitter.value : 'draft';
      if (!form.title.value.trim()) { show(form, { title: 'A title is required.' }); notify('warning', 'Please add a title.'); return; }
      const send = () => {
        const fd = new FormData(form); fd.set('action', action);
        const btns = form.querySelectorAll('button[type=submit]'); btns.forEach(b => b.disabled = true);
        const prog = document.getElementById('prog'), bar = prog.firstElementChild; prog.classList.remove('d-none'); bar.style.width = '0%';
        const x = new XMLHttpRequest(); x.open('POST', form.getAttribute('action'));
        x.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); x.setRequestHeader('X-CSRF-TOKEN', meta('csrf-hash')); x.setRequestHeader('Accept', 'application/json');
        x.upload.onprogress = ev => { if (ev.lengthComputable) bar.style.width = Math.round(ev.loaded / ev.total * 100) + '%'; };
        x.onload = () => {
          btns.forEach(b => b.disabled = false); prog.classList.add('d-none');
          let d = {}; try { d = JSON.parse(x.responseText); } catch (err) {}
          if (x.status >= 200 && x.status < 300) { location.href = d.redirect || '/my-uploads'; return; }
          if (x.status === 413) d.message = 'Files are too large for the server. Try fewer or smaller files.';
          if (d.redirect && x.status === 403) { notify('warning', d.message); return; }
          notify('failure', d.message || 'Upload failed (' + x.status + ')'); show(form, d.errors);
          const first = form.querySelector('.is-invalid'); if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };
        x.onerror = () => { btns.forEach(b => b.disabled = false); prog.classList.add('d-none'); notify('failure', 'Network error. Please try again.'); };
        x.send(fd);
      };
      action === 'submit' ? confirmAction('Submit for approval?', 'Reviewers will check your song before it is published. You can still edit it if it is returned.', send) : send();
    });

    form.querySelectorAll('.del-doc').forEach(b => b.addEventListener('click', () => confirmAction('Remove document?', 'This cannot be undone.', async () => {
      try { const d = await api(b.dataset.url, { method: 'POST' }); notify('success', d.message); b.closest('[data-doc]').remove(); } catch (e) {}
    })));
  }

  // "My uploads" actions
  document.querySelectorAll('.act').forEach(b => b.addEventListener('click', () => {
    if (b.dataset.kind === 'delete') {
      confirmAction('Delete this upload?', 'The song and its documents will be removed.', async () => { try { await api(b.dataset.url, { method: 'POST' }); location.reload(); } catch (e) {} });
    } else {
      Notiflix.Confirm.show('Submit for approval?', 'I confirm I own this material or am authorised to share it.', 'I confirm', 'Cancel', async () => {
        const fd = new FormData(); fd.set('authorized', '1');
        try { await api(b.dataset.url, { method: 'POST', body: fd }); location.reload(); } catch (e) {}
      }, () => {}, { okButtonBackground: '#16A879' });
    }
  }));
})();
