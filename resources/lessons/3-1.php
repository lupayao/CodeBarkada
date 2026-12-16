<?php

/*
 * Island 3, lesson 1: if / else.
 * See 1-1.php for every part of a lesson file, and 2-1.php for 'input' and 'read'.
 * New here: the trace skips the lines that don't run, so the member sees which branch was taken.
 */

return [
    'title' => 'Making decisions: if / else',
    'minutes' => 12,
    'goal' => 'Compare two values and run different code depending on the answer.',

    'intro' => 'Until now, every line of a program ran, top to bottom. With <code>if</code>, a program can <b>choose</b>: run some lines only when a condition is true, and other lines when it is false.',

    'example' => [
        'file' => ['py' => 'passed.py', 'cpp' => 'passed.cpp'],
        'code' => [
            'py' => <<<'CODE'
                score = int(input())
                if score >= 75:
                    print("Passed")
                else:
                    print("Try again")
                print("Score:", score)
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                using namespace std;

                int main() {
                    int score;
                    cin >> score;
                    if (score >= 75) {
                        cout << "Passed\n";
                    } else {
                        cout << "Try again\n";
                    }
                    cout << "Score: " << score << "\n";
                    return 0;
                }
                CODE,
        ],
        'input' => '82',
        'output' => "Passed\nScore: 82",
    ],

    // ▶ Watch it run (see 1-1.php). Lines that don't run have no step, so the player jumps over them.
    'trace' => [
        'py' => [
            ['line' => 1, 'read' => 1, 'set' => ['score' => '82'], 'note' => 'Read the score, 82, as a number.'],
            ['line' => 2, 'note' => 'Is <code>82 &gt;= 75</code>? <b>Yes</b>, the condition is <code>True</code>, so the indented line under <code>if</code> runs next.'],
            ['line' => 3, 'print' => 'Passed', 'note' => 'This line is inside the <code>if</code>, so it runs only because the condition was true.'],
            ['line' => 6, 'print' => 'Score: 82', 'note' => 'Lines 4 and 5 were <b>skipped</b>: <code>else</code> runs only when the condition is false. This last line is not indented, so it is outside the <code>if</code> and runs either way.'],
        ],
        'cpp' => [
            ['line' => 4, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 5, 'set' => ['score' => '?'], 'note' => 'A whole-number box named <code>score</code> is made.'],
            ['line' => 6, 'read' => 1, 'set' => ['score' => '82'], 'note' => 'Read the score, 82.'],
            ['line' => 7, 'note' => 'Is <code>82 &gt;= 75</code>? <b>Yes</b>, the condition is <code>true</code>, so the code inside the <code>if</code>\'s braces runs next.'],
            ['line' => 8, 'print' => 'Passed', 'note' => 'This line is inside the <code>if</code>, so it runs only because the condition was true.'],
            ['line' => 12, 'print' => 'Score: 82', 'note' => 'Lines 9 to 11 were <b>skipped</b>: <code>else</code> runs only when the condition is false. This line is after the closing brace, so it runs either way.'],
            ['line' => 13, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => 'A comparison is true or false',
            'body' => [
                'py' => 'The six comparisons are <code>==</code> (equal), <code>!=</code> (not equal), <code>&lt;</code>, <code>&lt;=</code>, <code>&gt;</code> and <code>&gt;=</code>. Each one gives <code>True</code> or <code>False</code>. Careful: <code>==</code> <b>asks</b> "are they equal?", while a single <code>=</code> <b>puts</b> a value in a box.',
                'cpp' => 'The six comparisons are <code>==</code> (equal), <code>!=</code> (not equal), <code>&lt;</code>, <code>&lt;=</code>, <code>&gt;</code> and <code>&gt;=</code>. Each one gives <code>true</code> or <code>false</code> (printed as 1 or 0). Careful: <code>==</code> <b>asks</b> "are they equal?", while a single <code>=</code> <b>puts</b> a value in a box.',
            ],
        ],
        [
            'title' => ['py' => 'The colon and the indent decide what is inside', 'cpp' => 'The braces decide what is inside'],
            'body' => [
                'py' => 'The <code>if</code> line ends with a colon <code>:</code>, and the lines that belong to it are <b>indented</b> (4 spaces). The first line that is not indented any more is outside the <code>if</code> and always runs. <code>else:</code> lines up with its <code>if</code>.',
                'cpp' => 'The condition goes in round brackets, <code>if (score &gt;= 75)</code>, and the lines that belong to it go in braces <code>{ }</code>. There is no semicolon after the <code>)</code>. Indent the lines inside anyway: the computer doesn\'t need it, but people reading your code do.',
            ],
        ],
        [
            'title' => 'else is optional',
            'body' => 'Leave out <code>else</code> when there is nothing to do in the other case: the program just skips the <code>if</code>\'s lines and goes on.',
        ],
        [
            'title' => 'Contest tip: print exactly what the statement says',
            'body' => 'Many problems ask you to print a word such as <code>YES</code> or <code>NO</code>. The judge compares letter by letter, so <code>Yes</code> or <code>yes</code> is a wrong answer unless the statement says capitals don\'t matter. Copy the words from the statement.',
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => 'Section 1.5: Mathematics, the part on <b>logic</b>: a logical expression is either true (1) or false (0), just like the conditions in this lesson.',

    'remember' => [
        ['py' => 'A comparison gives <code>True</code> or <code>False</code>. <code>==</code> asks, <code>=</code> puts.', 'cpp' => 'A comparison gives <code>true</code> or <code>false</code>. <code>==</code> asks, <code>=</code> puts.'],
        ['py' => '<code>if condition:</code> and an indented block; <code>else:</code> for the other case.', 'cpp' => '<code>if (condition) { ... } else { ... }</code>, with no semicolon after the <code>)</code>.'],
        'Print words exactly as the statement writes them: YES is not Yes.',
    ],

    // Fill in the blanks (see 1-1.php and 2-1.php).
    'exercises' => [
        [
            'task' => 'Read a whole number. Print <code>even</code> if it is even, and <code>odd</code> if it is odd.',
            'input' => '7',
            'output' => 'odd',
            'code' => [
                'py' => <<<'CODE'
                    n = int(input())
                    if n % 2 [?==?] 0:
                        print("even")
                    [?else?]:
                        print("odd")
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int n;
                        cin >> n;
                        if (n % 2 [?==?] 0) {
                            cout << "even\n";
                        } [?else?] {
                            cout << "odd\n";
                        }
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                'An even number leaves remainder 0 when divided by 2. Which sign asks "is it equal?"',
                'The second blank is the word for "in every other case".',
            ],
        ],
        [
            'task' => 'Two numbers come on one line. Print the bigger one.',
            'input' => '8 13',
            'output' => '13',
            'code' => [
                'py' => <<<'CODE'
                    a, b = map(int, input().split())
                    if a [?>?] b:
                        print(a)
                    else:
                        print([?b?])
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int a, b;
                        cin >> a >> b;
                        if (a [?>?] b) {
                            cout << a << "\n";
                        } else {
                            cout << [?b?] << "\n";
                        }
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                'Print a when a is bigger than b. Which sign means "bigger than"?',
                'Otherwise b is the bigger one (or they are equal, and then either one is right).',
            ],
            'also' => ['>' => ['>=']],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php).
    'quiz' => [
        [
            'question' => 'What does this print?',
            'code' => [
                'py' => "x = 5\nif x > 10:\n    print(\"big\")\nprint(\"done\")",
                'cpp' => "int x = 5;\nif (x > 10) {\n    cout << \"big\\n\";\n}\ncout << \"done\\n\";",
            ],
            'output' => true,
            'choices' => ['done', 'big', 'Nothing'],
            'answer' => 0,
            'why' => [
                'py' => '<code>5 &gt; 10</code> is false, so the indented <code>print("big")</code> is skipped. The last line is not indented, so it runs either way and prints <code>done</code>.',
                'cpp' => '<code>5 &gt; 10</code> is false, so the line inside the braces is skipped. The last line is after the braces, so it runs either way and prints <code>done</code>.',
            ],
        ],
        [
            'question' => 'Which one <b>checks</b> whether <code>x</code> is 3?',
            'choices' => ['<code>x = 3</code>', '<code>x == 3</code>', '<code>x === 3</code>'],
            'answer' => 1,
            'why' => [
                'py' => '<code>==</code> asks "are they equal?". A single <code>=</code> puts 3 into <code>x</code>; in an <code>if</code> Python stops with an error. <code>===</code> doesn\'t exist in Python.',
                'cpp' => '<code>==</code> asks "are they equal?". A single <code>=</code> puts 3 into <code>x</code>, and sadly <code>if (x = 3)</code> still compiles: it is always true. That is a classic contest bug. <code>===</code> doesn\'t exist in C++.',
            ],
        ],
        [
            'question' => 'The statement says to print <code>YES</code>. Your program prints <code>Yes</code>. What does the judge say?',
            'choices' => [
                'Accepted: the judge ignores capitals.',
                'Wrong answer.',
                'Accepted, with a warning.',
            ],
            'answer' => 1,
            'why' => 'The judge compares your output letter by letter with the right answer, and <code>Yes</code> is not <code>YES</code>. Only when a statement says capitals don\'t matter will both be accepted.',
        ],
    ],
];
