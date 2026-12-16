<?php

/*
 * Island 2, lesson 2: arithmetic.
 * Any text can be one string for both tracks, or ['py' => ..., 'cpp' => ...].
 * See 1-1.php for every part of a lesson file, and 2-1.php for 'input' and 'read'.
 */

return [
    'title' => 'Arithmetic: dividing and remainders',
    'minutes' => 14,
    'goal' => 'Add, subtract, multiply and divide, and use the remainder (%) like a contest programmer.',

    'intro' => 'Seventeen candies shared by five kids: everyone gets <b>3</b>, and <b>2</b> are left over. Whole-number division and the remainder are the two most useful operations in contest math.',

    'example' => [
        'file' => ['py' => 'candies.py', 'cpp' => 'candies.cpp'],
        'code' => [
            'py' => <<<'CODE'
                candies = int(input())
                kids = int(input())
                each = candies // kids
                left = candies % kids
                print(each, left)
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                using namespace std;

                int main() {
                    int candies, kids;
                    cin >> candies >> kids;
                    int each = candies / kids;
                    int left = candies % kids;
                    cout << each << " " << left << "\n";
                    return 0;
                }
                CODE,
        ],
        'input' => "17\n5",
        'output' => '3 2',
    ],

    // ▶ Watch it run (see 1-1.php and 2-1.php).
    'trace' => [
        'py' => [
            ['line' => 1, 'read' => 1, 'set' => ['candies' => '17'], 'note' => 'Read the first line of input and turn it into the number 17.'],
            ['line' => 2, 'read' => 1, 'set' => ['kids' => '5'], 'note' => 'Read the second line: 5 kids.'],
            ['line' => 3, 'set' => ['each' => '3'], 'note' => '<code>//</code> divides and keeps only the <b>whole</b> part: 17 // 5 is 3 (5 × 3 = 15 fits; 5 × 4 = 20 doesn\'t).'],
            ['line' => 4, 'set' => ['left' => '2'], 'note' => '<code>%</code> gives the <b>remainder</b>: what is left after taking out 15. 17 % 5 is 2.'],
            ['line' => 5, 'print' => '3 2', 'note' => '<code>print</code> shows both values with a space between them.'],
        ],
        'cpp' => [
            ['line' => 4, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 5, 'set' => ['candies' => '?', 'kids' => '?'], 'note' => 'Two whole-number boxes are made in one line. Neither holds a useful value yet.'],
            ['line' => 6, 'read' => 2, 'set' => ['candies' => '17', 'kids' => '5'], 'note' => '<code>cin &gt;&gt; candies &gt;&gt; kids</code> reads two numbers, one from each line of input.'],
            ['line' => 7, 'set' => ['each' => '3'], 'note' => 'Both numbers are <code>int</code>s, so <code>/</code> keeps only the <b>whole</b> part: 17 / 5 is 3, not 3.4.'],
            ['line' => 8, 'set' => ['left' => '2'], 'note' => '<code>%</code> gives the <b>remainder</b>: what is left after taking out 15. 17 % 5 is 2.'],
            ['line' => 9, 'print' => '3 2', 'note' => '<code>cout</code> prints both values. The space between them is the <code>" "</code> we wrote.'],
            ['line' => 10, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => 'The four basics',
            'body' => '<code>+</code> adds, <code>-</code> subtracts, <code>*</code> multiplies. Like in math, <code>*</code> and the division signs go before <code>+</code> and <code>-</code>: <code>2 + 3 * 4</code> is 14. Use brackets to change the order: <code>(2 + 3) * 4</code> is 20.',
        ],
        [
            'title' => ['py' => 'Two kinds of division: / and //', 'cpp' => 'Division of whole numbers drops the decimals'],
            'body' => [
                'py' => '<code>/</code> gives a decimal: <code>17 / 5</code> is <code>3.4</code>. <code>//</code> gives the whole part only: <code>17 // 5</code> is <code>3</code>. Contest answers are usually whole numbers, so <code>//</code> is the one you will use most.',
                'cpp' => 'When both numbers are <code>int</code>s, <code>/</code> keeps the whole part only: <code>17 / 5</code> is <code>3</code>. For a decimal, make one of them a decimal number: <code>17.0 / 5</code> is <code>3.4</code>. Many beginners lose points by expecting 3.4 from <code>17 / 5</code>.',
            ],
        ],
        [
            'title' => 'The remainder % is a contest favorite',
            'body' => '<code>a % b</code> is what is left after dividing <code>a</code> by <code>b</code>. Some uses: <code>n % 2</code> is 0 when <code>n</code> is even and 1 when it is odd; <code>n % 10</code> is the last digit of <code>n</code>; <code>minutes % 60</code> is the minutes left over after taking out whole hours.',
        ],
        [
            'title' => 'Contest tip: negative numbers divide differently',
            'body' => [
                'py' => 'Python rounds <code>//</code> <b>down</b>: <code>-7 // 2</code> is <code>-4</code>, and <code>-7 % 2</code> is <code>1</code>. C++ rounds toward zero and gives <code>-3</code> and <code>-1</code>. If a problem has negative numbers, test them on purpose.',
                'cpp' => 'C++ rounds <code>/</code> <b>toward zero</b>: <code>-7 / 2</code> is <code>-3</code>, and <code>-7 % 2</code> is <code>-1</code>. Python gives <code>-4</code> and <code>1</code>. If a problem has negative numbers, test them on purpose.',
            ],
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => [
        'py' => 'Section 1.3: Working with numbers, the part on <b>modular arithmetic</b>: why contests ask for answers "modulo" a number, and how <code>%</code> keeps them small.',
        'cpp' => 'Section 1.3: Working with numbers: <b>modular arithmetic</b> (what <code>%</code> is for in contests) and <b>floating point numbers</b> (why <code>17.0 / 5</code> may not be exactly what you expect).',
    ],

    'remember' => [
        '<code>*</code> and division go before <code>+</code> and <code>-</code>; use brackets to change the order.',
        ['py' => '<code>/</code> gives a decimal; <code>//</code> gives the whole part.', 'cpp' => '<code>/</code> on two <code>int</code>s gives the whole part; use <code>17.0 / 5</code> for a decimal.'],
        '<code>%</code> is the remainder: <code>n % 2</code> tells even from odd, <code>n % 10</code> is the last digit.',
    ],

    // Fill in the blanks (see 1-1.php).
    'exercises' => [
        [
            'task' => 'Turn minutes into hours and minutes.',
            'input' => '135',
            'output' => '2 15',
            'code' => [
                'py' => <<<'CODE'
                    m = int(input())
                    print(m [?//?] 60, m [?%?] 60)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int m;
                        cin >> m;
                        cout << m [?/?] 60 << " " << m [?%?] 60 << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                'How many whole hours fit in 135 minutes? That is a whole-number division by 60.',
                'The minutes left over are the remainder.',
            ],
            'also' => [
                'py' => [],
                'cpp' => [],
            ],
        ],
        [
            'task' => 'Print the average of three scores, as a whole number. Add first, then divide.',
            'input' => '90 85 77',
            'output' => '84',
            'code' => [
                'py' => <<<'CODE'
                    a, b, c = map(int, input().split())
                    print([?(?]a + b + c[?)?] // 3)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int a, b, c;
                        cin >> a >> b >> c;
                        cout << [?(?]a + b + c[?)?] / 3 << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                'Without brackets, only c is divided by 3, because division goes before adding.',
                'Brackets go around the part that must happen first.',
            ],
            'also' => [
                'py' => [],
                'cpp' => [],
            ],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php).
    'quiz' => [
        [
            'question' => 'What does this line print?',
            'code' => [
                'py' => 'print(7 / 2)',
                'cpp' => 'cout << 7 / 2 << "\n";',
            ],
            'output' => true,
            'choices' => ['3', '3.5', '4'],
            'answer' => ['py' => 1, 'cpp' => 0],
            'why' => [
                'py' => 'In Python, <code>/</code> always gives a decimal: 3.5. For the whole part, use <code>7 // 2</code>, which is 3.',
                'cpp' => '7 and 2 are both <code>int</code>s, so <code>/</code> keeps only the whole part: 3. For 3.5, write <code>7.0 / 2</code>.',
            ],
        ],
        [
            'question' => 'What does this line print?',
            'code' => [
                'py' => 'print(2 + 3 * 4)',
                'cpp' => 'cout << 2 + 3 * 4 << "\n";',
            ],
            'output' => true,
            'choices' => ['20', '14', '24'],
            'answer' => 1,
            'why' => '<code>*</code> goes before <code>+</code>: first 3 × 4 = 12, then 2 + 12 = 14. For 20, write <code>(2 + 3) * 4</code>.',
        ],
        [
            'question' => '<code>n % 2</code> is 0. What do you know about <code>n</code>?',
            'choices' => ['It is even.', 'It is odd.', 'It is 0.'],
            'answer' => 0,
            'why' => 'An even number divides by 2 with nothing left over, so the remainder is 0. For odd numbers, <code>n % 2</code> is 1. (0 is even too, but so are 2, 4, 6, ….)',
        ],
    ],
];
