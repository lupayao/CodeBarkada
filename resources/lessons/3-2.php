<?php

/*
 * Island 3, lesson 2: a chain of choices with elif / else if.
 * See 1-1.php for every part of a lesson file, and 3-1.php for if / else.
 */

return [
    'title' => ['py' => 'More than two choices: elif', 'cpp' => 'More than two choices: else if'],
    'minutes' => 12,
    'goal' => 'Pick one of several answers with a chain of conditions, in the right order.',

    'intro' => [
        'py' => 'Sometimes there are more than two cases: a grade can be A, B, C or "not yet". A chain of <code>if</code>, <code>elif</code> ("else if") and <code>else</code> checks the conditions one by one and runs <b>only the first one that is true</b>.',
        'cpp' => 'Sometimes there are more than two cases: a grade can be A, B, C or "not yet". A chain of <code>if</code>, <code>else if</code> and <code>else</code> checks the conditions one by one and runs <b>only the first one that is true</b>.',
    ],

    'example' => [
        'file' => ['py' => 'grade.py', 'cpp' => 'grade.cpp'],
        'code' => [
            'py' => <<<'CODE'
                score = int(input())
                if score >= 90:
                    print("A")
                elif score >= 80:
                    print("B")
                elif score >= 75:
                    print("C")
                else:
                    print("Not yet")
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                using namespace std;

                int main() {
                    int score;
                    cin >> score;
                    if (score >= 90) {
                        cout << "A\n";
                    } else if (score >= 80) {
                        cout << "B\n";
                    } else if (score >= 75) {
                        cout << "C\n";
                    } else {
                        cout << "Not yet\n";
                    }
                    return 0;
                }
                CODE,
        ],
        'input' => '84',
        'output' => 'B',
    ],

    // ▶ Watch it run (see 1-1.php and 3-1.php).
    'trace' => [
        'py' => [
            ['line' => 1, 'read' => 1, 'set' => ['score' => '84'], 'note' => 'Read the score, 84.'],
            ['line' => 2, 'note' => 'Is <code>84 &gt;= 90</code>? <b>No</b>. Line 3 is skipped, and the chain moves on to the next condition.'],
            ['line' => 4, 'note' => 'Is <code>84 &gt;= 80</code>? <b>Yes</b>! This is the first true condition, so its line runs.'],
            ['line' => 5, 'print' => 'B', 'note' => 'Print B. The rest of the chain is skipped: 84 is also <code>&gt;= 75</code>, but only the <b>first</b> true condition counts.'],
        ],
        'cpp' => [
            ['line' => 4, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 5, 'set' => ['score' => '?'], 'note' => 'A whole-number box named <code>score</code> is made.'],
            ['line' => 6, 'read' => 1, 'set' => ['score' => '84'], 'note' => 'Read the score, 84.'],
            ['line' => 7, 'note' => 'Is <code>84 &gt;= 90</code>? <b>No</b>. Line 8 is skipped, and the chain moves on to the next condition.'],
            ['line' => 9, 'note' => 'Is <code>84 &gt;= 80</code>? <b>Yes</b>! This is the first true condition, so its line runs.'],
            ['line' => 10, 'print' => 'B', 'note' => 'Print B. The rest of the chain is skipped: 84 is also <code>&gt;= 75</code>, but only the <b>first</b> true condition counts.'],
            ['line' => 16, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => 'Only the first true condition runs',
            'body' => [
                'py' => 'Python checks the conditions from the top. As soon as one is true, its block runs and the <b>whole rest of the chain is skipped</b>. If none is true, the <code>else</code> block runs. You can have as many <code>elif</code>s as you need.',
                'cpp' => 'C++ checks the conditions from the top. As soon as one is true, its block runs and the <b>whole rest of the chain is skipped</b>. If none is true, the <code>else</code> block runs. You can have as many <code>else if</code>s as you need.',
            ],
        ],
        [
            'title' => 'The order matters',
            'body' => 'Put the strictest condition first. If the chain started with <code>score &gt;= 75</code>, a score of 95 would stop there and get a C, because 95 is also at least 75. With "at least" conditions, check the biggest number first.',
        ],
        [
            'title' => ['py' => 'A chain is not the same as separate ifs', 'cpp' => 'A chain is not the same as separate ifs'],
            'body' => [
                'py' => 'Three separate <code>if</code>s are three separate questions: every true one runs, so 95 would print A, B and C. <code>elif</code> joins them into one question with one answer.',
                'cpp' => 'Three separate <code>if</code>s are three separate questions: every true one runs, so 95 would print A, B and C. <code>else if</code> joins them into one question with one answer.',
            ],
        ],
        [
            'title' => 'Contest tip: test the borders',
            'body' => 'Most wrong answers with conditions happen exactly at the border: <code>&gt;</code> where it should be <code>&gt;=</code>. Read "at least", "more than", "at most" and "less than" carefully, and test the border numbers themselves (here 90, 89, 80, 79, 75 and 74).',
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => 'Section 1.5: Mathematics, the part on <b>logic</b>, especially the operator ⇒ ("implies"): <i>if A then B</i> is the same idea as an <code>if</code> statement.',

    'remember' => [
        ['py' => '<code>if</code> → <code>elif</code> → <code>elif</code> → <code>else</code>: only the first true block runs.', 'cpp' => '<code>if</code> → <code>else if</code> → <code>else if</code> → <code>else</code>: only the first true block runs.'],
        'Put the strictest condition first.',
        'Test the border values: "at least 75" means 75 itself passes.',
    ],

    // Fill in the blanks (see 1-1.php and 2-1.php).
    'exercises' => [
        [
            'task' => 'Read a whole number. Print <code>positive</code>, <code>negative</code> or <code>zero</code>.',
            'input' => '-4',
            'output' => 'negative',
            'code' => [
                'py' => <<<'CODE'
                    n = int(input())
                    if n > 0:
                        print("positive")
                    [?elif?] n [?<?] 0:
                        print("negative")
                    else:
                        print("zero")
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int n;
                        cin >> n;
                        if (n > 0) {
                            cout << "positive\n";
                        } [?else if?] (n [?<?] 0) {
                            cout << "negative\n";
                        } else {
                            cout << "zero\n";
                        }
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'The middle of a chain is a short word: "else if" squeezed together.', 'cpp' => 'The middle of a chain is two words: "else" and then another "if".'],
                'A negative number is less than 0. Which sign means "less than"?',
            ],
        ],
        [
            'task' => 'Ticket price: children under 12 pay 50, people aged 60 or older pay 70, everyone else pays 100. Read the age and print the price.',
            'input' => '65',
            'output' => '70',
            'code' => [
                'py' => <<<'CODE'
                    age = int(input())
                    if age < 12:
                        print(50)
                    elif age [?>=?] 60:
                        print(70)
                    [?else?]:
                        print(100)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int age;
                        cin >> age;
                        if (age < 12) {
                            cout << 50 << "\n";
                        } else if (age [?>=?] 60) {
                            cout << 70 << "\n";
                        } [?else?] {
                            cout << 100 << "\n";
                        }
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                '"60 or older" includes 60 itself, so > is not enough.',
                'Everyone else: no condition needed.',
            ],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php).
    'quiz' => [
        [
            'question' => 'What does this print?',
            'code' => [
                'py' => "x = 95\nif x >= 75:\n    print(\"C\")\nelif x >= 90:\n    print(\"A\")",
                'cpp' => "int x = 95;\nif (x >= 75) {\n    cout << \"C\\n\";\n} else if (x >= 90) {\n    cout << \"A\\n\";\n}",
            ],
            'output' => true,
            'choices' => ['C', 'A', 'Nothing'],
            'answer' => 0,
            'why' => '95 is at least 75, so the first condition is already true: it prints C and the rest of the chain is skipped. The chain is in the wrong order; check 90 first.',
        ],
        [
            'question' => [
                'py' => 'How many blocks of an <code>if</code> / <code>elif</code> / <code>else</code> chain can run?',
                'cpp' => 'How many blocks of an <code>if</code> / <code>else if</code> / <code>else</code> chain can run?',
            ],
            'choices' => [
                'Always exactly one.',
                'Every block whose condition is true.',
                'At most one; exactly one when the chain ends with <code>else</code>.',
            ],
            'answer' => 2,
            'why' => 'Only the first true block runs. Without an <code>else</code>, it can happen that no condition is true and nothing runs; with an <code>else</code>, one block always runs.',
        ],
        [
            'question' => 'Scores of 75 and up pass. Which condition is right?',
            'choices' => ['<code>score &gt; 75</code>', '<code>score &gt;= 75</code>', '<code>score =&gt; 75</code>'],
            'answer' => 1,
            'why' => '"75 and up" includes 75 itself, so it needs <code>&gt;=</code>. <code>score &gt; 75</code> would fail a score of exactly 75, and <code>=&gt;</code> is not a comparison at all: the program won\'t run.',
        ],
    ],
];
