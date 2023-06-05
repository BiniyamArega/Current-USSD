<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillerItem extends Model
{
    use HasFactory;
    protected $fillable = ['biller_id','display_order','name','code','monthly_price','yearly_price'];
}
