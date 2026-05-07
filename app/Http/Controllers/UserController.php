<?php
// app/Http/Controllers/UserController.php
namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;  // Import Crypt facade
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Encryption\DecryptException;

class UserController extends Controller
{
    /**
     * Tampilkan daftar user dengan info kelas.
     */
    public function index()
    {
        $users = User::with('kelas')->get();
        $title = 'Daftar Pengguna';

        // Dekripsi nama kelas untuk setiap user
        foreach ($users as $user) {
            if ($user->kelas && !empty($user->kelas->nama_kelas)) {
                try {
                    $user->kelas->nama_kelas = Crypt::decryptString($user->kelas->nama_kelas);
                } catch (DecryptException $e) {
                    Log::error('Gagal dekripsi nama_kelas', [
                        'kelas_id' => $user->kelas->id,
                        'user_id'  => $user->id,
                        'error'    => $e->getMessage(),
                    ]);
                    // Tampilkan placeholder jika dekripsi gagal
                    $user->kelas->nama_kelas = '[Data Kelas Rusak]';
                }
            }
        }

        return view('list_user', compact('users', 'title'));
    }

 /**
     * Tampilkan form tambah user dengan pilihan kelas.
     */
    public function create()
    {
        $kelas = Kelas::all();

        // Dekripsi setiap nama kelas untuk ditampilkan di dropdown
        foreach ($kelas as $kelasItem) {
            if ($kelasItem && !empty($kelasItem->nama_kelas)) {
                try {
                    $decryptedName = Crypt::decryptString($kelasItem->nama_kelas);
                    $kelasItem->nama_kelas = $decryptedName;
                } catch (DecryptException $e) {
                    Log::error('Gagal dekripsi nama_kelas di form create', [
                        'kelas_id' => $kelasItem->id,
                        'error'    => $e->getMessage(),
                    ]);
                    $kelasItem->nama_kelas = '[Data Kelas Rusak]';
                }
            }
        }

        return view('create_user', ['kelas' => $kelas]);
    }
}
