<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 mb-3" method="get"><input class="form-control" style="width:300px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search action, user or IP"><button class="btn btn-outline-primary">Search</button></form>
<div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
  <thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th><th>Details</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="6" class="text-center text-body-secondary py-4">No activity found.</td></tr><?php endif ?>
  <?php foreach ($rows as $r) : ?><tr><td class="small text-nowrap"><?= date('M j, Y H:i', strtotime($r['created_at'])) ?></td><td><?= esc($r['user_name'] ?? 'Guest') ?></td><td><code><?= esc($r['action']) ?></code></td><td class="small"><?= esc($r['entity_type'] ?? '') ?></td><td class="small"><?= esc($r['ip_address'] ?? '') ?></td>
    <td class="small text-body-secondary"><?= esc(mb_strimwidth((string) $r['metadata'], 0, 90, '…')) ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
