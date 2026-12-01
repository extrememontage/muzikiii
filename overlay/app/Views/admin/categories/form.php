<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $c = $c ?? []; $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:640px" action="<?= $c ? site_url('admin/categories/' . $c['id']) : site_url('admin/categories') ?>" method="post" enctype="multipart/form-data" data-admin-form novalidate><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" maxlength="100" required value="<?= esc($c['name'] ?? '', 'attr') ?>"><?= $fb('name') ?></div>
  <div class="mb-3"><label class="form-label">Slug</label><input class="form-control" name="slug" maxlength="120" placeholder="auto-generated from the name" value="<?= esc($c['slug'] ?? '', 'attr') ?>"><?= $fb('slug') ?></div>
  <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3" maxlength="1000"><?= esc($c['description'] ?? '') ?></textarea><?= $fb('description') ?></div>
  <div class="row g-3 mb-3"><div class="col-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" value="<?= (int) ($c['sort_order'] ?? 0) ?>"><?= $fb('sort_order') ?></div>
    <div class="col-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" <?= ! $c || in_array($c['is_active'], [true, 't'], true) ? 'checked' : '' ?>><label class="form-check-label" for="act">Enabled</label></div></div></div>
  <div class="mb-3"><label class="form-label">Image (JPG/PNG, max 2 MB)</label><input class="form-control" type="file" name="image" accept=".jpg,.jpeg,.png"><?= $fb('image') ?>
    <?php if ($c && pg_bool($c['has_image'])) : ?><div class="d-flex align-items-center gap-3 mt-2"><img src="<?= site_url('category-image/' . $c['slug']) ?>" width="64" height="64" class="rounded" style="object-fit:cover" alt=""><div class="form-check"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rm"><label class="form-check-label" for="rm">Remove image</label></div></div><?php endif ?></div>
  <div class="d-flex gap-2"><button class="btn btn-success" type="submit">Save</button><a class="btn btn-link" href="<?= site_url('admin/categories') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
