<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    protected $fillable=['merchant_name','merchant_name_short','device_id','cash_till_number','sim_card_number','active','agent_pin'];
}
