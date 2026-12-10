<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'pin_id', 'type', 'reason'])]
class PinFeedback extends Model
{
    protected $table = 'pin_feedbacks';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class);
    }
}
