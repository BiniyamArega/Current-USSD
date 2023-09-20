<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountType extends Model
{
    use HasFactory;
    protected $fillable=['account_name','short_name','product_type','transfer_out','usage_type'];
}
