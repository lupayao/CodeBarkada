// ▶ Watch it run (resources/views/learn/tracer.blade.php).
// The server has already drawn every step and hidden all but one. This file only shows a
// different step, so Restart / Back / Step don't reload the page, and it adds Play / Pause.
// Without this file the buttons are plain links (?step=3#watch) and the page still works.
(function () {
    var tracer = document.querySelector('.tracer');
    if (!tracer) return;   // a lesson without a trace

    var steps = tracer.querySelectorAll('.tracer-step');
    var last = steps.length - 1;
    var current = parseInt(tracer.dataset.current, 10) || 0;
    var playButton = tracer.querySelector('[data-tracer-play]');
    var news = tracer.querySelector('[data-tracer-news]');
    var timer = null;   // set while playing

    // The Play controls are hidden for pages without JavaScript; this page has it.
    tracer.querySelector('.tracer-player').hidden = false;

    // 1. Show step n and hide the others.
    function show(n) {
        current = Math.max(0, Math.min(n, last));
        steps.forEach(function (step) {
            step.hidden = Number(step.dataset.step) !== current;
        });

        // Keep the address in step with the page, so refreshing (or sharing the link) opens this step.
        // replaceState: no new history entry per step, so the browser's Back button leaves the lesson.
        var url = new URL(window.location.href);
        if (current === 0) url.searchParams.delete('step');
        else url.searchParams.set('step', current);
        url.hash = 'watch';
        history.replaceState(null, '', url);

        // Screen readers say what the step did. Emptying first makes them repeat a note that hasn't changed.
        var note = steps[current].querySelector('.tracer-note').textContent.replace(/\s+/g, ' ').trim();
        news.textContent = '';
        setTimeout(function () { news.textContent = note; }, 50);
    }

    // 2. Restart / Back / Step: show the step without reloading.
    tracer.addEventListener('click', function (event) {
        var link = event.target.closest('[data-go]');
        if (!link) return;
        // Ctrl+click, middle click, ...: let the browser open the link in a new tab as usual.
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();

        // Which button was it? 0 Restart, 1 Back, 2 Step (each step has the same three, in this order).
        var row = Array.prototype.indexOf.call(link.parentElement.children, link);
        pause();
        show(Number(link.dataset.go));

        // The button that was clicked is now hidden. Put the keyboard focus on the same button
        // in the new step, or on the first one that still works (Step is off at the end).
        var buttons = steps[current].querySelectorAll('.btn');
        var same = buttons[row];
        if (same && !same.classList.contains('disabled')) {
            same.focus();
        } else {
            var working = steps[current].querySelector('.btn[data-go]');
            if (working) working.focus();
        }
    });

    // 3. Play / Pause. Play runs one step right away, then one step every few moments.
    function speed() {
        var checked = tracer.querySelector('input[name="tracer-speed"]:checked');
        return checked ? Number(checked.value) : 1200;
    }

    function tick() {
        show(current + 1);
        if (current >= last) {
            pause();   // the program has finished
        } else {
            timer = setTimeout(tick, speed());   // reads the speed every time, so changing it works while playing
        }
    }

    function play() {
        playButton.textContent = '⏸ Pause';
        if (current >= last) {
            show(0);                              // at the end, Play starts over:
            timer = setTimeout(tick, speed());    // show "Ready" for one beat, then go on
        } else {
            tick();
        }
    }

    function pause() {
        clearTimeout(timer);
        timer = null;
        playButton.textContent = '▶ Play';
    }

    playButton.addEventListener('click', function () {
        if (timer) pause();
        else play();
    });
})();
