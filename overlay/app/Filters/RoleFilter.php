<?php

namespace App\Filters;

use App\Libraries\SessionGuard;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Usage: ['filter' => 'role:administrator,editor']. super_admin always passes. */
class RoleFilter implements FilterInterface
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
        $roles = (array) session()->get('roles');
        if (in_array('super_admin', $roles, true) || array_intersect($roles, (array) $arguments)) {
            return null;
        }
        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'You do not have permission to do that.']);
        }

        return service('response')->setStatusCode(403)->setBody('Forbidden');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
