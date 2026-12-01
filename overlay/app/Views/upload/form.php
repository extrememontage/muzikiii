<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php helper('ui'); $m = $music ?? []; $v = static fn(string $k) => esc($m[$k] ?? '', 'attr');
$field = static fn(string $name) => '<div class="invalid-feedback" data-for="' . $name . '"></div>'; ?>
<div class="pt-4" style="max-width:860px">
  <h1 class="h2 fw-bold"><?= $m ? 'Edit upload' : 'Upload Music' ?></h1>
  <p class="text-body-secondary">Save a draft any time, then submit for approval when everything is ready. Reviewers publish approved songs.</p>
  <?php if ($m && $m['status'] === 'rejected') : ?><div class="alert alert-warning">This upload was returned. Please update it and submit again.</div><?php endif ?>

  <form id="upForm" action="<?= $m ? site_url('upload/' . $m['id']) : site_url('upload') ?>" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="card p-4 mb-3"><h2 class="h5 mb-3">Details</h2><div class="row g-3">
      <div class="col-12"><label class="form-label" for="title">Music title *</label><input class="form-control" id="title" name="title" maxlength="200" required value="<?= $v('title') ?>"><?= $field('title') ?></div>
      <div class="col-md-6"><label class="form-label" for="composer">Composer *</label><input class="form-control" id="composer" name="composer" list="composerList" maxlength="150" value="<?= $v('composer') ?>"><?= $field('composer') ?>
        <datalist id="composerList"><?php foreach ($composers as $n) : ?><option value="<?= esc($n, 'attr') ?>"><?php endforeach ?></datalist></div>
      <div class="col-md-6"><label class="form-label" for="artist">Artist or contributor</label><input class="form-control" id="artist" name="artist" list="artistList" maxlength="150" value="<?= $v('artist') ?>"><?= $field('artist') ?>
        <datalist id="artistList"><?php foreach ($artists as $n) : ?><option value="<?= esc($n, 'attr') ?>"><?php endforeach ?></datalist></div>
      <div class="col-md-4"><label class="form-label" for="category_id">Category *</label><select class="form-select" id="category_id" name="category_id"><option value="">Choose…</option>
        <?php foreach ($categories as $c) : ?><option value="<?= $c['id'] ?>" <?= ($m['category_id'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?></select><?= $field('category_id') ?></div>
      <div class="col-md-4"><label class="form-label" for="genre_id">Genre</label><select class="form-select" id="genre_id" name="genre_id"><option value="">None</option>
        <?php foreach ($genres as $g) : ?><option value="<?= $g['id'] ?>" <?= ($m['genre_id'] ?? '') === $g['id'] ? 'selected' : '' ?>><?= esc($g['name']) ?></option><?php endforeach ?></select></div>
      <div class="col-md-4"><label class="form-label" for="language">Lyrics language *</label><select class="form-select" id="language" name="language">
        <?php foreach ($languages as $l) : ?><option <?= ($m['language'] ?? 'English') === $l ? 'selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select><?= $field('language') ?></div>
      <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="2" maxlength="2000"><?= esc($m['description'] ?? '') ?></textarea><?= $field('description') ?></div>
    </div></div>

    <div class="card p-4 mb-3"><h2 class="h5 mb-1">Lyrics</h2>
      <p class="small text-body-secondary">Separate stanzas with a blank line. Start a stanza with a label such as "Verse 1" or "Chorus" and it will be styled in the booklet.</p>
      <textarea class="form-control" id="lyrics" name="lyrics" rows="12" maxlength="20000" style="font-family:Georgia,serif"><?= esc($m['lyrics'] ?? '') ?></textarea><?= $field('lyrics') ?>
      <div class="small text-body-secondary text-end mt-1"><span id="lyCount">0</span> / 20000</div></div>

    <div class="card p-4 mb-3"><h2 class="h5 mb-3">Files</h2><div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="cover">Cover image (JPG/PNG, max 5 MB)</label><input class="form-control" type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png" data-max="5" data-ext="jpg,jpeg,png"><?= $field('cover') ?></div>
      <div class="col-md-6"><label class="form-label" for="lyrics_file">Lyrics document</label><input class="form-control" type="file" id="lyrics_file" name="lyrics_file" accept=".pdf,.doc,.docx,.odt,.txt" data-max="20"><?= $field('lyrics_file') ?></div>
      <div class="col-md-6"><label class="form-label" for="sheet_file">Sheet music</label><input class="form-control" type="file" id="sheet_file" name="sheet_file" accept=".pdf,.jpg,.jpeg,.png" data-max="20"><?= $field('sheet_file') ?></div>
      <div class="col-md-6"><label class="form-label" for="chord_file">Chord sheet</label><input class="form-control" type="file" id="chord_file" name="chord_file" accept=".pdf,.txt,.doc,.docx,.odt" data-max="20"><?= $field('chord_file') ?></div>
      <div class="col-md-8"><label class="form-label" for="extra_files">Additional documents (up to 5)</label><input class="form-control" type="file" id="extra_files" name="extra_files[]" multiple accept=".pdf,.doc,.docx,.odt,.txt,.jpg,.jpeg,.png" data-max="20" data-count="5"><?= $field('extra_files') ?></div>
      <div class="col-md-4"><label class="form-label" for="visibility">Who can download</label><select class="form-select" id="visibility" name="visibility"><option value="public">Everyone</option><option value="members">Signed-in members</option></select></div>
      <div class="col-12 small text-body-secondary">Allowed: PDF, DOC, DOCX, ODT, TXT, JPG, PNG. Up to 20 MB each. New files are added to the song; uploading a new cover replaces the old one.</div>
      <?php if ($docs) : ?><div class="col-12"><div class="fw-semibold mb-1">Current documents</div>
        <?php foreach ($docs as $d) : ?><div class="d-flex justify-content-between align-items-center border rounded p-2 mb-1" data-doc="<?= $d['id'] ?>"><span><i class="bi bi-file-earmark"></i> <?= esc($d['document_title']) ?> <span class="tag"><?= strtoupper(esc($d['file_extension'])) ?> · <?= human_size((int) $d['file_size']) ?></span></span>
          <button type="button" class="btn btn-sm btn-outline-danger del-doc" data-url="<?= site_url('upload/documents/' . $d['id'] . '/delete') ?>"><i class="bi bi-trash"></i></button></div><?php endforeach ?></div><?php endif ?>
    </div></div>

    <div class="card p-4 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="authorized" name="authorized" value="1"><label class="form-check-label" for="authorized">I confirm that I own this material or am authorised to share it, and that it may be published on Mziki Library. *</label><?= $field('authorized') ?></div>
      <div class="small text-body-secondary mt-1">Required when submitting for approval.</div></div>

    <div class="progress mb-3 d-none" id="prog" style="height:8px"><div class="progress-bar" style="width:0%"></div></div>
    <div class="d-flex flex-wrap gap-2 mb-5">
      <button class="btn btn-outline-primary" type="submit" name="action" value="draft"><i class="bi bi-save"></i> Save draft</button>
      <button class="btn btn-success" type="submit" name="action" value="submit"><i class="bi bi-send"></i> Submit for approval</button>
      <a class="btn btn-link" href="<?= site_url('my-uploads') ?>">Cancel</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script src="<?= base_url('assets/js/upload.js') ?>"></script><?= $this->endSection() ?>
