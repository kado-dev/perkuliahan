<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->date('tanggal_lahir')->nullable();
            $table->string('foto')->nullable();
            $table->unique('nim');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropUnique(['nim']);
            $table->dropColumn(['tanggal_lahir', 'foto']);
        });
    }
};
