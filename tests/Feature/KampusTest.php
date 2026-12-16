<?php

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\User;
use Database\Seeders\KampusSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('semua halaman kampus dapat dibuka', function (string $route) {
    $this->seed(KampusSeeder::class);

    $this->get(route($route))->assertOk();
})->with(['dashboard', 'mahasiswa.index', 'dosen.index', 'matakuliah.index', 'nilai.index']);

test('tamu tidak dapat membuka data mahasiswa', function () {
    auth()->logout();

    $this->get(route('mahasiswa.index'))->assertRedirect(route('login'));
});

test('mahasiswa dapat disimpan dengan foto, lalu diubah tanpa kehilangan foto', function () {
    Storage::fake('public');

    Livewire::test('pages::mahasiswa.index')
        ->call('tambah')
        ->set('nim', '2600009')
        ->set('nama', 'Eka Contoh')
        ->set('jenis_kelamin', 'P')
        ->set('tanggal_lahir', '2006-01-15')
        ->set('foto', UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'))
        ->call('simpan')
        ->assertHasNoErrors();

    $mhs = Mahasiswa::firstWhere('nim', '2600009');
    Storage::disk('public')->assertExists($mhs->foto);

    Livewire::test('pages::mahasiswa.index')
        ->call('edit', $mhs->id)
        ->set('nama', 'Eka Baru')
        ->call('simpan')
        ->assertHasNoErrors();

    expect($mhs->fresh()->foto)->toBe($mhs->foto);
});

test('file bukan gambar ditolak', function () {
    Storage::fake('public');

    Livewire::test('pages::mahasiswa.index')
        ->set('foto', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))
        ->call('simpan')
        ->assertHasErrors('foto');
});

test('dosen dapat ditambahkan', function () {
    Livewire::test('pages::dosen.index')
        ->set('nidn', '12345678')
        ->set('nama', 'Rina Contoh')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(Dosen::count())->toBe(1);
});

test('dosen pengampu tidak dapat dihapus', function () {
    $this->seed(KampusSeeder::class);

    Livewire::test('pages::dosen.index')->call('hapus', Dosen::first()->id);

    expect(Dosen::count())->toBe(2);
});

test('mata kuliah dapat ditambahkan', function () {
    $this->seed(KampusSeeder::class);

    Livewire::test('pages::matakuliah.index')
        ->set('kode', 'IF103')
        ->set('nama', 'Jaringan')
        ->set('sks', '3')
        ->set('semester', '4')
        ->set('dosen_id', (string) Dosen::first()->id)
        ->call('simpan')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('mata_kuliah', ['kode' => 'IF103']);
});

test('nilai ganda ditolak', function () {
    $this->seed(KampusSeeder::class);
    $ada = Nilai::first();

    Livewire::test('pages::nilai.index')
        ->set('mahasiswa_id', (string) $ada->mahasiswa_id)
        ->set('mata_kuliah_id', (string) $ada->mata_kuliah_id)
        ->set('tahun_akademik', $ada->tahun_akademik)
        ->set('angka', '80')
        ->call('simpan')
        ->assertHasErrors('mata_kuliah_id');
});

test('konversi huruf mengikuti batas skala', function (float $angka, string $huruf) {
    expect(Nilai::konversi($angka)[0])->toBe($huruf);
})->with([[85, 'A'], [84.99, 'B'], [70, 'B'], [60, 'C'], [50, 'D'], [49.99, 'E']]);

test('IPK dihitung berbobot SKS', function () {
    $this->seed(KampusSeeder::class);

    // Budi: A (4) x 3 SKS + B (3) x 2 SKS = 18 / 5 = 3.6
    expect(Mahasiswa::firstWhere('nim', '2600001')->load('nilai.mataKuliah')->ipk())->toBe(3.6);
});
