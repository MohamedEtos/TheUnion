<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintInvoiceItem extends Model
{
    protected $fillable = [
        'print_invoice_id',
        'print_type',
        'meter_price',
        'paper_width',
        'waste_percent',
        'length',
        'width',
        'piece_area',
        'quantity',
        'print_with_waste',
        'press_cost',
        'unit_total',
        'grand_total',
        'is_confirmed',
        'status',
        'press_status',
        'image_path',
        'notes',
    ];

    protected $appends = ['image_url'];

    protected $casts = [
        'meter_price' => 'float',
        'paper_width' => 'float',
        'waste_percent' => 'float',
        'length' => 'float',
        'width' => 'float',
        'piece_area' => 'float',
        'quantity' => 'integer',
        'print_with_waste' => 'float',
        'press_cost' => 'float',
        'unit_total' => 'float',
        'grand_total' => 'float',
        'is_confirmed' => 'boolean',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PrintInvoice::class, 'print_invoice_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}
