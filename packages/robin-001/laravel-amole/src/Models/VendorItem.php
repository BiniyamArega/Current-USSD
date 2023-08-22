<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorItem extends Model
{
    use HasFactory;
    protected $fillable = ['vendor_code','display_order','name','code','monthly_price','yearly_price'];
}
