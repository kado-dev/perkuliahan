<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->string('tahun_akademik', 9);
            $table->decimal('angka', 5, 2);
            $table->timestamps();

            // Satu mahasiswa hanya punya satu nilai per mata kuliah per tahun akademik.
            $table->unique(['mahasiswa_id', 'mata_kuliah_id', 'tahun_akademik']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai');
    }
};
