<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['mobile_tel','first_name','second_name','third_name','email','city','address1','address2','id_number','loyalty_id_number','country','ext_key1','ext_key2','ext_key3','pin_status','language'];
}
