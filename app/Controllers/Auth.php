<?php

namespace App\Controllers;

use App\Models\AdminModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('login')) {
            return redirect()->to('/dashboard');
        }

        return view('admin/login');
    }

    public function process()
    {
        $model = new AdminModel();

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $user = $model->where('username', $username)->first();

        if ($user && password_verify($password, $user['password'])) {
            session()->regenerate();
            session()->set([
                'login' => true,
                'admin_id' => $user['id'],
                'username' => $user['username']
            ]);

            return redirect()->to('/dashboard');
        }

        return redirect()->back()
            ->withInput()
            ->with('error', 'Username atau password tidak sesuai.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
