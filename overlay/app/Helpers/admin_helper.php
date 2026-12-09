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
