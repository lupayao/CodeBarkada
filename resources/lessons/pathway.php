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
 * - 'read' (optional): the chapters of the Competitive Programmer's Handbook
 *   (https://cses.fi/book/book.pdf) that go with the island. Shown on the
 *   Resources page, the voyage map, and the island's last lesson; islands
 *   without one have no matching chapter.
 * - 'practice' (optional): 🧭 Keep sailing, CSES problems to solve after the
 *   island, as task number => name (https://cses.fi/problemset/task/1068).
 *   They start at Island 4: every CSES problem needs loops.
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
        1 => ['leg' => 1, 'name' => 'Output and variables', 'lessons' => ['1-1', '1-2'], 'read' => 'Chapter 1: Introduction (input and output, working with numbers)'],
        2 => ['leg' => 1, 'name' => 'Input and arithmetic', 'lessons' => ['2-1', '2-2', '2-3'], 'read' => 'Chapter 1: Introduction (input and output, working with numbers, mathematics)'],
        3 => ['leg' => 1, 'name' => 'Conditions', 'lessons' => ['3-1', '3-2'], 'read' => 'Chapter 1: Introduction (mathematics: logic)'],
        4 => ['leg' => 1, 'name' => 'Loops', 'lessons' => [],
            'practice' => [1068 => 'Weird Algorithm', 1083 => 'Missing Number']],
        5 => ['leg' => 1, 'name' => ['py' => 'Lists and strings', 'cpp' => 'Arrays and strings'], 'lessons' => [], 'read' => 'Chapter 4: Data structures',
            'practice' => [1069 => 'Repetitions', 1094 => 'Increasing Array']],
        6 => ['leg' => 1, 'name' => 'Functions', 'lessons' => [],
            'practice' => [1070 => 'Permutations', 1071 => 'Number Spiral']],
        7 => ['leg' => 2, 'name' => 'Sorting and searching', 'lessons' => [], 'read' => 'Chapter 3: Sorting (including binary search)',
            'practice' => [1621 => 'Distinct Numbers', 1084 => 'Apartments', 1090 => 'Ferris Wheel']],
        8 => ['leg' => 2, 'name' => 'Math for contests', 'lessons' => [], 'read' => 'Chapter 21: Number theory',
            'practice' => [1095 => 'Exponentiation', 1713 => 'Counting Divisors', 1618 => 'Trailing Zeros']],
        9 => ['leg' => 2, 'name' => 'Prefix sums and speed', 'lessons' => [], 'read' => 'Chapter 2: Time complexity · Chapter 9: Range queries',
            'practice' => [1646 => 'Static Range Sum Queries', 1643 => 'Maximum Subarray Sum']],
        10 => ['leg' => 3, 'name' => 'Contest format', 'lessons' => []],
        11 => ['leg' => 3, 'name' => 'Your first NOI.PH problem', 'lessons' => []],
    ],
];
