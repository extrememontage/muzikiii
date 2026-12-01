<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="pt-5" style="max-width:760px"><h1 class="h2 fw-bold mb-3"><?= esc($title) ?></h1>
  <?php if (isset($html)) : ?><?= $html ?><?php else : foreach ($body as $p) : ?><p><?= esc($p) ?></p><?php endforeach; endif ?></div>
<?= $this->endSection() ?>
