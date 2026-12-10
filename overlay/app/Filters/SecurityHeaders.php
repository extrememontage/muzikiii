<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Adds a Content-Security-Policy, Permissions-Policy and (over HTTPS) HSTS to HTML pages.
 * File downloads and PDF previews are left alone so browser viewers keep working.
 * Scripts allow 'unsafe-inline' because pages carry small inline snippets; external scripts are limited to this site and jsDelivr.
 */
class SecurityHeaders implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null) {}

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do not advertise the PHP version.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        if ($request->isSecure()) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (stripos($response->getHeaderLine('Content-Type'), 'text/html') !== 0) {
            return $response;
        }

        return $response
            ->setHeader('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
                . "img-src 'self' data:; font-src 'self' data: https://cdn.jsdelivr.net; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'")
            ->setHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
    }
}
