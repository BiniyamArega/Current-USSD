<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AirtimeDenomination extends Model
{
    use HasFactory;

    protected $fillable = ['denomination','count'];
}
