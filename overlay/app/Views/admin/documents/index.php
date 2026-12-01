<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php helper('ui'); $labels = ['lyrics_pdf' => 'Lyrics PDF', 'sheet_music' => 'Sheet music', 'chord_sheet' => 'Chord sheet', 'notes' => 'Notes', 'arrangement' => 'Arrangement', 'choir_practice' => 'Choir practice', 'other' => 'Other']; ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <form class="d-flex gap-2 flex-wrap" method="get"><input class="form-control" style="width:220px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search title or file">
    <select class="form-select" style="width:160px" name="type" onchange="this.form.submit()"><option value="">All types</option><?php foreach ($types as $t) : ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $labels[$t] ?></option><?php endforeach ?></select>
    <select class="form-select" style="width:150px" name="visibility" onchange="this.form.submit()"><option value="">Any visibility</option><?php foreach (['public', 'members', 'private'] as $v) : ?><option <?= $vis === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select><button class="btn btn-outline-primary">Filter</button></form>
  <span class="small text-body-secondary"><?= number_format($total) ?> documents in this view · <?= human_size($bytes) ?> stored in total</span>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Document</th><th>Song</th><th>Type</th><th>Visibility</th><th class="text-end">Size</th><th class="text-end">Downloads</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="7" class="text-center text-body-secondary py-4">No documents found.</td></tr><?php endif ?>
  <?php foreach ($rows as $d) : ?>
    <tr><td><b><?= esc($d['document_title']) ?></b><div class="small text-body-secondary"><?= esc($d['original_filename']) ?><?= (int) $d['copies'] > 1 ? ' <span class="badge text-bg-warning" title="Same file stored more than once">duplicate</span>' : '' ?></div></td>
      <td class="small"><?= esc($d['song']) ?><div class="text-body-secondary">by <?= esc($d['uploader'] ?? '—') ?></div></td><td><span class="tag"><?= esc($labels[$d['document_type']] ?? 'Other') ?></span></td>
      <td><select class="form-select form-select-sm vis" style="width:110px" data-url="<?= site_url('admin/documents/' . $d['id'] . '/visibility') ?>"><?php foreach (['public', 'members', 'private'] as $v) : ?><option <?= $d['visibility'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></td>
      <td class="text-end small"><?= human_size((int) $d['file_size']) ?></td><td class="text-end"><?= number_format((int) $d['download_count']) ?></td>
      <td class="text-end text-nowrap"><?php if (in_array($d['file_extension'], ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true)) : ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= site_url('documents/' . $d['id'] . '/preview') ?>"><i class="bi bi-eye"></i></a><?php endif ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('documents/' . $d['id'] . '/download') ?>"><i class="bi bi-download"></i></a>
        <button class="btn btn-sm btn-outline-primary js-replace" data-url="<?= site_url('admin/documents/' . $d['id'] . '/replace') ?>">Replace</button>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/documents/' . $d['id'] . '/delete') ?>" data-confirm="Delete this document?" data-remove="tr"><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script>
document.querySelectorAll('.vis').forEach(s => s.addEventListener('change', async () => {
  const fd = new FormData(); fd.set('visibility', s.value);
  try { const d = await api(s.dataset.url, { method: 'POST', body: fd }); notify('success', d.message); } catch (e) { location.reload(); }
}));
</script><?= $this->endSection() ?>
