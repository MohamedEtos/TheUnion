<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintInvoice extends Model
{
    protected $fillable = [
        'operation_number',
        'customer_id',
        'model_code',
        'status',
        'total',
        'queued_at',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'operation_number' => 'integer',
        'total' => 'float',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrintInvoiceItem::class);
    }
}
