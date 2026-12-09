<?php

/*
 * Island 1, lesson 1: printing output.
 * Any text can be one string for both tracks, or ['py' => ..., 'cpp' => ...].
 */

return [
    'title' => 'Say hello: printing output',
    'minutes' => 10,
    'goal' => 'Make the computer print exactly the text you want.',

    'intro' => [
        'py' => 'Every program you write for a contest ends the same way: it <b>prints an answer</b>. In Python, one word does it: <code>print</code>.',
        'cpp' => 'Every program you write for a contest ends the same way: it <b>prints an answer</b>. In C++, you send text to <code>cout</code> (say "see-out").',
    ],

    'example' => [
        'file' => ['py' => 'hello.py', 'cpp' => 'hello.cpp'],
        'code' => [
            'py' => <<<'CODE'
                print("Mabuhay, CodeBarkada!")
                print("Ready for NOI.PH")
                CODE,
            'cpp' => <<<'CODE'
                #include <iostream>
                using namespace std;

                int main() {
                    cout << "Mabuhay, CodeBarkada!" << "\n";
                    cout << "Ready for NOI.PH" << "\n";
                    return 0;
                }
                CODE,
        ],
        'output' => "Mabuhay, CodeBarkada!\nReady for NOI.PH",
    ],

    /*
     * ▶ Watch it run: what happens when the example runs, one step per line that runs.
     *   'line'  => the line that runs (the example's first line is 1; blank lines count too)
     *   'set'   => boxes (variables) this line puts a value in, written as they look in code: ['members' => '24']
     *   'print' => the line of text this line prints
     *   'note'  => one or two sentences about what happens
     * List only what changes: boxes and output carry over to the next steps by themselves.
     * The test checks that every 'line' exists and that the prints add up to the 'output' above.
     */
    'trace' => [
        'py' => [
            ['line' => 1, 'print' => 'Mabuhay, CodeBarkada!', 'note' => 'Python starts at the top. <code>print</code> shows the text inside the quotes, then moves to a new line.'],
            ['line' => 2, 'print' => 'Ready for NOI.PH', 'note' => 'The next line runs, and its text lands on the new line. That was the last line, so the program ends.'],
        ],
        'cpp' => [
            ['line' => 4, 'note' => 'Every C++ program starts running at <code>main()</code>. The lines above it only set things up.'],
            ['line' => 5, 'print' => 'Mabuhay, CodeBarkada!', 'note' => 'The text flows into <code>cout</code> and shows on the screen. Then <code>"\n"</code> moves to a new line.'],
            ['line' => 6, 'print' => 'Ready for NOI.PH', 'note' => 'The second message lands on the new line.'],
            ['line' => 7, 'note' => '<code>return 0;</code> ends the program and tells the computer "finished, no problems".'],
        ],
    ],

    'explain' => [
        [
            'title' => ['py' => 'What print() does', 'cpp' => 'What cout << does'],
            'body' => [
                'py' => '<code>print(...)</code> shows what is inside the brackets, then moves to a new line. Two prints give two lines.',
                'cpp' => '<code>cout &lt;&lt; ...</code> sends text to the screen. The arrows point the way the text flows: into <code>cout</code>. <code>"\n"</code> means "new line". Without it, both messages would stick together on one line.',
            ],
        ],
        [
            'title' => 'Text goes inside quotes',
            'body' => 'Text in double quotes, like <code>"Ready for NOI.PH"</code>, is called a <b>string</b>. The computer prints it exactly as written, spaces and all. Without the quotes, it would think <code>Ready</code> is the name of something.',
        ],
        [
            'title' => ['py' => 'Why is it so short?', 'cpp' => 'The lines around cout'],
            'body' => [
                'py' => 'Python runs your file from top to bottom, one line at a time. There is nothing else to set up. In C++, the same program needs a few extra lines around it.',
                'cpp' => '<code>#include &lt;iostream&gt;</code> brings in the tools for input and output. <code>int main() { ... }</code> is where every C++ program starts. <code>return 0;</code> tells the computer "finished, no problems". Every statement ends with a semicolon <code>;</code>.',
            ],
        ],
        [
            'title' => 'Contest tip: the judge checks every character',
            'body' => 'A contest judge compares your output with the correct answer. <code>Ready for NOI.PH</code> and <code>ready for NOI.PH</code> are different answers, and an extra word like <code>Answer: 5</code> instead of <code>5</code> is marked wrong. Print exactly what the problem asks for, nothing more.',
        ],
    ],

    // 📖 Read more: the matching part of the Competitive Programmer's Handbook (shown after Remember).
    'read' => [
        'py' => 'Section 1.2: Input and output. The book\'s code is C++, but read for the ideas: printing exactly what is asked works the same in Python.',
        'cpp' => 'Section 1.2: Input and output. It shows the <code>cin</code> and <code>cout</code> you will use in every problem.',
    ],

    'remember' => [
        ['py' => '<code>print(...)</code> shows a value and starts a new line.', 'cpp' => '<code>cout &lt;&lt; ...</code> shows a value; add <code>"\n"</code> for a new line.'],
        'Text (a string) goes inside double quotes.',
        'In contests, print exactly what is asked, character for character.',
    ],

    /*
     * Fill in the blanks. Write each blank inside the code as [?answer?].
     * 'also' lists other answers that count too, under the answer they stand in for.
     * The answers stay on the server: the page only gets the code around them.
     */
    'exercises' => [
        [
            'task' => 'Fill in the word that shows text on the screen.',
            'output' => 'Hello, NOI.PH!',
            'code' => [
                'py' => '[?print?]("Hello, NOI.PH!")',
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        [?cout?] << "Hello, NOI.PH!" << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'Look at the example above: which word comes before the brackets?', 'cpp' => 'Look at the example above: which word do the arrows point into?'],
                ['py' => 'Five letters, all lowercase.', 'cpp' => 'Say it "see-out".'],
            ],
            'also' => [
                'py' => [],
                'cpp' => ['cout' => ['std::cout']],
            ],
        ],
        [
            'task' => ['py' => 'Make the program print these two lines.', 'cpp' => 'Make the program print these two lines. Careful: without a new line, they stick together.'],
            'output' => "Island 1\nCleared!",
            'code' => [
                'py' => <<<'CODE'
                    print("Island 1")
                    [?print?]([?"Cleared!"?])
                    CODE,
                'cpp' => <<<'CODE'
                    #include <iostream>
                    using namespace std;

                    int main() {
                        cout << "Island 1" << [?"\n"?];
                        cout << [?"Cleared!"?] << "\n";
                        return 0;
                    }
                    CODE,
            ],
            'hints' => [
                ['py' => 'Each print() makes its own line.', 'cpp' => 'Which two characters inside quotes mean "new line"?'],
                'Text goes inside double quotes, and the judge checks every character, even the "!".',
            ],
            'also' => [
                // Python strings work with single quotes too.
                'py' => ['"Cleared!"' => ["'Cleared!'"]],
                // endl and '\n' also start a new line.
                'cpp' => ['"\n"' => ['endl', "'\\n'"]],
            ],
        ],
    ],

    /*
     * 🧠 Check yourself: multiple-choice questions.
     *   'question' => the question (HTML allowed, like the rest of the lesson)
     *   'code'     => optional code shown above the choices
     *   'output'   => true when the choices are program output (shown exactly, in a code font)
     *   'choices'  => the choices, in the order shown
     *   'answer'   => which choice is right, counting from 0 (can differ per track)
     *   'why'      => the explanation shown after answering
     * The answer and the explanation stay on the server until the member answers.
     */
    'quiz' => [
        [
            'question' => ['py' => 'What does this program print?', 'cpp' => 'What do these lines (inside <code>main()</code>) print?'],
            'code' => [
                'py' => "print(\"Hi\")\nprint(\"NOI.PH\")",
                'cpp' => "cout << \"Hi\";\ncout << \"NOI.PH\" << \"\\n\";",
            ],
            'output' => true,
            'choices' => ['Hi NOI.PH', 'HiNOI.PH', "Hi\nNOI.PH"],
            'answer' => ['py' => 2, 'cpp' => 1],
            'why' => [
                'py' => 'Each <code>print()</code> ends its line, so <code>NOI.PH</code> starts on a new line.',
                'cpp' => '<code>cout</code> adds nothing by itself: no space and no new line. There is no <code>"\n"</code> after <code>"Hi"</code>, so the two words stick together.',
            ],
        ],
        [
            'question' => 'A problem says: "Print the sum." The sum is 5. Which output does the judge accept?',
            'output' => true,
            'choices' => ['Answer: 5', 'The sum is 5', '5'],
            'answer' => 2,
            'why' => 'The judge compares your output with the correct one, character by character. Extra words like <code>Answer:</code> make it a different answer. Print exactly what is asked, nothing more.',
        ],
        [
            'question' => ['py' => 'Why does <code>Ready</code> need quotes in <code>print("Ready")</code>?', 'cpp' => 'Why does <code>Ready</code> need quotes in <code>cout &lt;&lt; "Ready";</code>?'],
            'choices' => [
                'The quotes print it in capital letters.',
                'The quotes make it text (a string), printed exactly as written.',
                'They don\'t: it works the same without quotes.',
            ],
            'answer' => 1,
            'why' => 'Text inside quotes is a <b>string</b>, printed exactly as written. Without quotes, the computer thinks <code>Ready</code> is the name of something (like a variable) and stops with an error.',
        ],
    ],
];
