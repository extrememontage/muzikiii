<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="d-flex gap-2 flex-wrap mb-3" method="get"><input class="form-control" style="width:240px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search name or email">
  <select class="form-select" style="width:190px" name="role" onchange="this.form.submit()"><option value="">All roles</option><?php foreach ($roles as $r) : ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $r)) ?></option><?php endforeach ?></select><button class="btn btn-outline-primary">Filter</button></form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Name</th><th>Roles</th><th>Status</th><th>Email verified</th><th>Last login</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $u) : ?><tr><td><b><?= esc($u['name']) ?></b><div class="small text-body-secondary"><?= esc($u['email']) ?></div></td><td class="small"><?= esc($u['roles'] ?: '—') ?></td><td><?= status_badge($u['status']) ?></td>
    <td><?= $u['email_verified_at'] ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash-circle text-body-secondary"></i>' ?></td>
    <td class="small"><?= $u['last_login_at'] ? date('M j, Y', strtotime($u['last_login_at'])) : '—' ?></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
      <?php if ($u['id'] !== session()->get('user_id')) : ?><button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" data-confirm="Delete this user?"><i class="bi bi-trash"></i></button><?php endif ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="mt-3"><?= $pager ?></div>
<?= $this->endSection() ?>
