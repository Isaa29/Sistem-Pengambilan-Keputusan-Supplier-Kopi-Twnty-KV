<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Supplier extends Model
{
    protected $table = 'suppliers';

    protected $fillable = ['kode', 'nama', 'asal', 'kontak'];

    public function scores(): HasMany
    {
        return $this->hasMany(SupplierScore::class, 'supplier_id');
    }

    public function ranking(): HasOne
    {
        return $this->hasOne(Ranking::class, 'supplier_id');
    }
}
