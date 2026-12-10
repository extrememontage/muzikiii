<?php

function admin_pending_count(): int
{
    return \Config\Database::connect()->table('upload_submissions')->where('status', 'pending')->countAllResults();
}

function status_badge(string $status): string
{
    $c = ['draft' => 'secondary', 'pending' => 'warning', 'published' => 'success', 'rejected' => 'danger', 'unpublished' => 'dark', 'approved' => 'success',
        'changes_requested' => 'info', 'active' => 'success', 'suspended' => 'danger', 'paid' => 'success', 'failed' => 'danger'][$status] ?? 'secondary';

    return '<span class="badge text-bg-' . $c . '">' . esc(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function is_admin_role(): bool
{
    return (bool) array_intersect((array) session()->get('roles'), ['super_admin', 'administrator']);
}

function is_super_admin(): bool
{
    return in_array('super_admin', (array) session()->get('roles'), true);
}

function user_can(string $perm): bool
{
    return in_array('super_admin', (array) session()->get('roles'), true) || in_array($perm, (array) session()->get('perms'), true);
}

/** True for Super Admin and for anyone holding at least one permission that opens an admin menu item. */
function has_admin_access(): bool
{
    if (in_array('super_admin', (array) session()->get('roles'), true)) {
        return true;
    }

    return (bool) array_intersect((array) session()->get('perms'), ['music.edit', 'documents.manage', 'submissions.review', 'music.feature', 'categories.manage', 'catalog.manage',
        'reports.view', 'donations.manage', 'logs.view', 'users.manage', 'roles.manage', 'settings.manage']);
}

/** "just now", "5 min ago", "3 h ago", "Dec 9" for a database timestamp. */
function human_ago(?string $dt): string
{
    // Timestamps are stored as plain local times; drop any UTC offset PostgreSQL appends so PHP and the database agree.
    if (! $dt || ($t = strtotime(substr($dt, 0, 19))) === false) {
        return 'never';
    }
    $d = time() - $t;
    if ($d < 60) { return 'just now'; }
    if ($d < 3600) { return intdiv($d, 60) . ' min ago'; }
    if ($d < 86400) { return intdiv($d, 3600) . ' h ago'; }
    if ($d < 86400 * 7) { return intdiv($d, 86400) . ' d ago'; }

    return date('M j, Y', $t);
}
