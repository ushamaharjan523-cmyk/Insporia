<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'category_id', 'title', 'description', 'image_path', 'max_views_per_user', 'expires_at'])]
class Pin extends Model
{
    protected function casts(): array
    {
        return [
            'max_views_per_user' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpiring(): bool
    {
        return $this->expires_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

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

    public function views(): HasMany
    {
        return $this->hasMany(PinView::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(PinFeedback::class);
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
