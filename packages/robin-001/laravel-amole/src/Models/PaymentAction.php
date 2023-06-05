<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentAction extends Model
{
    use HasFactory,SoftDeletes;
    const SALE ='01';
    const  DEPOSIT = '02';
    const  REFUND = '03';
    const WITHDRAWAL ='05';
    const AUTHORIZATION ='09';
    const AIRTIME_TOPUP ='20';
    const BILL_LOOKUP ='30';
    const BILL_PAYMENT ='31';

    protected $fillable = ['name','amole_code'];
}
