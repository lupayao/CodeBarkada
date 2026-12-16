<?php

/*
 * Island 2, lesson 1: reading input.
 * Any text can be one string for both tracks, or ['py' => ..., 'cpp' => ...].
 * See 1-1.php for every part of a lesson file. New here: the example's 'input' (what the judge
 * types, one line per input line) and 'read' in the trace (how many input lines a step reads).
 */

return [
    'title' => 'Reading input',
    'minutes' => 12,
    'goal' => 'Read words and numbers the judge types, and turn text into numbers.',

    'intro' => [
        'py' => 'A contest program never asks questions. The judge <b>types the input</b> for it, and the program reads it with <code>input()</code>.',
        'cpp' => 'A contest program never asks questions. The judge <b>types the input</b> for it, and the program reads it with <code>cin &gt;&gt;</code> (say "see-in").',
    ],

    'example' => [
        'file' => ['py' => 'greet.py', 'cpp' => 'greet.cpp'],
        'code' => [
            'py' => <<<'CODE'
                name = input()
                age = int(input())
                print("Hello,", name)
                print("Next year you will be", age + 1)
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                #include <string>
                using namespace std;

                int main() {
                    string name;
                    int age;
                    cin >> name;
                    cin >> age;
                    cout << "Hello, " << name << "\n";
                    cout << "Next year you will be " << age + 1 << "\n";
                    return 0;
                }
                CODE,
        ],
        // What the judge types: one array line per line of input.
        'input' => "Ana\n12",
        'output' => "Hello, Ana\nNext year you will be 13",
    ],

    // ▶ Watch it run (see 1-1.php). 'read' => 1: this line reads the next line of input.
    'trace' => [
        'py' => [
            ['line' => 1, 'read' => 1, 'set' => ['name' => '"Ana"'], 'note' => '<code>input()</code> reads the next line of input, "Ana", and it goes into the box <code>name</code>. Input always arrives as <b>text</b>.'],
            ['line' => 2, 'read' => 1, 'set' => ['age' => '12'], 'note' => '<code>input()</code> reads the text "12". <code>int(...)</code> turns that text into the number 12, so we can do math with it.'],
            ['line' => 3, 'print' => 'Hello, Ana', 'note' => '<code>print</code> shows the text and the value in <code>name</code>, with a space between them.'],
            ['line' => 4, 'print' => 'Next year you will be 13', 'note' => '<code>age + 1</code> is worked out first (13), then printed. That only works because <code>age</code> holds a number, not text.'],
        ],
        'cpp' => [
            ['line' => 5, 'note' => 'The program starts at <code>main()</code>.'],
            ['line' => 6, 'set' => ['name' => '""'], 'note' => 'A text box (<code>string</code>) named <code>name</code> is made. It starts empty.'],
            ['line' => 7, 'set' => ['age' => '?'], 'note' => 'A whole-number box named <code>age</code> is made. It holds no useful value yet (shown as ?), so we must read into it before using it.'],
            ['line' => 8, 'read' => 1, 'set' => ['name' => '"Ana"'], 'note' => '<code>cin &gt;&gt; name</code> reads the next word of input, "Ana", into <code>name</code>.'],
            ['line' => 9, 'read' => 1, 'set' => ['age' => '12'], 'note' => '<code>cin &gt;&gt; age</code> reads the next number, 12. Because <code>age</code> is an <code>int</code>, <code>cin</code> reads it as a number.'],
            ['line' => 10, 'print' => 'Hello, Ana', 'note' => '<code>cout</code> prints the greeting. The space after the comma is inside the quotes.'],
            ['line' => 11, 'print' => 'Next year you will be 13', 'note' => '<code>age + 1</code> is worked out first (13), then printed.'],
            ['line' => 12, 'note' => '<code>return 0;</code> ends the program.'],
        ],
    ],

    'explain' => [
        [
            'title' => 'Who types the input?',
            'body' => 'In a contest, <b>the judge does</b>. It feeds each test\'s input to your program, then compares what your program prints with the right answer. The input is ready before your program starts; your program just reads it, line by line, from the top.',
        ],
        [
            'title' => ['py' => 'input() always gives text', 'cpp' => 'cin >> reads into the box\'s type'],
            'body' => [
                'py' => '<code>input()</code> reads one whole line and gives it back as <b>text</b> (a <code>str</code>), even when it looks like a number. Wrap it in <code>int(...)</code> to get a whole number: <code>age = int(input())</code>. Forget the <code>int</code>, and <code>age + 1</code> stops with an error.',
                'cpp' => '<code>cin &gt;&gt; x</code> skips any spaces and new lines, then reads the next word or number into <code>x</code>. The box decides how: an <code>int</code> box reads a whole number, a <code>string</code> box reads one word (it stops at a space).',
            ],
        ],
        [
            'title' => 'Several values on one line',
            'body' => [
                'py' => 'Input like <code>3 5</code> is one line. <code>input().split()</code> cuts it at the spaces into <code>["3", "5"]</code>, and <code>map(int, ...)</code> turns each piece into a number: <code>a, b = map(int, input().split())</code>. You will use this line in almost every contest problem.',
                'cpp' => 'Input like <code>3 5</code> needs nothing special: <code>cin &gt;&gt; a &gt;&gt; b;</code> reads 3 into <code>a</code> and 5 into <code>b</code>. It works the same whether the numbers are on one line or on two, because <code>cin</code> skips spaces and new lines.',
            ],
        ],
        [
            'title' => 'Contest tip: never print a question',
            'body' => [
                'py' => 'At home you might write <code>input("Enter your age: ")</code>. In a contest, that text is printed too, and the judge sees it as part of your answer, so the answer is marked wrong. Just write <code>input()</code>.',
                'cpp' => 'At home you might print <code>"Enter your age: "</code> before reading. In a contest, the judge sees that text as part of your answer, so the answer is marked wrong. Just read.',
            ],
        ],
    ],

    // 📖 Read more (see 1-1.php).
    'read' => [
        'py' => 'Section 1.2: Input and output. It shows how contest programs read input; the C++ <code>cin</code> there does what <code>input().split()</code> does here.',
        'cpp' => 'Section 1.2: Input and output: reading with <code>cin</code>, and the input format of a typical contest problem.',
    ],

    'remember' => [
        'In a contest, the judge types the input. Never print a question before reading.',
        ['py' => '<code>input()</code> gives text. Use <code>int(input())</code> for a number.', 'cpp' => '<code>cin &gt;&gt; x</code> reads the next word or number into <code>x</code>, skipping spaces and new lines.'],
        ['py' => 'Two numbers on one line: <code>a, b = map(int, input().split())</code>.', 'cpp' => 'Two numbers: <code>cin &gt;&gt; a &gt;&gt; b;</code>, on one line or two.'],
    ],

    // Fill in the blanks (see 1-1.php). 'input' is what the judge types for the exercise.
    'exercises' => [
        [
            'task' => 'Read a whole number and print double it.',
            'input' => '21',
            'output' => '42',
            'code' => [
                'py' => <<<'CODE'
                    n = [?int?](input())
                    print(n * 2)
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int n;
                        [?cin?] >> n;
                        cout << n * 2 << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'input() gives the text "21". Which word turns text into a whole number?', 'cpp' => 'Which word reads input? It sounds like "see-in".'],
                ['py' => 'Without it, n * 2 would print "2121": text repeated twice.', 'cpp' => 'It is the opposite of cout.'],
            ],
            'also' => [
                'py' => [],
                'cpp' => ['cin' => ['std::cin']],
            ],
        ],
        [
            'task' => 'Two numbers come on one line. Print their sum.',
            'input' => '3 5',
            'output' => '8',
            'code' => [
                'py' => <<<'CODE'
                    a, b = map(int, input().[?split?]())
                    print([?a + b?])
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        int a, b;
                        cin >> a [?>>?] b;
                        cout << [?a + b?] << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'The line "3 5" has to be cut at the space into two pieces.', 'cpp' => 'The arrows point the way the input flows: from cin into the boxes.'],
                'Then add the two boxes together.',
            ],
            'also' => [
                'py' => ['a + b' => ['a+b', 'b + a', 'b+a']],
                'cpp' => ['a + b' => ['a+b', 'b + a', 'b+a']],
            ],
        ],
    ],

    // 🧠 Check yourself (see 1-1.php).
    'quiz' => [
        [
            'question' => 'The judge types <code>7</code>. What does this print?',
            'code' => [
                'py' => "x = input()\nprint(x + x)",
                'cpp' => "string x;\ncin >> x;\ncout << x + x << \"\\n\";",
            ],
            'output' => true,
            'choices' => ['14', '77', 'x + x'],
            'answer' => 1,
            'why' => [
                'py' => '<code>input()</code> gives the <b>text</b> "7", and adding two texts joins them: "77". For 14, read it as a number: <code>x = int(input())</code>.',
                'cpp' => '<code>x</code> is a <code>string</code>, so it holds the text "7", and <code>+</code> on two strings joins them: "77". For 14, make <code>x</code> an <code>int</code>.',
            ],
        ],
        [
            'question' => 'Why must a contest program <b>not</b> print "Enter a number:" before reading?',
            'choices' => [
                'It makes the program too slow.',
                'The judge waits for it before typing the input.',
                'The judge counts it as part of your output, so the answer is wrong.',
            ],
            'answer' => 2,
            'why' => 'The judge compares <b>everything</b> your program prints with the right answer. The input is already there; it doesn\'t wait for a question. An extra line of text makes the whole answer wrong.',
        ],
        [
            'question' => [
                'py' => 'The input is <code>10 20</code> on one line. What happens with <code>a = int(input())</code>?',
                'cpp' => 'The input is <code>10 20</code> on one line. What happens with <code>int a; cin &gt;&gt; a;</code>?',
            ],
            'choices' => [
                '<code>a</code> gets 10',
                '<code>a</code> gets 1020',
                'The program stops with an error',
            ],
            'answer' => ['py' => 2, 'cpp' => 0],
            'why' => [
                'py' => '<code>input()</code> reads the whole line, "10 20". <code>int()</code> can\'t turn text with a space in it into one number, so the program stops with an error. Use <code>a, b = map(int, input().split())</code>.',
                'cpp' => '<code>cin &gt;&gt; a</code> reads one number and stops at the space, so <code>a</code> gets 10. The 20 waits for the next <code>cin &gt;&gt;</code>.',
            ],
        ],
    ],
];
