<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:620px" action="<?= site_url('admin/users/' . $u['id']) ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" maxlength="120" required value="<?= esc($u['name'], 'attr') ?>"><?= $fb('name') ?></div>
  <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?= esc($u['email'], 'attr') ?>" disabled></div>
  <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status" <?= $self ? 'disabled' : '' ?>><option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option></select>
    <?php if ($self) : ?><input type="hidden" name="status" value="active"><div class="form-text">You cannot suspend yourself.</div><?php endif ?><?= $fb('status') ?></div>
  <div class="mb-3"><label class="form-label">Roles</label><?php foreach ($allRoles as $r) : $can = in_array($r['slug'], $assignable, true) && ! $self; ?>
    <div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="<?= $r['slug'] ?>" id="r<?= $r['slug'] ?>" <?= in_array($r['slug'], $u['role_slugs'], true) ? 'checked' : '' ?> <?= $can ? '' : 'disabled' ?>><label class="form-check-label" for="r<?= $r['slug'] ?>"><?= esc($r['name']) ?><?= $can ? '' : ' <span class="text-body-secondary small">(locked)</span>' ?></label></div><?php endforeach ?></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="verified" value="1" id="ver" <?= $u['email_verified_at'] ? 'checked disabled' : '' ?>><label class="form-check-label" for="ver">Email verified<?= $u['email_verified_at'] ? ' on ' . date('M j, Y', strtotime($u['email_verified_at'])) : ' (tick to verify manually)' ?></label></div>
  <div class="d-flex gap-2"><button class="btn btn-success" type="submit">Save</button><a class="btn btn-link" href="<?= site_url('admin/users') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
