<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface PinRankingService
{
    public function recommend(User $user, array $shownPinIds = [], int $limit = 20): Collection;
}
