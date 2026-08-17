<?php

namespace App\Controllers;

use App\Models\AdminModel;

class Admin extends BaseController
{
    public function index()
    {
        $model = new AdminModel();

        return view('admin/admin', [
            'admins' => $model->orderBy('username', 'ASC')->findAll(),
        ]);
    }

    public function simpan()
    {
        $model = new AdminModel();
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if (
            strlen($username) < 3
            || strlen($password) < 8
        ) {
            return redirect()->to('/admin')->with(
                'error',
                'Username minimal 3 karakter dan password minimal 8 karakter.'
            );
        }

        if ($model->where('username', $username)->first()) {
            return redirect()->to('/admin')->with(
                'error',
                'Username sudah digunakan.'
            );
        }

        $model->insert([
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/admin')->with(
            'success',
            'Administrator berhasil ditambahkan.'
        );
    }

    public function update()
    {
        $model = new AdminModel();
        $id = (int) $this->request->getPost('id');
        $username = trim((string) $this->request->getPost('username'));

        $data = [
            'username' => $username,
        ];

        $duplicate = $model->where('username', $username)
            ->where('id !=', $id)
            ->first();

        if ($username === '' || $duplicate) {
            return redirect()->to('/admin')->with(
                'error',
                $duplicate ? 'Username sudah digunakan.' : 'Username wajib diisi.'
            );
        }

        $password = (string) $this->request->getPost('password');

        if ($password !== '') {
            if (strlen($password) < 8) {
                return redirect()->to('/admin')->with(
                    'error',
                    'Password baru minimal 8 karakter.'
                );
            }

            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $model->update($id, $data);

        return redirect()->to('/admin')->with(
            'success',
            'Administrator berhasil diperbarui.'
        );
    }

    public function delete($id)
    {
        $model = new AdminModel();

        if ($model->countAll() <= 1) {
            return redirect()->to('/admin')->with(
                'error',
                'Administrator terakhir tidak dapat dihapus.'
            );
        }

        if ((int) session('admin_id') === (int) $id) {
            return redirect()->to('/admin')->with(
                'error',
                'Akun yang sedang digunakan tidak dapat dihapus.'
            );
        }

        $model->delete($id);

        return redirect()->to('/admin')->with(
            'success',
            'Administrator berhasil dihapus.'
        );
    }
}
