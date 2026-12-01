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

    'remember' => [
        ['py' => '<code>print(...)</code> shows a value and starts a new line.', 'cpp' => '<code>cout &lt;&lt; ...</code> shows a value; add <code>"\n"</code> for a new line.'],
        'Text (a string) goes inside double quotes.',
        'In contests, print exactly what is asked, character for character.',
    ],
];
