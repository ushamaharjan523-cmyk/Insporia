<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'category_id', 'title', 'description', 'image_path'])]
class Pin extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'pin_tag')
            ->withTimestamps();
    }

    public function likes()
    {
        return $this->hasMany(PinLike::class);
    }

    public function likers()
    {
        return $this->belongsToMany(User::class, 'pin_likes')
            ->withTimestamps();
    }

    public function savedBy()
    {
        return $this->belongsToMany(User::class, 'saved_pins')
            ->withTimestamps();
    }

    public function collections()
    {
        return $this->belongsToMany(Collection::class, 'collection_pin')
            ->withTimestamps();
    }
}
