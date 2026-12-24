<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyStockTransferLine extends Model implements AuditableContract
{
    use Auditable;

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
