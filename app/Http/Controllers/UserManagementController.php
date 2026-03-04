<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = [
            [
                'nama' => 'Fikri',
                'npm' => '2317051061',
                'jurusan' => 'Ilmu Komputer',
                'prodi' => 'S1 Ilmu Komputer'
            ],
            [
                'nama' => 'Ilham',
                'npm' => '2317051071',
                'jurusan' => 'Teknik Informatika',
                'prodi' => 'S1 Teknik Informatika'
            ],
            [
                'nama' => 'David',
                'npm' => '2217051063',
                'jurusan' => 'Sistem Informasi',
                'prodi' => 'S1 Sistem Informasi'
            ],
            [
                'nama' => 'Rofiq',
                'npm' => '2217051064',
                'jurusan' => 'Sistem Informasi',
                'prodi' => 'S1 Sistem Informasi'
            ]
        ];
        return view('user-management', compact('users'));
    }
}
