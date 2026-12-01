<?php

namespace App\Filters;

use App\Libraries\SessionGuard;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Usage: ['filter' => 'perm:catalog.manage'] (any listed permission). super_admin always passes. */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! SessionGuard::check()) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Please log in to continue.']);
            }
            session()->set('redirect_url', '/' . ltrim($request->getUri()->getPath(), '/'));

            return redirect()->to('/login');
        }
        if (in_array('super_admin', (array) session()->get('roles'), true) || array_intersect((array) session()->get('perms'), (array) $arguments)) {
            return null;
        }

        return $request->isAJAX()
            ? service('response')->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'You do not have permission to do that.'])
            : service('response')->setStatusCode(403)->setBody('Forbidden');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
