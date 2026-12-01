<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php helper('ui'); $m = $music ?? []; $v = static fn(string $k) => esc($m[$k] ?? '', 'attr'); $fb = static fn(string $n) => '<div class="invalid-feedback" data-for="' . $n . '"></div>'; ?>
<form action="<?= $m ? site_url('admin/music/' . $m['id']) : site_url('admin/music') ?>" method="post" enctype="multipart/form-data" data-admin-form novalidate style="max-width:960px">
  <?= csrf_field() ?>
  <div class="card p-4 mb-3"><div class="row g-3">
    <div class="col-12"><label class="form-label">Title *</label><input class="form-control" name="title" maxlength="200" required value="<?= $v('title') ?>"><?= $fb('title') ?></div>
    <div class="col-md-6"><label class="form-label">Composer</label><input class="form-control" name="composer" maxlength="150" value="<?= $v('composer') ?>"><?= $fb('composer') ?></div>
    <div class="col-md-6"><label class="form-label">Artist</label><input class="form-control" name="artist" maxlength="150" value="<?= $v('artist') ?>"><?= $fb('artist') ?></div>
    <div class="col-md-4"><label class="form-label">Genre</label><select class="form-select" name="genre_id"><option value="">None</option><?php foreach ($genres as $g) : ?><option value="<?= $g['id'] ?>" <?= ($m['genre_id'] ?? '') === $g['id'] ? 'selected' : '' ?>><?= esc($g['name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-4"><label class="form-label">Language</label><select class="form-select" name="language"><?php foreach ($languages as $l) : ?><option <?= ($m['language'] ?? 'English') === $l ? 'selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select><?= $fb('language') ?></div>
    <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach ($statuses as $s) : ?><option value="<?= $s ?>" <?= ($m['status'] ?? 'draft') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?></select><?= $fb('status') ?></div>
    <div class="col-12"><label class="form-label">Categories</label><div class="d-flex flex-wrap gap-3"><?php foreach ($categories as $c) : ?><div class="form-check"><input class="form-check-input" type="checkbox" name="categories[]" value="<?= $c['id'] ?>" id="c<?= $c['id'] ?>" <?= in_array($c['id'], $selected, true) ? 'checked' : '' ?>><label class="form-check-label" for="c<?= $c['id'] ?>"><?= esc($c['name']) ?></label></div><?php endforeach ?></div><?= $fb('categories') ?></div>
    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= esc($m['description'] ?? '') ?></textarea></div>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" <?= in_array($m['is_featured'] ?? false, [true, 't'], true) ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured on the home page</label></div></div>
  </div></div>
  <div class="card p-4 mb-3"><label class="form-label fw-semibold">Lyrics</label><textarea class="form-control" name="lyrics" rows="12" style="font-family:Georgia,serif"><?= esc($m['lyrics'] ?? '') ?></textarea><?= $fb('lyrics') ?>
    <div class="form-text">Blank line between stanzas. Lines like "Verse 1" or "Chorus" become stanza labels.</div></div>
  <div class="card p-4 mb-3"><h2 class="h6 fw-bold mb-3">Files</h2><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Cover image (replaces current)</label><input class="form-control" type="file" name="cover" accept=".jpg,.jpeg,.png"><?= $fb('cover') ?></div>
    <div class="col-md-6"><label class="form-label">Lyrics document</label><input class="form-control" type="file" name="lyrics_file"><?= $fb('lyrics_file') ?></div>
    <div class="col-md-6"><label class="form-label">Sheet music</label><input class="form-control" type="file" name="sheet_file"><?= $fb('sheet_file') ?></div>
    <div class="col-md-6"><label class="form-label">Chord sheet</label><input class="form-control" type="file" name="chord_file"><?= $fb('chord_file') ?></div>
    <div class="col-md-8"><label class="form-label">Additional documents (multiple)</label><input class="form-control" type="file" name="extra_files[]" multiple><?= $fb('extra_files') ?></div>
    <div class="col-md-4"><label class="form-label">Visibility of new files</label><select class="form-select" name="visibility"><option value="public">Public</option><option value="members">Members only</option><option value="private">Private (staff)</option></select></div>
  </div>
  <?php if ($docs) : ?><hr><div class="fw-semibold mb-2">Current documents</div><?php foreach ($docs as $d) : ?>
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center border rounded p-2 mb-2"><span><i class="bi bi-file-earmark"></i> <?= esc($d['document_title']) ?> <span class="tag"><?= strtoupper(esc($d['file_extension'])) ?> · <?= human_size((int) $d['file_size']) ?></span> <span class="badge text-bg-light"><?= esc($d['visibility']) ?></span></span>
      <span class="d-flex gap-1"><?php if (in_array($d['file_extension'], ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true)) : ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= site_url('documents/' . $d['id'] . '/preview') ?>">Preview</a><?php endif ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('documents/' . $d['id'] . '/download') ?>">Download</a>
        <button type="button" class="btn btn-sm btn-outline-primary js-replace" data-url="<?= site_url('admin/documents/' . $d['id'] . '/replace') ?>">Replace</button>
        <button type="button" class="btn btn-sm btn-outline-danger js-act" data-remove=".border" data-confirm="Delete this document?" data-url="<?= site_url('admin/documents/' . $d['id'] . '/delete') ?>"><i class="bi bi-trash"></i></button></span></div>
  <?php endforeach; endif ?></div>
  <div class="d-flex gap-2 mb-5"><button class="btn btn-success" type="submit"><i class="bi bi-check2"></i> Save</button><a class="btn btn-link" href="<?= site_url('admin/music') ?>">Cancel</a></div>
</form>
<?= $this->endSection() ?>
