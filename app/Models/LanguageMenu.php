<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LanguageMenu extends Model
{
    use HasFactory;
    protected $fillable=['id','menu_id','text','language_id'];
}
