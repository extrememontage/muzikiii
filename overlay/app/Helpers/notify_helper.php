<?php

/**
 * Flash helpers. Messages are shown with Notiflix by app/Views/partials/notify.php
 * Usage: helper('notify'); notify_success('Saved'); return redirect()->back();
 */
function notify(string $type, string $message): void
{
    $all   = session()->getFlashdata('notify') ?? [];
    $all[] = ['type' => $type, 'message' => $message];
    session()->setFlashdata('notify', $all);
}
function notify_success(string $m): void { notify('success', $m); }
function notify_error(string $m): void   { notify('failure', $m); }
function notify_warning(string $m): void { notify('warning', $m); }
function notify_info(string $m): void    { notify('info', $m); }
