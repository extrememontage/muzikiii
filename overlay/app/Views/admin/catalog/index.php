<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="d-flex gap-2" method="get"><input class="form-control" style="width:240px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search name"><button class="btn btn-outline-primary">Search</button></form>
  <a class="btn btn-success" href="<?= site_url('admin/catalog/' . $type . '/new') ?>"><i class="bi bi-plus-lg"></i> Add <?= strtolower($c['label']) ?></a>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Name</th><th><?= $type === 'genres' ? 'Description' : 'Biography' ?></th><th class="text-center">Songs</th><?php if ($c['active']) : ?><th>Status</th><?php endif ?><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="5" class="text-center text-body-secondary py-4">Nothing here yet.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : $base = site_url('admin/catalog/' . $type . '/' . $r['id']); ?>
    <tr><td><b><?= esc($r['name']) ?></b><div class="small text-body-secondary"><?= esc($r['slug']) ?></div></td><td class="small"><?= esc(mb_strimwidth((string) $r['description'], 0, 80, '…')) ?></td><td class="text-center"><?= (int) $r['songs'] ?></td>
      <?php if ($c['active']) : ?><td><?= status_badge(in_array($r['is_active'], [true, 't'], true) ? 'active' : 'suspended') ?></td><?php endif ?>
      <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/edit"><i class="bi bi-pencil"></i></a>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= $base ?>/delete" data-confirm="Delete this <?= strtolower($c['label']) ?>? Songs keep showing the name."><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
