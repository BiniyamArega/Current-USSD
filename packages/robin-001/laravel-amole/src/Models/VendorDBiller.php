<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorDBiller extends Model
{
    use HasFactory;

    protected $fillable = ['display_order','biller_name','biller_id'];
}
