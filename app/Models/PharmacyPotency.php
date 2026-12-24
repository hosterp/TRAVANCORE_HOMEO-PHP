<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyPotency extends Model implements AuditableContract
{
    use Auditable;
    use SoftDeletes;

    protected $fillable = ['name'];

    /**
     * True when this potency appears on stock/invoice/order (or related) rows.
     */
    public function isLinkedToTransactions(): bool
    {
        $id = (int) $this->getKey();
        if ($id <= 0) {
            return false;
        }

        foreach ($this->usageTables() as $table) {
            if (DB::table($table)->where('potency_id', $id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function usageTables(): array
    {
        return [
            'customer_invoice_lines',
            'supplier_invoice_lines',
            'entry_stocks',
            'purchase_order_lines',
            'purchase_orders',
            'pharmacy_stock_in_lines',
            'pharmacy_enquiry_lines',
            'pharmacy_group_potency_links',
            'pharmacy_group_product_links',
            'customer_group_discount_lines',
            'supplier_discount_lines',
            'supplier_additional_discounts',
        ];
    }
}
