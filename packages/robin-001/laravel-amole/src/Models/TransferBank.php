<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransferBank extends Model
{
    use HasFactory;
    protected $fillable = ['bank_name','bank_id','institution_id','transfer_enabled'];
}