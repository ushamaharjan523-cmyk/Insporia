<?php

namespace App\Services;

use App\Contracts\PinRankingService;
use App\Models\User;
use Illuminate\Support\Collection;
use LogicException;

class WeightedRecommendationService implements PinRankingService
{
    public function recommend(User $user, array $shownPinIds = [], int $limit = 20): Collection
    {
        throw new LogicException('Weighted recommendations are reserved for Stage 2.');
    }
}
