<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $qs = static fn(array $o) => '?' . http_build_query(array_filter($o, static fn($v) => $v !== '')); ?>
<div class="row g-3 mb-3">
  <?php foreach ([['Online now', $counts['online'], 'bi-broadcast', ['show' => 'online'], 'online'], ['Total users', $counts['total'], 'bi-people', [], ''], ['Active', $counts['active'], 'bi-check-circle', ['status' => 'active'], ''],
    ['Suspended', $counts['suspended'] ?? 0, 'bi-slash-circle', ['status' => 'suspended'], ''], ['Unverified email', $counts['unverified'] ?? 0, 'bi-envelope-exclamation', ['show' => 'unverified'], '']] as [$label, $n, $icon, $link, $id]) : ?>
    <div class="col-6 col-md"><a class="stat text-decoration-none text-body" href="<?= $qs($link) ?>"><i class="bi <?= $icon ?>"></i><div><div class="n" <?= $id ? 'id="onlineCount"' : '' ?>><?= (int) $n ?></div><div class="small text-body-secondary"><?= $label ?></div></div></a></div>
  <?php endforeach ?>
</div>

<div class="card p-3 mb-3" id="onlineCard">
  <div class="d-flex align-items-center gap-2 flex-wrap"><span class="online-dot"></span><b>Online now</b><span class="small text-body-secondary">(active in the last 5 minutes, signed-in users only)</span>
    <span class="ms-auto small text-body-secondary" id="onlineStamp"></span></div>
  <div class="d-flex flex-wrap gap-2 mt-2" id="onlineList">
    <?php if (! $online) : ?><span class="text-body-secondary small">Nobody else is online right now.</span><?php endif ?>
    <?php foreach ($online as $o) : ?><a class="chip text-decoration-none" href="<?= site_url('admin/users/' . $o['id'] . '/edit') ?>" title="<?= esc($o['email'], 'attr') ?>"><?= avatar_tag($o['name'], null, null, 20) ?> <?= esc($o['name']) ?> <span class="text-body-secondary small"><?= human_ago($o['last_seen_at']) ?></span></a><?php endforeach ?>
  </div>
</div>

<div class="d-flex gap-2 flex-wrap mb-3 align-items-center">
  <form class="d-flex gap-2 flex-wrap flex-grow-1" method="get"><input class="form-control" style="width:240px" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search name, email or phone">
    <select class="form-select" style="width:170px" name="role" onchange="this.form.submit()"><option value="">All roles</option><?php foreach ($roles as $r) : ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $r)) ?></option><?php endforeach ?></select>
    <select class="form-select" style="width:150px" name="status" onchange="this.form.submit()"><option value="">Any status</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option></select>
    <select class="form-select" style="width:170px" name="show" onchange="this.form.submit()"><option value="">Everyone</option><option value="online" <?= $flag === 'online' ? 'selected' : '' ?>>Online now</option><option value="unverified" <?= $flag === 'unverified' ? 'selected' : '' ?>>Email not verified</option></select>
    <button class="btn btn-outline-primary">Filter</button><?php if ($q || $role || $status || $flag) : ?><a class="btn btn-link" href="<?= site_url('admin/users') ?>">Clear</a><?php endif ?></form>
  <a class="btn btn-success" href="<?= site_url('admin/users/new') ?>"><i class="bi bi-person-plus"></i> Add user</a>
</div>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Name</th><th>Roles</th><th>Status</th><th>Email</th><th>Last seen</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php if (! $rows) : ?><tr><td colspan="6" class="text-center text-body-secondary py-4">No users match.</td></tr><?php endif ?>
  <?php foreach ($rows as $u) : ?><tr>
    <td><div class="d-flex align-items-center gap-2"><?= avatar_tag($u['name'], $u['avatar_at'] ? $u['id'] : null, $u['avatar_at'] ? (int) strtotime($u['avatar_at']) : null, 36) ?>
      <div><b><?= esc($u['name']) ?></b><div class="small text-body-secondary"><?= esc($u['email']) ?><?= $u['phone'] ? ' · ' . esc($u['phone']) : '' ?></div></div></div></td>
    <td class="small"><?= esc($u['roles'] ?: '—') ?></td><td><?= status_badge($u['status']) ?></td>
    <td><?= $u['email_verified_at'] ? '<i class="bi bi-check-circle-fill text-success" title="Verified"></i>' : '<i class="bi bi-dash-circle text-body-secondary" title="Not verified"></i>' ?></td>
    <td class="small"><?= $u['online'] ? '<span class="online-dot"></span>Online' : '<span class="offline-dot"></span>' . human_ago($u['last_seen_at'] ?: $u['last_login_at']) ?></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>" title="Edit"><i class="bi bi-pencil"></i></a>
      <?php if ($u['id'] !== session()->get('user_id')) : ?><button class="btn btn-sm btn-outline-danger js-act" data-url="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" data-confirm="Delete this user?" title="Delete"><i class="bi bi-trash"></i></button><?php endif ?></td></tr><?php endforeach ?>
  </tbody></table></div></div>
<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"><div class="small text-body-secondary"><?= (int) $total ?> user<?= $total === 1 ? '' : 's' ?></div><?= $pager ?></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><script>
// Keep the "online now" strip fresh while the page is open.
(function () {
  const url = <?= json_encode(site_url('admin/users/online')) ?>, list = document.getElementById('onlineList'), cnt = document.getElementById('onlineCount'), stamp = document.getElementById('onlineStamp');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  async function tick() {
    if (document.hidden) return;
    try {
      const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, credentials: 'same-origin' }); if (!r.ok) return;
      const d = await r.json(); cnt.textContent = d.count;
      list.innerHTML = d.users.length ? d.users.map(u => '<a class="chip text-decoration-none" href="' + <?= json_encode(site_url('admin/users')) ?> + '/' + encodeURIComponent(u.id) + '/edit" title="' + esc(u.email) + '">' + esc(u.name) + ' <span class="text-body-secondary small">' + esc(u.ago) + '</span></a>').join('') : '<span class="text-body-secondary small">Nobody else is online right now.</span>';
      stamp.textContent = 'updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch (e) {}
  }
  setInterval(tick, 60000);
})();
</script><?= $this->endSection() ?>
