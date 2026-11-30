<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintCalculatorSetting extends Model
{
    protected $fillable = [
        'print_material_id',
        'meter_price',
        'paper_width',
        'waste_percent',
        'enable_press',
        'press_condition_type',
        'press_threshold',
        'press_price_above',
        'press_price_below',
    ];

    protected $casts = [
        'meter_price' => 'float',
        'paper_width' => 'float',
        'waste_percent' => 'float',
        'enable_press' => 'boolean',
        'press_threshold' => 'float',
        'press_price_above' => 'float',
        'press_price_below' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'print_material_id');
    }
}
