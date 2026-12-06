<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PairwiseComparison extends Model
{
    protected $table = 'pairwise_comparisons';

    protected $fillable = ['criteria_id_1', 'criteria_id_2', 'nilai'];

    protected function casts(): array
    {
        return [
            'nilai' => 'float',
        ];
    }

    public function criteria1(): BelongsTo
    {
        return $this->belongsTo(Criteria::class, 'criteria_id_1');
    }

    public function criteria2(): BelongsTo
    {
        return $this->belongsTo(Criteria::class, 'criteria_id_2');
    }
}
