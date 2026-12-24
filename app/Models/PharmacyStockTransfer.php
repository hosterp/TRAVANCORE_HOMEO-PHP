<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyStockTransfer extends Model implements AuditableContract
{
    use Auditable;

    public const STATE_DRAFT = 'draft';

    public const STATE_READY = 'ready';

    public const STATE_DONE = 'done';

    public const STATE_CANCELLED = 'cancelled';

    protected $fillable = [
        'name',
        'date',
        'from_rack_id',
        'to_rack_id',
        'state',
        'note',
        'from_office_key',
        'to_office_key',
        'to_office_rack_name',
    ];

    public function isCrossOffice(): bool
    {
        $from = (string) ($this->from_office_key ?: 'main');
        $to = (string) ($this->to_office_key ?: $from);

        return $from !== $to;
    }

    protected $casts = ['date' => 'date'];

    public function fromRack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'from_rack_id');
    }

    public function toRack(): BelongsTo
    {
        return $this->belongsTo(PharmacyRack::class, 'to_rack_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PharmacyStockTransferLine::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->normalizedState(), [self::STATE_DRAFT, self::STATE_READY], true);
    }

    public function isDone(): bool
    {
        return in_array($this->normalizedState(), [self::STATE_DONE, 'transferred'], true);
    }

    public function isCancelled(): bool
    {
        return $this->normalizedState() === self::STATE_CANCELLED;
    }

    public function normalizedState(): string
    {
        return strtolower((string) ($this->state ?: self::STATE_DRAFT));
    }

    public function statusLabel(): string
    {
        return match ($this->normalizedState()) {
            self::STATE_READY => 'Ready',
            self::STATE_DONE, 'transferred' => 'Done',
            self::STATE_CANCELLED => 'Cancelled',
            default => 'Draft',
        };
    }
}
