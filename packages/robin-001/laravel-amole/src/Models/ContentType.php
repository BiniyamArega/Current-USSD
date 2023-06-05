<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentType extends Model
{
    use HasFactory;

    protected $fillable=['display_order','content_type_id','name'];

    public function categories(){
        return $this->hasMany(ContentCategory::class);
    }
}
