<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $pending = $st === 'pending'; ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <ul class="nav nav-pills"><?php foreach ($statuses as $s) : ?><li class="nav-item"><a class="nav-link <?= $st === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucwords(str_replace('_', ' ', $s)) ?>
    <span class="badge rounded-pill <?= $st === $s ? 'text-bg-light' : ($s === 'pending' && ($counts[$s] ?? 0) ? 'text-bg-warning' : 'text-bg-secondary') ?>"><?= (int) ($counts[$s] ?? 0) ?></span></a></li><?php endforeach ?></ul>
  <form class="d-flex gap-2" method="get"><input type="hidden" name="status" value="<?= esc($st, 'attr') ?>"><input class="form-control" style="width:230px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search song or contributor"><button class="btn btn-outline-primary">Search</button></form>
</div>

<?php if ($pending && $rows) : ?>
<div class="card p-2 px-3 mb-3 d-flex flex-row flex-wrap align-items-center gap-2" id="bulkBar">
  <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="selAll"><label class="form-check-label" for="selAll">Select all on this page</label></div>
  <span class="small text-body-secondary" id="selCount">0 selected</span>
  <div class="ms-auto d-flex gap-2"><button class="btn btn-sm btn-success" id="bulkApprove" disabled><i class="bi bi-check2-circle"></i> Approve selected</button>
    <button class="btn btn-sm btn-outline-danger" id="bulkReject" disabled><i class="bi bi-x-circle"></i> Send back…</button></div>
</div>
<?php endif ?>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><?php if ($pending) : ?><th style="width:36px"></th><?php endif ?><th>Song</th><th>Submitted by</th><th>Status</th><th>Submitted</th><th>Reviewer</th><th class="text-end"></th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="7" class="text-center text-body-secondary py-4"><?= $q !== '' ? 'No submissions match your search.' : 'Nothing here.' ?></td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><?php if ($pending) : ?><td><input class="form-check-input sel" type="checkbox" value="<?= esc($r['id'], 'attr') ?>" aria-label="Select"></td><?php endif ?>
    <td><b><?= esc($r['title']) ?></b></td><td><?= esc($r['submitter']) ?><div class="small text-body-secondary"><?= esc($r['submitter_email']) ?></div></td><td><?= status_badge($r['status']) ?></td>
    <td class="small"><?= date('M j, Y', strtotime($r['created_at'])) ?></td><td class="small"><?= esc($r['reviewer'] ?? '—') ?></td>
    <td class="text-end text-nowrap"><?php if ($pending) : ?><button class="btn btn-sm btn-outline-success js-one" data-id="<?= esc($r['id'], 'attr') ?>" title="Approve and publish"><i class="bi bi-check2"></i></button> <?php endif ?>
      <a class="btn btn-sm btn-primary" href="<?= site_url('admin/submissions/' . $r['id']) ?>"><?= $pending ? 'Review' : 'View' ?></a></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title h5">Send back to contributors</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body"><label class="form-label" for="rejectNotes">What needs to change? *</label><textarea class="form-control" id="rejectNotes" rows="4" maxlength="1000" placeholder="This note is emailed to every selected contributor."></textarea>
    <div class="invalid-feedback">Please add a short note (at least 5 characters).</div></div>
  <div class="modal-footer"><button class="btn btn-link" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" id="rejectGo">Send back</button></div>
</div></div></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script>
(function () {
  const url = <?= json_encode(site_url('admin/submissions/bulk')) ?>, decideBase = <?= json_encode(site_url('admin/submissions')) ?>;
  const boxes = () => [...document.querySelectorAll('.sel')], picked = () => boxes().filter(b => b.checked).map(b => b.value);
  const sync = () => { const n = picked().length; const c = document.getElementById('selCount'); if (c) c.textContent = n + ' selected';
    ['bulkApprove', 'bulkReject'].forEach(i => { const b = document.getElementById(i); if (b) b.disabled = n === 0; });
    const all = document.getElementById('selAll'); if (all) all.checked = n > 0 && n === boxes().length; };
  document.getElementById('selAll')?.addEventListener('change', e => { boxes().forEach(b => b.checked = e.target.checked); sync(); });
  document.addEventListener('change', e => { if (e.target.classList.contains('sel')) sync(); });

  const send = async (decision, ids, notes) => {
    const fd = new FormData(); ids.forEach(i => fd.append('ids[]', i)); fd.set('decision', decision); if (notes) fd.set('notes', notes);
    try { const d = await api(url, { method: 'POST', body: fd }); notify('success', d.message); setTimeout(() => location.href = d.redirect || location.href, 600); } catch (e) { return e; }
  };
  document.getElementById('bulkApprove')?.addEventListener('click', () => confirmAction('Approve and publish?', picked().length + ' song(s) will go live and the contributors will be emailed.', () => send('approve', picked())));
  const modal = document.getElementById('rejectModal') ? new bootstrap.Modal(document.getElementById('rejectModal')) : null, notes = document.getElementById('rejectNotes');
  document.getElementById('bulkReject')?.addEventListener('click', () => { notes.value = ''; notes.classList.remove('is-invalid'); modal.show(); });
  document.getElementById('rejectGo')?.addEventListener('click', async () => {
    if (notes.value.trim().length < 5) { notes.classList.add('is-invalid'); return; }
    const err = await send('reject', picked(), notes.value.trim()); if (!err) modal.hide();
  });
  document.querySelectorAll('.js-one').forEach(b => b.addEventListener('click', () => confirmAction('Approve and publish?', 'The song goes live and the contributor is emailed.', () => send('approve', [b.dataset.id]))));
})();
</script><?= $this->endSection() ?>
