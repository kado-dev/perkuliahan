<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $angka
 * @property-read string $huruf
 * @property-read int $bobot
 * @property-read MataKuliah $mataKuliah
 */
class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = ['mahasiswa_id', 'mata_kuliah_id', 'tahun_akademik', 'angka'];

    /** Batas bawah => [huruf, bobot]. Sesuaikan dengan pedoman akademik kampus. */
    public const SKALA = [
        85 => ['A', 4],
        70 => ['B', 3],
        60 => ['C', 2],
        50 => ['D', 1],
        0 => ['E', 0],
    ];

    /** @return array{string, int} */
    public static function konversi(float $angka): array
    {
        foreach (self::SKALA as $batas => $hasil) {
            if ($angka >= $batas) {
                return $hasil;
            }
        }

        return ['E', 0];
    }

    /** @return Attribute<string, never> */
    protected function huruf(): Attribute
    {
        return Attribute::get(fn () => self::konversi((float) $this->angka)[0]);
    }

    /** @return Attribute<int, never> */
    protected function bobot(): Attribute
    {
        return Attribute::get(fn () => self::konversi((float) $this->angka)[1]);
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }
}
