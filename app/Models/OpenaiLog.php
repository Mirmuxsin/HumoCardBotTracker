<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpenaiLog extends Model
{
    protected $fillable = ['tokens_used', 'cost', 'model', 'prompt', 'response'];

    protected $casts = [
        'cost' => 'decimal:6',
    ];
}
