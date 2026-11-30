<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintMaterial extends Model
{
    protected $fillable = ['name', 'meter_price', 'paper_width'];

    protected $casts = [
        'meter_price' => 'float',
        'paper_width' => 'float',
    ];
}
