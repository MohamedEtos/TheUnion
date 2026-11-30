<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PrintMaterial extends Model
{
    protected $fillable = ['name', 'meter_price', 'paper_width'];

    protected $casts = [
        'meter_price' => 'float',
        'paper_width' => 'float',
    ];

    public function setting(): HasOne
    {
        return $this->hasOne(PrintCalculatorSetting::class, 'print_material_id');
    }
}
