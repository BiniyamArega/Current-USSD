<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorEnterprise extends Model
{
    use HasFactory;

    protected $fillable = ['display_order','enterprise_name','enterprise_code'];
}
