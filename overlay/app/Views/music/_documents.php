<?php helper('ui');
$labels = ['lyrics_pdf' => 'Lyrics PDF', 'sheet_music' => 'Sheet music', 'chord_sheet' => 'Chord sheet', 'notes' => 'Music notes', 'arrangement' => 'Arrangement', 'choir_practice' => 'Choir practice', 'other' => 'Other'];
$icons = ['pdf' => 'bi-file-earmark-pdf', 'doc' => 'bi-file-earmark-word', 'docx' => 'bi-file-earmark-word', 'odt' => 'bi-file-earmark-text', 'txt' => 'bi-file-earmark-text', 'jpg' => 'bi-file-earmark-image', 'jpeg' => 'bi-file-earmark-image', 'png' => 'bi-file-earmark-image'];
?>
<?php if (! $docs) : ?>
  <p class="text-body-secondary mb-0">No associated documents yet.</p>
<?php else : ?>
  <div class="list-group list-group-flush docs">
    <?php foreach ($docs as $d) : ?>
      <div class="list-group-item bg-transparent d-flex flex-wrap align-items-center gap-3">
        <i class="bi <?= $icons[$d['file_extension']] ?? 'bi-file-earmark' ?> fs-2 text-primary"></i>
        <div class="flex-grow-1">
          <div class="fw-semibold"><?= esc($d['document_title']) ?> <?= $d['visibility'] !== 'public' ? '<i class="bi bi-lock-fill small text-body-secondary" title="' . esc($d['visibility'], 'attr') . ' only"></i>' : '' ?></div>
          <div class="small text-body-secondary"><span class="tag"><?= esc($labels[$d['document_type']] ?? 'Other') ?></span> <?= strtoupper(esc($d['file_extension'])) ?> · <?= human_size((int) $d['file_size']) ?></div>
          <?php if ($d['description']) : ?><div class="small"><?= esc($d['description']) ?></div><?php endif ?>
        </div>
        <div class="d-flex gap-2">
          <?php if (in_array($d['file_extension'], ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true)) : ?><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= site_url('documents/' . $d['id'] . '/preview') ?>"><i class="bi bi-eye"></i> Preview</a><?php endif ?>
          <a class="btn btn-sm btn-primary" href="<?= site_url('documents/' . $d['id'] . '/download') ?>"><i class="bi bi-download"></i> Download</a>
        </div>
      </div>
    <?php endforeach ?>
  </div>
<?php endif ?>
