<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="d-flex gap-2 flex-wrap" method="get"><input class="form-control" style="width:240px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search title or composer">
    <select class="form-select" style="width:160px" name="status" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach ($statuses as $s) : ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select>
    <button class="btn btn-outline-primary">Filter</button></form>
  <a class="btn btn-success" href="<?= site_url('admin/music/new') ?>"><i class="bi bi-plus-lg"></i> Add music</a>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Title</th><th>Composer</th><th>Uploader</th><th>Status</th><th class="text-center">★</th><th class="text-end">Downloads</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="7" class="text-center text-body-secondary py-4">No music found.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : $feat = in_array($r['is_featured'], [true, 't'], true); $base = site_url('admin/music/' . $r['id']); ?>
    <tr><td><b><?= esc($r['title']) ?></b></td><td><?= esc($r['composer'] ?? '—') ?></td><td class="small"><?= esc($r['uploader'] ?? '—') ?></td><td><?= status_badge($r['status']) ?></td>
      <td class="text-center"><button class="btn btn-sm js-act <?= $feat ? 'text-warning' : 'text-body-secondary' ?>" data-url="<?= $base ?>/feature" title="Toggle featured"><i class="bi <?= $feat ? 'bi-star-fill' : 'bi-star' ?>"></i></button></td>
      <td class="text-end"><?= number_format((int) $r['download_count']) ?></td>
      <td class="text-end text-nowrap">
        <?php if ($r['status'] === 'published') : ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= site_url('music/' . $r['slug']) ?>" title="View"><i class="bi bi-eye"></i></a>
          <button class="btn btn-sm btn-outline-dark js-act" data-url="<?= $base ?>/unpublish" data-confirm="Unpublish this song?">Unpublish</button>
        <?php else : ?><button class="btn btn-sm btn-success js-act" data-url="<?= $base ?>/publish">Publish</button><?php endif ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/edit"><i class="bi bi-pencil"></i></a>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= $base ?>/delete" data-confirm="Delete this song and hide it from the library?"><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
