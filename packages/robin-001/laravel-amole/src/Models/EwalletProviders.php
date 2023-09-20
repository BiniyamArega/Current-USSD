<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EwalletProviders extends Model
{
    use HasFactory;
    protected $fillable = ['display_order','service_provider','provider_short_name','vendor_code'];
    
}