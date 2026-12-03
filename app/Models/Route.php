<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Route extends Model
{
    protected $fillable = ['title', 'static_text', 'is_active'];

    public function stops()
    {
        return $this->hasMany(Stop::class)->orderBy('order_num', 'asc');
    }
}