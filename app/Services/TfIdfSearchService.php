<?php

namespace App\Services;

use App\Contracts\SearchService;
use Illuminate\Support\Collection;
use LogicException;

class TfIdfSearchService implements SearchService
{
    public function search(string $query, int $limit = 20): Collection
    {
        throw new LogicException('TF-IDF search is reserved for Stage 2.');
    }
}
