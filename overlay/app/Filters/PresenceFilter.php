<?php

namespace App\Filters;

use App\Libraries\Presence;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Records that the signed-in person is active (at most once a minute) so the admin can see who is online. */
class PresenceFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        Presence::touch();

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
