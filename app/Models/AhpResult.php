<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AhpResult extends Model
{
    protected $table = 'ahp_results';

    protected $fillable = ['cr', 'ci', 'lambda_max', 'is_consistent'];

    protected function casts(): array
    {
        return [
            'cr' => 'float',
            'ci' => 'float',
            'lambda_max' => 'float',
            'is_consistent' => 'boolean',
        ];
    }
}
