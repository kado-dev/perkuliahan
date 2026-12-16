<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $fillable = ['nim', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'foto'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    /** @return HasMany<Nilai, $this> */
    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    /** IPK = jumlah (bobot x SKS) dibagi jumlah SKS. */
    public function ipk(): float
    {
        $totalSks = $this->nilai->sum(fn (Nilai $n) => $n->mataKuliah->sks);

        if ($totalSks === 0) {
            return 0;
        }

        return round($this->nilai->sum(fn (Nilai $n) => $n->bobot * $n->mataKuliah->sks) / $totalSks, 2);
    }
}
