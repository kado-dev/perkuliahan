<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use Illuminate\Database\Seeder;

/** Data contoh (fiktif). Aman dijalankan berulang kali. */
class KampusSeeder extends Seeder
{
    public function run(): void
    {
        $andi = Dosen::updateOrCreate(['nidn' => '00000001'], ['nama' => 'Andi Contoh', 'email' => 'andi@example.com']);
        $sari = Dosen::updateOrCreate(['nidn' => '00000002'], ['nama' => 'Sari Contoh', 'email' => 'sari@example.com']);

        $web = MataKuliah::updateOrCreate(['kode' => 'IF101'], ['nama' => 'Pemrograman Web', 'sks' => 3, 'semester' => 3, 'dosen_id' => $andi->id]);
        $db = MataKuliah::updateOrCreate(['kode' => 'IF102'], ['nama' => 'Basis Data', 'sks' => 2, 'semester' => 3, 'dosen_id' => $sari->id]);

        $data = [
            ['2600001', 'Budi Contoh', 'L', '2006-03-12', 88, 75],
            ['2600002', 'Citra Contoh', 'P', '2006-07-01', 92, 90],
            ['2600003', 'Dewi Contoh', 'P', '2005-11-23', 65, 55],
        ];

        foreach ($data as [$nim, $nama, $jk, $lahir, $nilaiWeb, $nilaiDb]) {
            $mhs = Mahasiswa::updateOrCreate(['nim' => $nim], ['nama' => $nama, 'jenis_kelamin' => $jk, 'tanggal_lahir' => $lahir]);

            foreach ([[$web, $nilaiWeb], [$db, $nilaiDb]] as [$mk, $angka]) {
                Nilai::updateOrCreate(
                    ['mahasiswa_id' => $mhs->id, 'mata_kuliah_id' => $mk->id, 'tahun_akademik' => '2026/2027'],
                    ['angka' => $angka],
                );
            }
        }
    }
}
