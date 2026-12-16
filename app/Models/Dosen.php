<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    protected $table = 'dosen';

    protected $fillable = ['nidn', 'nama', 'email'];

    /** @return HasMany<MataKuliah, $this> */
    public function mataKuliah(): HasMany
    {
        return $this->hasMany(MataKuliah::class);
    }
}
