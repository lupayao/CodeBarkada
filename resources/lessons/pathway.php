<?php

/*
 * ==========================================================================
 * The learning path: the voyage map members follow, island by island.
 *
 * The order follows NOI.PH's advice (https://noi.ph/prepare/):
 * learn to program first, then math and algorithms, then first contests.
 *
 * - An island with an empty "lessons" list shows as "Coming soon".
 * - Each lesson is its own file: "1-2" is resources/lessons/1-2.php.
 * - Lessons unlock in this order (CodeBarkadaService::nextLesson()).
 * - Text can be the same for both tracks ('Loops'), or one per track
 *   (['py' => 'Lists and strings', 'cpp' => 'Arrays and strings']).
 * - Text may use a little HTML (<code>, <b>). These files are written by us,
 *   never by users, so the views print them as HTML.
 * ==========================================================================
 */

return [
    'legs' => [
        1 => [
            'name' => 'Learn to program',
            'about' => 'Write, read and trace small programs. Every contest problem is built from these pieces.',
        ],
        2 => [
            'name' => 'Math and algorithms',
            'about' => 'Make programs fast and correct, the way contest judges test them.',
        ],
        3 => [
            'name' => 'First-time competitor',
            'about' => 'Read a real problem statement, meet the input/output format, and solve a past NOI.PH problem.',
        ],
    ],

    'islands' => [
        1 => ['leg' => 1, 'name' => 'Output and variables', 'lessons' => ['1-1', '1-2']],
        2 => ['leg' => 1, 'name' => 'Input and arithmetic', 'lessons' => []],
        3 => ['leg' => 1, 'name' => 'Conditions', 'lessons' => []],
        4 => ['leg' => 1, 'name' => 'Loops', 'lessons' => []],
        5 => ['leg' => 1, 'name' => ['py' => 'Lists and strings', 'cpp' => 'Arrays and strings'], 'lessons' => []],
        6 => ['leg' => 1, 'name' => 'Functions', 'lessons' => []],
        7 => ['leg' => 2, 'name' => 'Sorting and searching', 'lessons' => []],
        8 => ['leg' => 2, 'name' => 'Math for contests', 'lessons' => []],
        9 => ['leg' => 2, 'name' => 'Prefix sums and speed', 'lessons' => []],
        10 => ['leg' => 3, 'name' => 'Contest format', 'lessons' => []],
        11 => ['leg' => 3, 'name' => 'Your first NOI.PH problem', 'lessons' => []],
    ],
];
