<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class PharmacyCompany extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = ['name'];
}
