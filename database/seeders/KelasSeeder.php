<?php
// database/seeders/KelasSeeder.php
namespace Database\Seeders;

use App\Models\Kelas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;  // Jangan lupa!

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        $data = ['Kelas A', 'Kelas B', 'Kelas C', 'Kelas D'];

        // Hapus data lama sebelum seeding
        Kelas::truncate();

        foreach ($data as $kelas) {
            Kelas::create([
                // Enkripsi nama kelas sebelum disimpan
                'nama_kelas' => Crypt::encryptString($kelas),
            ]);
        }

        $this->command->info('KelasSeeder: ' . count($data) . ' kelas berhasil di-seed dan dienkripsi.');
    }
}


