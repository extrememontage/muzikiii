<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<ul class="nav nav-pills mb-3"><?php foreach ($statuses as $s) : ?><li class="nav-item"><a class="nav-link <?= $st === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucwords(str_replace('_', ' ', $s)) ?></a></li><?php endforeach ?></ul>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Song</th><th>Submitted by</th><th>Status</th><th>Submitted</th><th>Reviewer</th><th class="text-end"></th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="6" class="text-center text-body-secondary py-4">Nothing here.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><td><b><?= esc($r['title']) ?></b></td><td><?= esc($r['submitter']) ?></td><td><?= status_badge($r['status']) ?></td>
    <td class="small"><?= date('M j, Y', strtotime($r['created_at'])) ?></td><td class="small"><?= esc($r['reviewer'] ?? '—') ?></td>
    <td class="text-end"><a class="btn btn-sm btn-primary" href="<?= site_url('admin/submissions/' . $r['id']) ?>"><?= $r['status'] === 'pending' ? 'Review' : 'View' ?></a></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
