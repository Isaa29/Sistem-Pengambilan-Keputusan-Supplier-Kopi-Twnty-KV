<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ranking extends Model
{
    protected $table = 'rankings';

    protected $fillable = ['supplier_id', 'skor', 'peringkat'];

    protected function casts(): array
    {
        return [
            'skor' => 'float',
            'peringkat' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}
