<?php

/*
 * Island 1, lesson 2: variables as labeled boxes.
 * Any text can be one string for both tracks, or ['py' => ..., 'cpp' => ...].
 */

return [
    'title' => 'Variables are labeled boxes',
    'minutes' => 12,
    'goal' => 'Store values in variables, change them, and print them.',

    'intro' => 'A <b>variable</b> is a box with a name on it. You put a value in the box, look at it later, and swap it for a new value whenever you need to.',

    'example' => [
        'file' => ['py' => 'club.py', 'cpp' => 'club.cpp'],
        'code' => [
            'py' => <<<'CODE'
                school = "PSHS Caraga"
                members = 24
                members = members + 1
                print(school, "has", members, "members")
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                #include <string>
                using namespace std;

                int main() {
                    string school = "PSHS Caraga";
                    int members = 24;
                    members = members + 1;
                    cout << school << " has " << members << " members\n";
                    return 0;
                }
                CODE,
        ],
        'output' => 'PSHS Caraga has 25 members',
    ],

    // ▶ Watch it run (see 1-1.php for the format).
    'trace' => [
        'py' => [
            ['line' => 1, 'set' => ['school' => '"PSHS Caraga"'], 'note' => 'A box named <code>school</code> is made, and the text "PSHS Caraga" goes in.'],
            ['line' => 2, 'set' => ['members' => '24'], 'note' => 'A second box, <code>members</code>, gets the number 24.'],
            ['line' => 3, 'set' => ['members' => '25'], 'note' => 'The right side runs first: read the old value (24), add 1, and put 25 back into the same box. The 24 is gone.'],
            ['line' => 4, 'print' => 'PSHS Caraga has 25 members', 'note' => '<code>print</code> looks inside the boxes and shows their values, with one space between each value.'],
        ],
        'cpp' => [
            ['line' => 5, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 6, 'set' => ['school' => '"PSHS Caraga"'], 'note' => 'A text box (<code>string</code>) named <code>school</code> is made, and "PSHS Caraga" goes in.'],
            ['line' => 7, 'set' => ['members' => '24'], 'note' => 'A whole-number box (<code>int</code>) named <code>members</code> gets 24.'],
            ['line' => 8, 'set' => ['members' => '25'], 'note' => 'The right side runs first: read the old value (24), add 1, and put 25 back. No <code>int</code> this time, because the box already exists.'],
            ['line' => 9, 'print' => 'PSHS Caraga has 25 members', 'note' => '<code>cout</code> shows the values from the boxes. The spaces come from inside the quotes, <code>" has "</code> and <code>" members\n"</code>.'],
            ['line' => 10, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => '= means "put into the box"',
            'body' => 'In math, <code>=</code> says two things are equal. In code, <code>members = 24</code> is an order: <b>put 24 into the box named members</b>. The box is on the left, the value on the right.',
        ],
        [
            'title' => 'members = members + 1',
            'body' => 'This looks impossible in math, but it is the most common line in programming. The computer works on the right side first: it reads the old value (24), adds 1, then puts the new value (25) back into the same box. The 24 is gone.',
        ],
        [
            'title' => ['py' => 'Python picks the box type for you', 'cpp' => 'C++ needs the box type first'],
            'body' => [
                'py' => '<code>members = 24</code> makes a whole-number box (an <code>int</code>), and <code>school = "PSHS Caraga"</code> makes a text box (a <code>str</code>). Python works out the type from the value.',
                'cpp' => 'You say what kind of box you want before its name: <code>int</code> holds whole numbers, <code>string</code> holds text. After that, the box only takes that kind of value. Notice <code>int members</code> appears once; the next line just uses <code>members</code>.',
            ],
        ],
        [
            'title' => ['py' => 'Commas in print()', 'cpp' => 'Spaces in cout'],
            'body' => [
                'py' => '<code>print(a, b, c)</code> prints the values with one space between them. That is why the output reads "PSHS Caraga has 25 members" with spaces, even though we didn\'t type them.',
                'cpp' => '<code>cout</code> adds nothing between values. That is why the strings are <code>" has "</code> and <code>" members\n"</code>, with spaces inside the quotes. Leave them out and you get "PSHS Caragahas25members".',
            ],
        ],
        [
            'title' => ['py' => 'Contest tip: Python numbers never overflow', 'cpp' => 'Contest tip: int has a limit'],
            'body' => [
                'py' => 'A Python <code>int</code> can be as big as you like, so a huge answer like 10<sup>18</sup> just works. C++ programmers have to watch out for this; you don\'t.',
                'cpp' => 'An <code>int</code> only holds numbers up to about 2.1 billion (2<sup>31</sup> − 1). Contest answers often go past that. Use <code>long long</code> for big numbers: it goes up to about 9 × 10<sup>18</sup>.',
            ],
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => [
        'py' => 'Section 1.3: Working with numbers. It explains why C++ needs <code>long long</code> for big answers; Python\'s <code>int</code> has no limit, but your C++ teammates will thank you for knowing.',
        'cpp' => 'Section 1.3: Working with numbers: how big an <code>int</code> can get, when to use <code>long long</code>, and what goes wrong when a number overflows.',
    ],

    'remember' => [
        'A variable is a named box that holds one value at a time.',
        '<code>=</code> puts the value on the right into the box on the left.',
        ['py' => 'Python works out the type (<code>int</code>, <code>str</code>) from the value.', 'cpp' => 'C++ needs the type first: <code>int</code>, <code>long long</code>, <code>string</code>.'],
    ],

    // Fill in the blanks: each [?answer?] is a blank (see 1-1.php for the format).
    'exercises' => [
        [
            'task' => ['py' => 'Put 24 into the box named members, then add one to it.', 'cpp' => 'Make a whole-number box named members holding 24, then add one to it.'],
            'output' => '25',
            'code' => [
                'py' => <<<'CODE'
                    members [?=?] 24
                    members = [?members?] + 1
                    print(members)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        [?int?] members = 24;
                        members = [?members?] + 1;
                        cout << members << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'Which symbol means "put into the box"?', 'cpp' => 'Which type holds whole numbers?'],
                'To add one, read the old value from the same box first.',
            ],
            'also' => [
                'py' => [],
                // long long holds whole numbers too.
                'cpp' => ['int' => ['long long']],
            ],
        ],
        [
            'task' => 'Make the program print exactly this line, spaces and all.',
            'output' => 'PSHS Caraga has 25 members',
            'code' => [
                'py' => <<<'CODE'
                    school = "PSHS Caraga"
                    members = 25
                    print([?school?], "has", members, [?"members"?])
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    #include <string>
                    using namespace std;

                    int main() {
                        [?string?] school = "PSHS Caraga";
                        int members = 25;
                        cout << school << [?" has "?] << members << " members\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'The first blank is the box that holds "PSHS Caraga".', 'cpp' => 'Which type holds text?'],
                ['py' => 'print() puts the spaces between values for you. Text still needs quotes.', 'cpp' => 'cout adds no spaces. Put them inside the quotes, on both sides of the word.'],
            ],
            'also' => [
                'py' => ['"members"' => ["'members'"]],
                'cpp' => [],
            ],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php for the format).
    'quiz' => [
        [
            'question' => ['py' => 'What does this program print?', 'cpp' => 'What do these lines (inside <code>main()</code>) print?'],
            'code' => [
                'py' => "x = 5\nx = x + 2\nprint(x)",
                'cpp' => "int x = 5;\nx = x + 2;\ncout << x << \"\\n\";",
            ],
            'output' => true,
            'choices' => ['5', '7', 'x + 2'],
            'answer' => 1,
            'why' => 'The right side runs first: read the old value (5), add 2, and put 7 back into the same box. The 5 is gone.',
        ],
        [
            'question' => ['py' => 'What does this program print?', 'cpp' => 'What do these lines (inside <code>main()</code>) print?'],
            'code' => [
                'py' => "a = 3\nb = a\na = 10\nprint(b)",
                'cpp' => "int a = 3;\nint b = a;\na = 10;\ncout << b << \"\\n\";",
            ],
            'output' => true,
            'choices' => ['3', '10', '13'],
            'answer' => 0,
            'why' => '<code>b = a</code> copies the value that is in <code>a</code> right then (3) into <code>b</code>. Putting 10 into <code>a</code> later doesn\'t touch <code>b</code>\'s box.',
        ],
        [
            'question' => ['py' => 'What does this line print?', 'cpp' => 'What does this line print?'],
            'code' => [
                'py' => 'print("Score:", 90)',
                'cpp' => 'cout << "Score:" << 90 << "\n";',
            ],
            'output' => true,
            'choices' => ['Score:90', 'Score: 90', 'Score: , 90'],
            'answer' => ['py' => 1, 'cpp' => 0],
            'why' => [
                'py' => '<code>print()</code> puts one space between the values, so you get <code>Score: 90</code>. The comma itself is not printed.',
                'cpp' => '<code>cout</code> adds nothing between values, so you get <code>Score:90</code>. For a space, put it inside the quotes: <code>"Score: "</code>.',
            ],
        ],
    ],
];
