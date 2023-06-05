<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentCategory extends Model
{
    use HasFactory;

    protected $fillable=['display_order','name','category_id','location','event_begin','event_end','content_type_id'];

    public function items(){
        return $this->hasMany(ContentItem::class);
    }
}
