<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface SearchService
{
    public function search(string $query, int $limit = 20): Collection;
}
