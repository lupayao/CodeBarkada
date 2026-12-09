<?php

/*
 * ==========================================================================
 * The Resources page (/resources): outside links for learning and practice.
 *
 * - Each group is one card on the page, in this order.
 * - Each link: 'title', 'url' (always https://), 'about' (one or two
 *   sentences), and an optional 'notes' list shown under it.
 * - Text may use a little HTML (<b>, <code>). This file is written by us,
 *   never by users, so the page prints it as HTML.
 * - Which chapter of the Handbook goes with which island is in pathway.php
 *   ('read'), so it is written in one place only.
 * ==========================================================================
 */

return [
    [
        'id' => 'start',
        'title' => '🧭 Start here',
        'about' => 'New to contests? Begin with these two.',
        'links' => [
            [
                'title' => 'NOI.PH: How to prepare',
                'url' => 'https://noi.ph/prepare/',
                'about' => 'The National Olympiad in Informatics Philippines\' own advice: learn to program first, then math and algorithms, then try past problems. Our learning path follows the same order.',
            ],
            [
                'title' => 'Video: Tutorial: Introduction to Competitive Programming',
                'url' => 'https://www.youtube.com/watch?v=bKpcu-IeRKw',
                'about' => 'An introduction to what competitive programming is and how contests work.',
            ],
        ],
    ],
    [
        'id' => 'book',
        'title' => '📖 The book',
        'about' => 'One free book covers almost everything on our path, and much more after it.',
        'links' => [
            [
                'title' => 'Competitive Programmer\'s Handbook (free PDF)',
                'url' => 'https://cses.fi/book/book.pdf',
                'about' => 'By Antti Laaksonen. Short chapters with clear examples in C++. Python members can still follow the ideas: the code is small.',
                'notes' => [
                    'Read it alongside the islands: see the table below.',
                    'After the islands: Chapter 5 Complete search, 6 Greedy, 7 Dynamic programming, 8 Amortized analysis (two pointers), 10 Bit manipulation, 11–13 Graphs.',
                ],
            ],
            [
                'title' => 'CSES Problem Set',
                'url' => 'https://cses.fi/problemset/',
                'about' => 'The book\'s own practice problems, with an online judge that checks your code. Start with the <b>Introductory Problems</b>.',
            ],
        ],
    ],
    [
        'id' => 'noiph',
        'title' => '🏝️ Past NOI.PH problems',
        'about' => 'The real thing: problems from past NOI.PH Eliminations and Finals. There are no official solutions, so bring your attempts to the club.',
        'links' => [
            [
                'title' => 'NOI.PH Eliminations and Finals archive (2014–2026)',
                'url' => 'https://noi.ph/elims-finals-archive/',
                'about' => 'Every past round, year by year. <b>Start with the Eliminations</b>; try the Finals later.',
                'notes' => [
                    '2014–2019 are on HackerRank. You can read every problem, but some old ones can\'t be judged any more: treat them as reading and offline practice.',
                    '2020–2021 are on Codeforces. The 2021 Eliminations need you to join the NOI.PH Codeforces group first.',
                    'Later years are PDFs: read the problem, solve it, and test with the sample input.',
                ],
            ],
            [
                'title' => 'Hurado, NOI.PH\'s practice judge',
                'url' => 'https://practice.noi.ph/sets/archive',
                'about' => 'NOI.PH\'s new judge. Past problems are moving here; when a problem is on Hurado, submit it here to have it checked.',
            ],
        ],
    ],
    [
        'id' => 'judges',
        'title' => '⚖️ More practice',
        'about' => 'Online judges with regular contests and thousands of problems.',
        'links' => [
            [
                'title' => 'Codeforces',
                'url' => 'https://codeforces.com/',
                'about' => 'Contests almost every week. Look for <b>Div. 3</b> and <b>Div. 4</b> rounds: they are made for beginners.',
            ],
        ],
    ],
];
