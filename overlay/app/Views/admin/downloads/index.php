<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="get">
  <div><label class="form-label small mb-0">From</label><input class="form-control" type="date" name="from" value="<?= esc($from, 'attr') ?>"></div>
  <div><label class="form-label small mb-0">To</label><input class="form-control" type="date" name="to" value="<?= esc($to, 'attr') ?>"></div>
  <div><label class="form-label small mb-0">Song</label><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Title contains"></div>
  <button class="btn btn-outline-primary">Apply</button>
  <a class="btn btn-success" href="<?= site_url('admin/downloads/export') . '?' . http_build_query(['from' => $from, 'to' => $to, 'q' => $q]) ?>"><i class="bi bi-filetype-csv"></i> Export CSV</a>
  <span class="ms-auto small text-body-secondary"><?= number_format($total) ?> downloads</span></form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>When</th><th>Song</th><th>Document</th><th>User</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="4" class="text-center text-body-secondary py-4">No downloads in this period.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><td class="small"><?= date('M j, Y H:i', strtotime($r['created_at'])) ?></td><td><a class="text-decoration-none" href="<?= site_url('music/' . $r['slug']) ?>"><?= esc($r['title']) ?></a></td><td class="small"><?= esc($r['document_title'] ?? 'Lyrics PDF / ZIP') ?></td><td class="small"><?= esc($r['user_name'] ?? 'Guest') ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
