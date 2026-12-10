<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'bio', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function interests()
    {
        return $this->belongsToMany(Category::class, 'user_interests')
            ->withTimestamps();
    }

    public function pins()
    {
        return $this->hasMany(Pin::class);
    }

    public function pinViews(): HasMany
    {
        return $this->hasMany(PinView::class);
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    public function storyViews(): HasMany
    {
        return $this->hasMany(StoryView::class);
    }

    public function pinFeedbacks(): HasMany
    {
        return $this->hasMany(PinFeedback::class);
    }

    public function collections()
    {
        return $this->hasMany(Collection::class);
    }

    public function likedPins()
    {
        return $this->belongsToMany(Pin::class, 'pin_likes')
            ->withTimestamps();
    }

    public function savedPins()
    {
        return $this->belongsToMany(Pin::class, 'saved_pins')
            ->withTimestamps();
    }
}
