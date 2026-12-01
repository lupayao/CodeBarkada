@extends('layouts.app')

@section('title', 'Typing basics')

@section('content')
    <div class="mb-4">
        <span class="kicker">Typing lesson</span>
        <h1 class="mt-2">Typing basics</h1>
        <p class="text-body-secondary mb-0">
            @if ($firstTime)
                Read this before your first typing test. It takes about 5 minutes, and it will make you faster for years.
            @else
                A quick refresher on posture, the home row and which finger presses which key.
            @endif
        </p>
    </div>

    <div class="row g-4">
        <div class="col-lg-8 d-flex flex-column gap-4">

            {{-- 1. Posture --}}
            <section class="card p-4" aria-labelledby="lesson-posture">
                <h2 class="h4" id="lesson-posture"><span class="lesson-num">1</span> Sit like a pro</h2>
                <ul class="mb-0">
                    <li>Sit up straight with your <b>feet flat</b> on the floor.</li>
                    <li>Keep your <b>elbows bent</b> at about a right angle, close to your body.</li>
                    <li>Let your <b>wrists float</b> just above the keyboard. Don't rest them on the desk while typing.</li>
                    <li>The top of the screen should be at about <b>eye level</b>, an arm's length away.</li>
                    <li>Rest your eyes and stretch your hands every 20 to 30 minutes.</li>
                </ul>
            </section>

            {{-- 2. Home row --}}
            <section class="card p-4" aria-labelledby="lesson-home">
                <h2 class="h4" id="lesson-home"><span class="lesson-num">2</span> Start from the home row</h2>
                <p>
                    Your fingers always start, and always come back to, the <b>home row</b>:
                    left hand on <kbd>A</kbd> <kbd>S</kbd> <kbd>D</kbd> <kbd>F</kbd>, right hand on
                    <kbd>J</kbd> <kbd>K</kbd> <kbd>L</kbd> <kbd>;</kbd>. Both thumbs rest on the <kbd>Space</kbd> bar.
                </p>
                <p class="mb-0">
                    Feel the small <b>bumps on F and J</b>? They are there so your index fingers can find home
                    <b>without looking down</b>. Every key is reached by moving one finger away from home, then back.
                </p>
            </section>

            {{-- 3. Which finger presses which key --}}
            <section class="card p-4" aria-labelledby="lesson-fingers">
                <h2 class="h4" id="lesson-fingers"><span class="lesson-num">3</span> Which finger presses which key</h2>
                <p>Each color is one finger. The same finger on both hands has the same color. Home-row keys have a yellow outline.</p>

                {{-- The keyboard picture: scrolls sideways on phones --}}
                <div class="overflow-x-auto mb-3">
                    <div class="kb" role="img" aria-label="A QWERTY keyboard colored by finger. The table below lists the same keys.">
                        @foreach ($keyboard as $row)
                            <div class="kb-row">
                                @foreach ($row as $key)
                                    <span @class(['kb-key', 'kb-'.$key['tone'], 'kb-home' => $key['home'], 'kb-bump' => $key['bump']])
                                          style="flex-grow: {{ $key['width'] }}">
                                        @if ($key['shift']) <small>{{ $key['shift'] }}</small> @endif
                                        {{ $key['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Legend: the colors also have names --}}
                <ul class="list-inline small mb-3">
                    @foreach (['pinky' => 'Pinky', 'ring' => 'Ring', 'middle' => 'Middle', 'index' => 'Index', 'thumb' => 'Thumb'] as $tone => $name)
                        <li class="list-inline-item me-3">
                            <span class="legend-dot d-inline-block kb-{{ $tone }}" aria-hidden="true"></span> {{ $name }}
                        </li>
                    @endforeach
                </ul>

                {{-- The same thing as a table (also for screen readers) --}}
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th scope="col">Finger</th><th scope="col">Keys (with their Shift symbol)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($fingers as $finger)
                                <tr>
                                    <th scope="row" class="text-nowrap fw-normal">
                                        <span class="legend-dot d-inline-block kb-{{ $finger['tone'] }}" aria-hidden="true"></span> {{ $finger['name'] }}
                                    </th>
                                    <td class="font-monospace small">{{ implode('  ·  ', $finger['keys']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 4. Keys coders use --}}
            <section class="card p-4" aria-labelledby="lesson-code">
                <h2 class="h4" id="lesson-code"><span class="lesson-num">4</span> Keys coders use a lot</h2>
                <ul class="mb-0">
                    <li>
                        <b>Shift with the other hand.</b> For a capital <kbd>A</kbd> (left hand), hold the <b>right</b> Shift.
                        For <kbd>(</kbd> (right hand, on <kbd>9</kbd>), hold the <b>left</b> Shift.
                    </li>
                    <li>
                        Brackets <kbd>[</kbd> <kbd>]</kbd> and braces <kbd>{</kbd> <kbd>}</kbd> are just right of <kbd>P</kbd>:
                        your <b>right pinky</b> reaches up for them.
                    </li>
                    <li>
                        <kbd>;</kbd> (end of every C++ line) is the right pinky's <b>home key</b>.
                        <kbd>=</kbd> and <kbd>-</kbd> are on the top row, also right pinky.
                    </li>
                    <li>
                        <kbd>&lt;</kbd> and <kbd>&gt;</kbd> are Shift + <kbd>,</kbd> and Shift + <kbd>.</kbd>
                        (right middle and right ring fingers), used in <code>cin &gt;&gt; n</code> and <code>i &lt; n</code>.
                    </li>
                </ul>
            </section>

            {{-- 5. How to improve --}}
            <section class="card p-4" aria-labelledby="lesson-improve">
                <h2 class="h4" id="lesson-improve"><span class="lesson-num">5</span> How to get faster</h2>
                <ul class="mb-0">
                    <li><b>Accuracy first, speed follows.</b> Typing slowly and correctly builds the right finger habits.</li>
                    <li><b>Don't look at the keys.</b> It feels slow at first, but it's the only way to get really fast.</li>
                    <li><b>Use the right finger</b> even when another one feels easier.</li>
                    <li><b>Practice a little, often.</b> 10 minutes a day beats one hour once a week.</li>
                    <li>
                        In the typing test, the passage <b>submits by itself</b> once every character is typed correctly.
                        Fix mistakes with <kbd>Backspace</kbd>, but <b>every wrong key still lowers your accuracy</b>,
                        and accuracy earns badges like <b>Tumpak (Spot On)</b>.
                    </li>
                </ul>
            </section>

            {{-- 6. History --}}
            <section class="card p-4" aria-labelledby="lesson-history">
                <h2 class="h4" id="lesson-history"><span class="lesson-num">6</span> Why is it called QWERTY?</h2>
                <p>
                    Look at the first six letters of the top row: <kbd>Q</kbd> <kbd>W</kbd> <kbd>E</kbd> <kbd>R</kbd> <kbd>T</kbd> <kbd>Y</kbd>.
                    This layout comes from the typewriter built by <b>Christopher Latham Sholes</b>, an American newspaper
                    editor and inventor, who patented it in <b>1868</b>. The gun and sewing-machine maker
                    <b>E. Remington and Sons</b> bought the design and began selling it in the 1870s.
                </p>
                <p>
                    Why aren't the letters in ABC order? The famous story is that early typewriters jammed when
                    neighboring metal arms (typebars) hit the paper one after another, so letter pairs used together
                    often were spread apart. Historians still argue about how true this is. Telegraph operators,
                    who were among the first typists, may also have shaped the layout.
                </p>
                <p>
                    People have tried to replace QWERTY with faster layouts, such as <b>Dvorak</b> (1936, by
                    August Dvorak) and <b>Colemak</b> (2006, by Shai Coleman), which put the most-used letters on the home row.
                    But QWERTY was already everywhere, so it stayed the standard. It's on the computers in our lab
                    and at programming contests, which is why we practice on it.
                </p>
                <p class="mb-0 small text-body-secondary">
                    Fun fact: computer keyboards kept the typewriter layout even though they have no arms that can jam.
                </p>
            </section>
        </div>

        {{-- Side column: what's in the lesson, and the finish button --}}
        <div class="col-lg-4">
            <div class="card p-4 lesson-aside">
                <h2 class="h5">In this lesson</h2>
                <ol class="small mb-4">
                    <li><a href="#lesson-posture">Sit like a pro</a></li>
                    <li><a href="#lesson-home">Start from the home row</a></li>
                    <li><a href="#lesson-fingers">Which finger presses which key</a></li>
                    <li><a href="#lesson-code">Keys coders use a lot</a></li>
                    <li><a href="#lesson-improve">How to get faster</a></li>
                    <li><a href="#lesson-history">Why is it called QWERTY?</a></li>
                </ol>
                @unless ($firstTime)
                    <a class="btn btn-outline-light w-100" href="{{ route('typing.show') }}">Back to typing</a>
                @endunless
            </div>
        </div>
    </div>

    {{-- The finish button is only at the very end, after all six parts --}}
    @if ($firstTime)
        <div class="card p-4 mt-4 text-center">
            <p class="mb-3">Read all six parts? Put your fingers on the home row: <kbd>A</kbd> <kbd>S</kbd> <kbd>D</kbd> <kbd>F</kbd> &nbsp; <kbd>J</kbd> <kbd>K</kbd> <kbd>L</kbd> <kbd>;</kbd></p>
            <form method="POST" action="{{ route('typing.lesson.finish') }}">
                @csrf
                <button class="btn btn-primary btn-lg" type="submit">I've read the lesson. Start typing!</button>
            </form>
        </div>
    @endif
@endsection
