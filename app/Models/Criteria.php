<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criteria extends Model
{
    protected $table = 'criterias';

    protected $fillable = ['kode', 'nama', 'tipe', 'bobot'];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
        ];
    }

    public function scores(): HasMany
    {
        return $this->hasMany(SupplierScore::class, 'criteria_id');
    }

    public function comparisonsAsFirst(): HasMany
    {
        return $this->hasMany(PairwiseComparison::class, 'criteria_id_1');
    }

    public function comparisonsAsSecond(): HasMany
    {
        return $this->hasMany(PairwiseComparison::class, 'criteria_id_2');
    }
}
