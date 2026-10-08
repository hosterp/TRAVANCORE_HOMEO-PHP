<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyStockTransferLine extends Model
{
    protected $fillable = ['pharmacy_stock_transfer_id', 'entry_stock_id', 'quantity', 'transfer_qty'];

    protected $casts = ['quantity' => 'float', 'transfer_qty' => 'float'];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(PharmacyStockTransfer::class, 'pharmacy_stock_transfer_id');
    }

    public function entryStock(): BelongsTo
    {
        return $this->belongsTo(EntryStock::class, 'entry_stock_id');
    }
}
