<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $sks
 */
class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $fillable = ['kode', 'nama', 'sks', 'semester', 'dosen_id'];

    /** @return BelongsTo<Dosen, $this> */
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    /** @return HasMany<Nilai, $this> */
    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
