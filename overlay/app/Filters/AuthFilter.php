<?php

namespace App\Filters;

use App\Libraries\SessionGuard;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (SessionGuard::check()) {
            return null;
        }
        if ($request->isAJAX()) {
            return service('response')->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Please log in to continue.']);
        }
        if ($request->is('get')) {
            session()->set('redirect_url', '/' . ltrim($request->getUri()->getPath(), '/'));
        }
        helper('notify');
        notify_info('Please log in to continue.');

        return redirect()->to('/login');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
