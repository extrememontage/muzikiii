<?php

namespace App\Libraries;

class AuthMailer
{
    /** Sends HTML mail; in development (or on failure) the message is also written to the log so links can be tested. */
    public function send(string $to, string $subject, string $html): bool
    {
        $email = service('email');
        $email->clear();
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($html);
        $ok = $email->send(false);

        if (! $ok || ENVIRONMENT === 'development') {
            log_message('info', "MAIL to {$to} | {$subject}\n" . preg_replace('~<a [^>]*href="([^"]+)"[^>]*>.*?</a>~', '$1', $html));
        }

        return $ok;
    }

    public function template(string $heading, string $body, string $buttonText, string $url): string
    {
        $h = esc($heading); $b = esc($body); $t = esc($buttonText); $u = esc($url, 'attr');

        return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;color:#0B2545">
<h2 style="color:#1677D2">{$h}</h2><p>{$b}</p>
<p><a href="{$u}" style="display:inline-block;background:#1677D2;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none">{$t}</a></p>
<p style="font-size:12px;color:#5b6b7f">If the button doesn't work, copy this link: {$u}<br>If you didn't request this, ignore this email.</p></div>
HTML;
    }
}
