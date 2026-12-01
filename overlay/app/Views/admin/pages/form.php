<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $p = $p ?? []; $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form class="card p-4" style="max-width:820px" action="<?= $p ? site_url('admin/pages/' . $p['id']) : site_url('admin/pages') ?>" method="post" data-admin-form novalidate><?= csrf_field() ?>
  <div class="row g-3"><div class="col-md-7"><label class="form-label">Title *</label><input class="form-control" name="title" maxlength="200" required value="<?= esc($p['title'] ?? '', 'attr') ?>"><?= $fb('title') ?></div>
    <div class="col-md-5"><label class="form-label">Slug</label><input class="form-control" name="slug" maxlength="120" placeholder="auto from title" value="<?= esc($p['slug'] ?? '', 'attr') ?>"><?= $fb('slug') ?></div>
    <div class="col-12"><label class="form-label">Content</label><textarea class="form-control" name="body" rows="14"><?= esc($p['body'] ?? '') ?></textarea><?= $fb('body') ?>
      <div class="form-text">Plain text. Leave a blank line between paragraphs. Start a line with "## " for a heading. HTML is not allowed.</div></div>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="pub" <?= ! $p || in_array($p['is_published'], [true, 't'], true) ? 'checked' : '' ?>><label class="form-check-label" for="pub">Published</label></div></div></div>
  <div class="d-flex gap-2 mt-3"><button class="btn btn-success" type="submit">Save</button><a class="btn btn-link" href="<?= site_url('admin/pages') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
