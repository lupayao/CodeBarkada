// Fill-in-the-blank exercises (resources/views/learn/exercise.blade.php).
// Checks an exercise without reloading the page. The answers are still checked on the server,
// and the page works without this file: then Check simply reloads the page.
(function () {
    var news = document.querySelector('[data-exercise-news]');
    if (!news || !window.fetch) return;

    // 1. Check / Show answer / Try again: one listener on the whole page catches every exercise form,
    //    including the fresh cards swapped in after a check.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches('form[data-exercise]')) return;
        event.preventDefault();

        // Which button was pressed? Show answer and Try again send the form to their own address (formaction).
        var button = event.submitter;
        var url = (button && button.getAttribute('formaction')) || form.action;
        form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });   // no double clicks

        fetch(url, {
            method: 'POST',
            body: new FormData(form),                    // the answers and the @csrf token
            headers: { 'Accept': 'application/json' },  // "send JSON, not a redirect"
        })
            .then(function (response) {
                var type = response.headers.get('Content-Type') || '';
                if (!response.ok || type.indexOf('json') === -1) throw new Error('not a card');
                return response.json();
            })
            .then(function (data) {
                var opened = swapFinish(data.finish);
                swap(form, data.html, opened);
            })
            .catch(function () {
                // Something unexpected (signed out, lesson locked, ...): send the form the normal way,
                // so the server's own page explains what happened.
                form.action = url;
                form.submit();
            });
    });

    // 2. The finish card at the end of the lesson: put the server's fresh one in.
    //    Gives back true when its "I've finished" button has just appeared (the last exercise was solved).
    function swapFinish(html) {
        var old = document.querySelector('[data-lesson-finish]');
        if (!old || !html) return false;

        var holder = document.createElement('div');
        holder.innerHTML = html.trim();
        var fresh = holder.firstElementChild;
        var opened = !old.querySelector('form') && !!fresh.querySelector('form');
        old.replaceWith(fresh);

        return opened;
    }

    // 3. Put the server's fresh exercise card where the old one was.
    function swap(form, html, opened) {
        // Hints that were open stay open.
        var open = [];
        form.querySelectorAll('details').forEach(function (d, i) { if (d.open) open.push(i); });

        var holder = document.createElement('div');
        holder.innerHTML = html.trim();
        var card = holder.firstElementChild;
        form.replaceWith(card);

        var hints = card.querySelectorAll('details');
        open.forEach(function (i) { if (hints[i]) hints[i].open = true; });

        // Screen readers say the result. Emptying first makes them repeat a message that hasn't changed.
        var text = card.querySelector('.exercise-feedback').textContent.replace(/\s+/g, ' ').trim();
        if (opened) text += ' Every exercise is solved: you can now finish the lesson at the bottom of the page.';
        news.textContent = '';
        setTimeout(function () { news.textContent = text; }, 50);

        // The cursor goes where it helps: the first box after "Try again", the end of the
        // first wrong box, or else the Check button.
        var wrong = card.querySelector('[aria-invalid="true"]');
        if (card.hasAttribute('data-fresh')) {
            card.querySelector('.code-blank').focus();
        } else if (wrong) {
            wrong.focus();
            wrong.setSelectionRange(wrong.value.length, wrong.value.length);
        } else {
            card.querySelector('button[type="submit"]').focus();
        }
    }

    // 4. Once a marked box is changed, its old green/red mark no longer applies.
    document.addEventListener('input', function (event) {
        var box = event.target;
        if (!box.classList || !box.classList.contains('code-blank')) return;
        box.classList.remove('is-right', 'is-wrong', 'is-shown');
        box.removeAttribute('aria-invalid');
    });
})();
