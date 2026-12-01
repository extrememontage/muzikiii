<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-success" href="<?= site_url('admin/categories/new') ?>"><i class="bi bi-plus-lg"></i> Add category</a></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th style="width:70px">Image</th><th>Name</th><th>Slug</th><th class="text-center">Songs</th><th class="text-center">Order</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r) : $on = in_array($r['is_active'], [true, 't'], true); $base = site_url('admin/categories/' . $r['id']); ?>
    <tr><td><?php if (pg_bool($r['has_image'])) : ?><img src="<?= site_url('category-image/' . $r['slug']) ?>" alt="" width="48" height="48" class="rounded" style="object-fit:cover"><?php else : ?><span class="text-body-secondary">—</span><?php endif ?></td>
      <td><b><?= esc($r['name']) ?></b><div class="small text-body-secondary"><?= esc(mb_strimwidth((string) $r['description'], 0, 70, '…')) ?></div></td><td class="small"><?= esc($r['slug']) ?></td>
      <td class="text-center"><?= (int) $r['songs'] ?></td><td class="text-center"><?= (int) $r['sort_order'] ?></td><td><?= status_badge($on ? 'active' : 'suspended') ?></td>
      <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-secondary js-act" data-url="<?= $base ?>/toggle"><?= $on ? 'Disable' : 'Enable' ?></button>
        <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/edit"><i class="bi bi-pencil"></i></a>
        <button class="btn btn-sm btn-outline-danger js-act" data-url="<?= $base ?>/delete" data-confirm="Delete this category? Songs keep their other categories."><i class="bi bi-trash"></i></button></td></tr>
  <?php endforeach ?></tbody></table></div></div>
<?= $this->endSection() ?>
