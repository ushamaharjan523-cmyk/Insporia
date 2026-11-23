<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'description'])]
class Category extends Model
{
    public function interests()
    {
        return $this->hasMany(UserInterest::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_interests')
            ->withTimestamps();
    }

    public function pins()
    {
        return $this->hasMany(Pin::class);
    }
}
