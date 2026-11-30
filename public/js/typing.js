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

    // 3. Pasting doesn't count as typing.
    box.addEventListener('paste', function (event) { event.preventDefault(); });

    // 4. A clock counting up from when the page opened (the server keeps the real time).
    if (timer) {
        var start = Date.now();
        timer.classList.remove('d-none');
        setInterval(function () {
            timer.textContent = Math.floor((Date.now() - start) / 1000) + ' s';
        }, 1000);
    }

    box.focus();
})();
