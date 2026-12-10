<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php helper(['ui', 'admin']); $all = array_sum($counts); ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card p-3"><div class="small text-body-secondary">All uploads</div><div class="fs-4 fw-bold"><?= number_format($all) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><div class="small text-body-secondary">Waiting for review</div><div class="fs-4 fw-bold text-warning"><?= number_format((int) ($counts['pending'] ?? 0)) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><div class="small text-body-secondary">Files stored</div><div class="fs-4 fw-bold"><?= number_format($fileCount) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><div class="small text-body-secondary">Storage used</div><div class="fs-4 fw-bold"><?= human_size($bytes) ?></div></div></div>
</div>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <form class="d-flex gap-2 flex-wrap" method="get"><input class="form-control" style="width:240px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search song, uploader or email">
    <select class="form-select" style="width:150px" name="status" onchange="this.form.submit()"><option value="">Any status</option><?php foreach ($statuses as $s) : ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= ucfirst($s) ?> (<?= (int) ($counts[$s] ?? 0) ?>)</option><?php endforeach ?></select>
    <select class="form-select" style="width:170px" name="by" onchange="this.form.submit()"><option value="">All sources</option><option value="contributors" <?= $by === 'contributors' ? 'selected' : '' ?>>Sent by contributors</option><option value="staff" <?= $by === 'staff' ? 'selected' : '' ?>>Added by staff</option></select>
    <button class="btn btn-outline-primary">Filter</button></form>
  <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="<?= site_url('admin/documents') ?>"><i class="bi bi-file-earmark-text"></i> All files</a><a class="btn btn-success" href="<?= site_url('admin/music/new') ?>"><i class="bi bi-plus-lg"></i> Add song</a></div>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Song</th><th>Uploaded by</th><th class="text-end">Files</th><th>Status</th><th>Updated</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="6" class="text-center text-body-secondary py-4">No uploads match.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?>
    <tr><td><b><?= esc($r['title']) ?></b><div class="small text-body-secondary"><?= esc($r['composer'] ?? 'No composer') ?></div></td>
      <td class="small"><?php if ($r['uid']) : ?><?= esc($r['uploader']) ?><div class="text-body-secondary"><?= esc($r['uploader_email']) ?></div><?php else : ?>—<?php endif ?></td>
      <td class="text-end small"><?= (int) $r['files'] ?><div class="text-body-secondary"><?= human_size((int) $r['bytes']) ?></div></td>
      <td><?= status_badge($r['status']) ?></td><td class="small text-body-secondary text-nowrap"><?= human_ago($r['updated_at']) ?></td>
      <td class="text-end text-nowrap">
        <?php if ($r['pending_sub'] && user_can('submissions.review')) : ?><a class="btn btn-sm btn-warning" href="<?= site_url('admin/submissions/' . $r['pending_sub']) ?>"><i class="bi bi-check2-square"></i> Review</a><?php endif ?>
        <?php if ($r['files']) : ?><a class="btn btn-sm btn-outline-secondary" title="Files of this song" href="<?= site_url('admin/documents') ?>?q=<?= urlencode($r['title']) ?>"><i class="bi bi-paperclip"></i></a><?php endif ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/music/' . $r['id'] . '/edit') ?>" title="Edit"><i class="bi bi-pencil"></i></a>
        <?php if ($r['status'] === 'published') : ?><button class="btn btn-sm btn-outline-secondary js-act" data-url="<?= site_url('admin/music/' . $r['id'] . '/unpublish') ?>" data-confirm="Hide this song from the public?" title="Unpublish"><i class="bi bi-eye-slash"></i></button>
        <?php elseif (in_array($r['status'], ['unpublished'], true)) : ?><button class="btn btn-sm btn-outline-success js-act" data-url="<?= site_url('admin/music/' . $r['id'] . '/publish') ?>" data-confirm="Publish this song?" title="Publish"><i class="bi bi-eye"></i></button><?php endif ?>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/music/' . $r['id'] . '/delete') ?>" data-confirm="Delete this upload and its files?" data-remove="tr" title="Delete"><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
