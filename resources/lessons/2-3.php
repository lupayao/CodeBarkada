<?php

/*
 * Island 2, lesson 3: reading input the contest way.
 * The fast-input lines and the "check the constraints" habit come from the
 * Competitive Programmer's Handbook, Section 1.2 (Input and output) and 1.3 (Working with numbers).
 * Any text can be one string for both tracks, or ['py' => ..., 'cpp' => ...].
 * See 1-1.php for every part of a lesson file, and 2-1.php for 'input' and 'read'.
 */

return [
    'title' => 'Contest input: fast and big',
    'minutes' => 15,
    'goal' => 'Start every contest program the fast way, and pick a box big enough for the answer.',

    'intro' => 'A contest problem\'s input can be huge, and its numbers too. Two habits from the <i>Competitive Programmer\'s Handbook</i> keep your program fast and your answers right: <b>fast input</b> and <b>reading the constraints</b>.',

    'example' => [
        'file' => ['py' => 'multiply.py', 'cpp' => 'multiply.cpp'],
        'code' => [
            'py' => <<<'CODE'
                import sys
                input = sys.stdin.readline

                a, b = map(int, input().split())
                print(a * b)
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                using namespace std;

                int main() {
                    ios::sync_with_stdio(0);
                    cin.tie(0);
                    long long a, b;
                    cin >> a >> b;
                    cout << a * b << "\n";
                    return 0;
                }
                CODE,
        ],
        // A problem might say: "The only line contains two integers A and B (1 ≤ A, B ≤ 10^9). Print A × B."
        'input' => '1000000000 3',
        'output' => '3000000000',
    ],

    // ▶ Watch it run (see 1-1.php and 2-1.php).
    'trace' => [
        'py' => [
            ['line' => 1, 'note' => '<code>import sys</code> brings in Python\'s <code>sys</code> tools, which include a faster way to read input.'],
            ['line' => 2, 'note' => 'From now on, <code>input</code> means <code>sys.stdin.readline</code>: it reads a line much faster than the normal <code>input()</code>. The rest of the program doesn\'t change.'],
            ['line' => 4, 'read' => 1, 'set' => ['a' => '1000000000', 'b' => '3'], 'note' => 'Read the line "1000000000 3", cut it at the space, and turn both pieces into numbers.'],
            ['line' => 5, 'print' => '3000000000', 'note' => '1,000,000,000 × 3 is 3,000,000,000. Python\'s whole numbers have no limit, so this just works.'],
        ],
        'cpp' => [
            ['line' => 4, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 5, 'note' => '<code>ios::sync_with_stdio(0);</code> lets <code>cin</code> and <code>cout</code> work on their own, without waiting for C\'s older input tools. That makes them much faster.'],
            ['line' => 6, 'note' => '<code>cin.tie(0);</code> stops <code>cin</code> from emptying <code>cout</code> before every read. Faster again. These two lines start almost every contest program.'],
            ['line' => 7, 'set' => ['a' => '?', 'b' => '?'], 'note' => 'Two <code>long long</code> boxes. The problem says A and B can be up to 10<sup>9</sup>, so A × B can reach 10<sup>18</sup>: far too big for an <code>int</code>.'],
            ['line' => 8, 'read' => 1, 'set' => ['a' => '1000000000', 'b' => '3'], 'note' => 'Read both numbers from the line.'],
            ['line' => 9, 'print' => '3000000000', 'note' => '3,000,000,000 fits in a <code>long long</code>. In an <code>int</code> (up to about 2.1 billion) it would overflow and print a wrong, even negative, number.'],
            ['line' => 10, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => 'Read the Input section and the constraints',
            'body' => 'A problem statement describes its input exactly, for example: <i>"The only line contains two integers A and B (1 ≤ A, B ≤ 10<sup>9</sup>)."</i> The part in brackets is the <b>constraints</b>: the smallest and biggest values the judge will ever use. They tell you what to read and how big your numbers can get.',
        ],
        [
            'title' => ['py' => 'Fast input: sys.stdin.readline', 'cpp' => 'Fast input: two lines at the top of main()'],
            'body' => [
                'py' => '<code>input()</code> is slow when there are hundreds of thousands of lines. Two lines at the top fix it: <code>import sys</code> and <code>input = sys.stdin.readline</code>. One catch: <code>readline</code> keeps the new-line character at the end of the line. Numbers don\'t mind, but for text use <code>input().strip()</code>.',
                'cpp' => '<code>ios::sync_with_stdio(0);</code> and <code>cin.tie(0);</code> make <code>cin</code> and <code>cout</code> several times faster. After them, don\'t mix <code>cin</code>/<code>cout</code> with C\'s <code>scanf</code>/<code>printf</code> in the same program. And print new lines with <code>"\n"</code>, not <code>endl</code>: <code>endl</code> also empties the output every time, which is slow.',
            ],
        ],
        [
            'title' => ['py' => 'Big numbers: Python is safe', 'cpp' => 'Big numbers: pick long long'],
            'body' => [
                'py' => 'Python\'s whole numbers can be as big as you like, so a × b with a, b up to 10<sup>9</sup> is fine. Your C++ teammates must think about this every time: they need <code>long long</code> when an answer can pass about 2.1 billion.',
                'cpp' => 'An <code>int</code> holds up to about 2.1 × 10<sup>9</sup>; a <code>long long</code> up to about 9.2 × 10<sup>18</sup>. Look at the constraints: if the answer can pass 2 billion (like A × B with A, B ≤ 10<sup>9</sup>), use <code>long long</code>, for the inputs too, so the multiplication is done in <code>long long</code>.',
            ],
        ],
        [
            'title' => 'Contest tip: test with the sample',
            'body' => [
                'py' => 'Every problem gives a <b>sample input</b> and its <b>sample output</b>. Before submitting, run your program, paste the sample input, and check you print exactly the sample output. Even faster: save the sample in <code>in.txt</code> and run <code>python3 multiply.py &lt; in.txt</code>. The judge then tries many hidden tests, so a correct sample is a start, not a guarantee.',
                'cpp' => 'Every problem gives a <b>sample input</b> and its <b>sample output</b>. Before submitting, run your program, paste the sample input, and check you print exactly the sample output. Even faster: save the sample in <code>in.txt</code> and run <code>./multiply &lt; in.txt</code>. The judge then tries many hidden tests, so a correct sample is a start, not a guarantee.',
            ],
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => [
        'py' => 'Section 1.2: Input and output (fast input; the book shows it for C++, and <code>sys.stdin.readline</code> is the Python version) and Section 1.3: Working with numbers (why <code>long long</code> matters for your C++ teammates).',
        'cpp' => 'Section 1.2: Input and output, where these two fast-input lines come from, and Section 1.3: Working with numbers, on <code>int</code> and <code>long long</code>.',
    ],

    'remember' => [
        'Read the constraints: they tell you how big the numbers can get.',
        ['py' => 'Fast input: <code>import sys</code> and <code>input = sys.stdin.readline</code>; add <code>.strip()</code> for text.', 'cpp' => 'Fast input: <code>ios::sync_with_stdio(0);</code> and <code>cin.tie(0);</code>, and <code>"\n"</code> instead of <code>endl</code>.'],
        ['py' => 'Python numbers never overflow; C++ needs <code>long long</code> past 2 billion.', 'cpp' => 'Past about 2 billion, use <code>long long</code>.'],
        'Test with the sample input before you submit.',
    ],

    // Fill in the blanks (see 1-1.php).
    'exercises' => [
        [
            'task' => 'Start the program the fast way, then print the sum of the two numbers.',
            'input' => '4 6',
            'output' => '10',
            'code' => [
                'py' => <<<'CODE'
                    import [?sys?]
                    input = sys.stdin.[?readline?]

                    a, b = map(int, input().split())
                    print(a + b)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        ios::[?sync_with_stdio?](0);
                        cin.[?tie?](0);
                        int a, b;
                        cin >> a >> b;
                        cout << a + b << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'The module is the one for the "system": three letters.', 'cpp' => 'The first one makes cin/cout stop waiting ("syncing") for C\'s standard input/output tools.'],
                ['py' => 'It reads one line from standard input.', 'cpp' => 'The second one unties cin from cout: three letters.'],
            ],
            'also' => [
                'py' => [],
                'cpp' => [],
            ],
        ],
        [
            'task' => [
                'py' => 'A and B can each be up to 100,000. Print A × B.',
                'cpp' => 'A and B can each be up to 100,000, so A × B can reach 10 billion. Pick a box big enough.',
            ],
            'input' => '100000 100000',
            'output' => '10000000000',
            'code' => [
                'py' => <<<'CODE'
                    a, b = map([?int?], input().split())
                    print(a [?*?] b)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        [?long long?] a, b;
                        cin >> a >> b;
                        cout << a * b << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'Turn each piece of text into a whole number.', 'cpp' => 'An int stops at about 2.1 billion. Which type goes up to about 9 × 10^18?'],
                ['py' => 'Which symbol multiplies?', 'cpp' => 'It is two words, the same word twice.'],
            ],
            'also' => [
                'py' => [],
                'cpp' => ['long long' => ['long long int', 'unsigned long long']],
            ],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php). Here the choices differ per track, so 'choices' has py and cpp lists.
    'quiz' => [
        [
            'question' => [
                'py' => 'A problem says 1 ≤ N ≤ 10<sup>9</sup> and asks for N × N. What do you need in Python?',
                'cpp' => 'A problem says 1 ≤ N ≤ 10<sup>9</sup> and asks for N × N. Which C++ type should hold N?',
            ],
            'choices' => [
                'py' => ['Nothing special: Python\'s whole numbers have no limit.', 'A <code>long long</code> box.', 'Divide N by 2 first, then double it.'],
                'cpp' => ['<code>int</code>', '<code>long long</code>', '<code>string</code>'],
            ],
            'answer' => ['py' => 0, 'cpp' => 1],
            'why' => [
                'py' => 'N × N can reach 10<sup>18</sup>, but a Python <code>int</code> grows as needed. (<code>long long</code> is a C++ type; Python has none.)',
                'cpp' => 'N × N can reach 10<sup>18</sup>, far past an <code>int</code>\'s 2.1 × 10<sup>9</sup>. With N in a <code>long long</code>, the multiplication is done in <code>long long</code> too, and 10<sup>18</sup> fits.',
            ],
        ],
        [
            'question' => 'What is a problem\'s <b>sample input</b> for?',
            'choices' => [
                'It is the only test the judge will use.',
                'To try your program before submitting: your output must match the sample output exactly.',
                'It shows the question to print before reading the input.',
            ],
            'answer' => 1,
            'why' => 'Run your program on the sample and compare with the sample output, character by character. The judge then uses many more hidden tests, including big and tricky ones.',
        ],
        [
            'question' => [
                'py' => 'With <code>input = sys.stdin.readline</code>, the input line is <code>Ana</code>. What is in <code>name</code> after <code>name = input()</code>?',
                'cpp' => 'Which line prints a number and a new line faster, when it runs 100,000 times?',
            ],
            'choices' => [
                'py' => ['<code>"Ana"</code>', '<code>"Ana\n"</code> (with the new-line character)', '<code>"Ana "</code> (with a space)'],
                'cpp' => ['<code>cout &lt;&lt; x &lt;&lt; endl;</code>', '<code>cout &lt;&lt; x &lt;&lt; "\n";</code>', 'Both are equally fast.'],
            ],
            'answer' => 1,
            'why' => [
                'py' => '<code>readline</code> keeps the new-line character at the end, so <code>name</code> is "Ana\n". Use <code>name = input().strip()</code> to remove it. Numbers don\'t mind: <code>int()</code> and <code>split()</code> ignore it.',
                'cpp' => '<code>endl</code> prints a new line <b>and</b> empties the output every time, which is slow. <code>"\n"</code> only prints the new line.',
            ],
        ],
    ],
];
