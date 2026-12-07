// Typing test helpers (resources/views/typing.blade.php).
// Only for show: the real score is worked out on the server, and the page works without this file.
(function () {
    var passage = document.getElementById('typing-passage');
    var box = document.getElementById('typed');
    var timer = document.getElementById('typing-timer');
    if (!passage || !box) return;

    // 1. Put every character of the passage in its own <span>, so each one can be colored.
    var text = passage.textContent;
    passage.textContent = '';
    var spans = [];
    for (var i = 0; i < text.length; i++) {
        var span = document.createElement('span');
        span.textContent = text[i];
        passage.appendChild(span);
        spans.push(span);
    }

    // 2. While typing: green = right, red = wrong, underline = the next character.
    function paint() {
        var typed = box.value.replace(/\r?\n/g, ' ');
        for (var i = 0; i < spans.length; i++) {
            spans[i].className = i < typed.length ? (typed[i] === text[i] ? 'ok' : 'bad') : (i === typed.length ? 'cur' : '');
        }
    }
    box.addEventListener('input', paint);
    paint();

    // 2b. Count every key that adds a character, and every wrong one, even if it is fixed later
    //     with Backspace. The server uses these for accuracy. (Deleting doesn't count as a key.)
    var keystrokesField = document.getElementById('keystrokes');
    var mistakesField = document.getElementById('mistakes');
    var keystrokes = 0;
    var mistakes = 0;
    box.addEventListener('input', function (event) {
        if (!event.inputType || event.inputType.indexOf('insert') !== 0) return;
        var typed = box.value.replace(/\r?\n/g, ' ');
        var end = box.selectionStart;   // the cursor sits just after what was added
        var added = event.data ? event.data.length : 1;
        for (var p = Math.max(0, end - added); p < end; p++) {
            keystrokes++;
            if (typed[p] !== text[p]) mistakes++;
        }
        if (keystrokesField) keystrokesField.value = keystrokes;
        if (mistakesField) mistakesField.value = mistakes;
    });

    // 2c. Once every character is correct, lock the box and submit by itself.
    //     (With mistakes, the member can still press Submit.)
    var form = box.form;
    var sent = false;
    box.addEventListener('input', function () {
        if (sent || box.value.replace(/\r?\n/g, ' ') !== text) return;
        sent = true;
        box.readOnly = true;   // read-only still sends the text; "disabled" would not
        if (timer) timer.textContent = 'Done!';
        form.submit();
    });

    // 3. Pasting doesn't count as typing.
    box.addEventListener('paste', function (event) { event.preventDefault(); });

    // 4. A clock counting up from when the page opened (the server keeps the real time).
    if (timer) {
        var start = Date.now();
        timer.classList.remove('d-none');
        setInterval(function () {
            if (sent) return;
            timer.textContent = Math.floor((Date.now() - start) / 1000) + ' s';
        }, 1000);
    }

    box.focus();
})();
