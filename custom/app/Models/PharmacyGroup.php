<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PharmacyGroup extends Model
{
    protected $fillable = ['name', 'hsn', 'type', 'tax'];

    protected function casts(): array
    {
        return [
            'tax' => 'float',
        ];
    }

    public const ALLOWED_TAXES = [5.0, 12.0, 18.0];

    protected static function booted(): void
    {
        static::saving(function (self $group) {
            $tax = round((float) $group->tax, 2);
            if (! in_array($tax, self::ALLOWED_TAXES, true)) {
                throw ValidationException::withMessages([
                    'tax' => 'Group tax must be 5%, 12%, or 18% only.',
                ]);
            }
            $group->tax = $tax;
        });
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(PharmacyMedicine::class, 'pharmacy_group_id');
    }

    public function productLinks(): HasMany
    {
        return $this->hasMany(PharmacyGroupProductLink::class, 'pharmacy_group_id');
    }

    public function potencyLinks(): HasMany
    {
        return $this->hasMany(PharmacyGroupPotencyLink::class, 'pharmacy_group_id');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'mrp' => 'MRP Tax',
            default => 'Rate Tax',
        };
    }
}
