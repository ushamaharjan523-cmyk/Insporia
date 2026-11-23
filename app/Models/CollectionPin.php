<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['collection_id', 'pin_id'])]
class CollectionPin extends Model
{
    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }

    public function pin()
    {
        return $this->belongsTo(Pin::class);
    }
}
