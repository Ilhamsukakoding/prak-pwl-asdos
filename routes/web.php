<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserManagementController;

Route::get('/user-management', [UserManagementController::class, 'index']);
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function ($users = [
    [
        'nama' => 'Fikri',
        'npm' => '2317051061',
        'jurusan' => 'Ilmu Komputer',
        'prodi' => 'S1 Ilmu Komputer'
    ]]) {
    return view('user-management', compact('users'));
});
