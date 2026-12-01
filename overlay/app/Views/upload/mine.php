<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php $badge = ['draft' => 'secondary', 'pending' => 'warning', 'published' => 'success', 'rejected' => 'danger', 'unpublished' => 'dark']; ?>
<div class="pt-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><h1 class="h2 fw-bold mb-0">My Uploads</h1><a class="btn btn-success" href="<?= site_url('upload') ?>"><i class="bi bi-plus-lg"></i> New upload</a></div>
  <?php if (! $rows) : ?>
    <div class="card p-5 text-center text-body-secondary"><i class="bi bi-cloud-arrow-up fs-1"></i><p class="mt-2 mb-0">You haven't uploaded anything yet.</p></div>
  <?php else : ?>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Title</th><th>Status</th><th class="text-center">Docs</th><th>Updated</th><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $r) : $editable = in_array($r['status'], ['draft', 'rejected'], true); ?>
      <tr><td><b><?= esc($r['title']) ?></b><?php if ($r['status'] === 'rejected' && $r['review_notes']) : ?><div class="small text-danger">Reviewer: <?= esc($r['review_notes']) ?></div><?php endif ?></td>
        <td><span class="badge text-bg-<?= $badge[$r['status']] ?? 'secondary' ?>"><?= esc(ucfirst($r['status'])) ?></span></td>
        <td class="text-center"><?= (int) $r['docs'] ?></td><td class="small text-body-secondary"><?= date('M j, Y', strtotime($r['updated_at'])) ?></td>
        <td class="text-end text-nowrap">
          <?php if ($r['status'] === 'published') : ?><a class="btn btn-sm btn-outline-primary" href="<?= site_url('music/' . $r['slug']) ?>">View</a><?php endif ?>
          <?php if ($editable) : ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= site_url('upload/' . $r['id'] . '/edit') ?>">Edit</a>
            <button class="btn btn-sm btn-success act" data-url="<?= site_url('upload/' . $r['id'] . '/submit') ?>" data-kind="submit">Submit</button>
            <button class="btn btn-sm btn-outline-danger act" data-url="<?= site_url('upload/' . $r['id'] . '/delete') ?>" data-kind="delete"><i class="bi bi-trash"></i></button>
          <?php endif ?></td></tr>
    <?php endforeach ?></tbody></table></div></div>
  <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script src="<?= base_url('assets/js/upload.js') ?>"></script><?= $this->endSection() ?>
