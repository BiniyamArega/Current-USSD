<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;
    CONST DSTV = 'DSTV';
    CONST CANAL = 'CANAL';
    CONST ETHSWITCH = 'ETHSWITCH';
    CONST WEBSPRIX = 'WEBSPRIX';
    CONST WEBIRR = 'WEBIRR';
    CONST UNICASH = 'UNICASH';
    CONST DERASH = 'DERASH';
    CONST GUZOGO = 'GUZOGO';
    CONST LIYUBUS = 'LIYUBUS';
    CONST ETAIRFLY = 'ETAIRFLY';

    protected $fillable = ['display_order','service_provider','provider_short_name','vendor_code','service_call'];

}
