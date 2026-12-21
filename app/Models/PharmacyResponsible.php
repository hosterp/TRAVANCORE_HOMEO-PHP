<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyResponsible extends Model
{
    protected $fillable = ['name', 'mobile', 'email', 'address', 'photo_path'];
}
