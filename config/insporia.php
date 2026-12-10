<?php

return [
    'ranking' => [
        'enabled' => false,
        'weights' => [
            'category' => 3,
            'tags' => 2,
            'text' => 1,
            'recency' => 3,
        ],
        'recency_buckets' => [
            7 => 3,
            30 => 2,
            90 => 1,
        ],
        'cold_start' => [
            'strategy' => 'latest',
        ],
    ],

    'search' => [
        'enabled' => false,
        'tfidf' => [
            'title_weight' => 2,
            'description_weight' => 1,
            'tag_weight' => 1.5,
        ],
    ],

    'negative_feedback' => [
        'enabled' => false,
        'not_interested_weight' => 1,
    ],
];

return [
    //
];
