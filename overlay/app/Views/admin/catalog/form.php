<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:620px" action="<?= $row ? site_url('admin/catalog/' . $type . '/' . $row['id']) : site_url('admin/catalog/' . $type) ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" maxlength="150" required value="<?= esc($row['name'] ?? '', 'attr') ?>"><?= $fb('name') ?></div>
  <div class="mb-3"><label class="form-label"><?= $type === 'genres' ? 'Description' : 'Biography' ?></label><textarea class="form-control" name="description" rows="5" maxlength="2000"><?= esc($row['description'] ?? '') ?></textarea><?= $fb('description') ?></div>
  <?php if ($c['active']) : ?><div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" <?= ! $row || in_array($row['is_active'], [true, 't'], true) ? 'checked' : '' ?>><label class="form-check-label" for="act">Enabled</label></div><?php endif ?>
  <div class="d-flex gap-2"><button class="btn btn-success" type="submit">Save</button><a class="btn btn-link" href="<?= site_url('admin/catalog/' . $type) ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
