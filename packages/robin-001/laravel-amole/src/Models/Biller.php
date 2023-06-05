<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Biller extends Model
{
    use HasFactory;
    CONST DSTV = 'DSTV';
    CONST ETAIR = 'ETAIR';
    CONST CONTENT = 'CONTENT';
    CONST BSP = 'BSP';
    CONST CANAL = 'CANAL';
    CONST WEBSPRIX = 'WEBSPRIX';
    CONST TRAFFIC = 'TRAFFIC';

    protected $fillable = ['type','display_order','service_provider','biller_id','label1','label2','allow_partial','fee_amount','fee_percentage','active'];

}
