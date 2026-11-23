<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug'])]
class Tag extends Model
{
    public function pins()
    {
        return $this->belongsToMany(Pin::class, 'pin_tag')
            ->withTimestamps();
    }
}
