# CodeBarkada Hub Roadmap

The plan from the first sign-in page to **coding exercises built around the competitions our members join**.
Last updated: December 13, 2026.

**How we work** (from CLAUDE.md): every step starts with a short plan and waits for an OK, is built in small pieces,
comes with tests (`php artisan test`), is checked at phone width (about 390px), and is committed before the next step starts.
Anything that needs installing (`composer require`, a code runner, …) is asked about first.

---

## 1. The goal

CodeBarkada is the coding club's training hub. It builds a **skill profile** for every member from two things:

1. **Typing speed and accuracy**, especially on code symbols, which saves minutes in a timed contest.
2. **Logic and coding**: computational thinking, reading code, and solving programming problems.

The final stage is **coding exercises** that look and feel like real contest problems, so members arrive at
contests already used to the format.

---

## 2. The competitions we're preparing for

The login page names three: **ICSC, NOI.PH and HKICO**. What we know about each, and what that means for the hub:

| Competition | What we know | What the hub must train |
|---|---|---|
| **NOI.PH** (National Olympiad in Informatics – Philippines) | Official rules: the Eliminations allow at least **C++, Java and Python 3**; the **Final allows only C++ and Python 3**. Tasks follow the **official IOI syllabus** (a few may go beyond it). Reference materials published before the contest may be used if cited; web access only to sites the organizers allow. Past Eliminations ran online on HackerRank. | IOI-style problems: read input, print output, meet time limits, partial scores (subtasks). Python 3 and C++ tracks. |
| **ICSC** (International Computer Science Competition) | *To confirm on the official site.* Third-party listings describe three online rounds (Qualification, Pre-Final, Final) and age categories (Juniors: grade 10 and below). Topics listed: algorithmic thinking, logic, data structures, theory, programming fundamentals. Our track description calls it "conceptual + coding problems". | Conceptual and logic questions (Step 14) **and** coding problems (Step 17). Reading English problem statements carefully. |
| **HKICO** (Hong Kong International Computational Olympiad) | *To confirm with the organizer.* Reported as an annual computational olympiad with an online **Heat Round** and a Finals round, open to several languages (Scratch, Blockly, Java, C++, Python). PSHS Grade 7–8 students have joined the Heat Round. | Computational-thinking puzzles and short coding tasks for younger members. |

> **Before Step 14 starts:** the adviser checks each competition's current official rules (rounds, question types,
> time limits, allowed languages) and updates this table. Rules change every year.

### Skills each competition needs → where the hub trains it

| Skill | NOI.PH | ICSC | HKICO | Hub feature |
|---|:-:|:-:|:-:|---|
| Typing code fast and accurately | ✓ | ✓ | ✓ | Typing levels (done) |
| Programming basics in Python or C++ | ✓ | ✓ | ✓ | Learning path (Step 13) |
| Logic and computational thinking | ✓ | ✓ | ✓ | Logic quiz (Step 14) |
| Reading and tracing code | ✓ | ✓ | ✓ | Logic quiz: "what does this print?" (Step 14) |
| CS concepts (data structures, theory) |  | ✓ |  | Logic quiz: concept questions (Step 14) |
| Solving problems with code (input → output) | ✓ | ✓ | ✓ | Coding exercises (Step 17) |
| Time limits, edge cases, partial scores | ✓ | ✓ |  | Coding exercises: hidden tests and subtasks (Step 17) |
| Working under contest time pressure | ✓ | ✓ | ✓ | Practice contests (Step 18) |

---

## 3. Done ✅

### Foundations (Steps 1–9)
- Adviser sign-in, forced change of the default password, roles (adviser and member only).
- Adviser adds members in bulk by pasting a list (school emails only), manages each member (edit details, reset password, delete).
- Member welcome setup: codename, track (Python or C++), coder-bot avatar.
- Member profile page and the adviser dashboard (sign-up progress, tracks, grades, members who need attention).
- Balangay theme on Bootstrap 5.3 (offline, no CDN).

### Step 10: Typing test
- Typing page with server-side timing (can't be faked), WPM and accuracy scoring, anti-paste limit (200 WPM).

### Step 11: Member personal details
- First and last name, birthday (age is calculated, never stored), sex, grade level, section, address.
- Members fill in birthday, sex and address at first sign-in; the adviser can edit everything.

### Step 12: Typing results for the adviser, plus the leaderboard
- Typing summary on each member's Manage page, "Best WPM" column, Typing card on the dashboard.
- `/leaderboard` for members and the adviser: codenames only (no real names), "your rank", sail-colored medals for the top 3.
  Everyone is ranked on one board, whatever their grade (the grade filter and Grade column were removed in December 2026).

### Step 12b: Endless typing levels
- Level 1, 2, 3, … with no top. Each passage is generated new, so it never repeats.
- Six content stages, five levels each: Words → Punctuation → Numbers → Keywords → Symbols → **Code** (in the member's track, never ends).
- Target WPM = 15 + 60 × ln(1 + level ÷ 10); accuracy needed 85% → 90% → 95% → 98%. Fast members must also beat their own recent average by 2 WPM.
- A test only counts if the whole passage is typed. The leaderboard ranks by highest level passed, then best WPM.

### Step 12c: Auto-submit and the typing lesson
- The test submits by itself the moment the text is 100% correct.
- A required lesson before the first test (no skip): posture, home row, keyboard picture colored by finger, keys coders use, how to improve, the history of QWERTY.

### Step 12d: Badges
- Accuracy counts **every wrong key pressed**, even ones fixed with Backspace.
- Badge families, each with Filipino and English names:
  - **Speed:** Sagwan (Paddle) up to Bagyo (Typhoon), then Bagyo ★2, ★3, … with no end.
  - **Levels:** one badge per stage cleared, then Parola (Lighthouse) every 25 levels.
  - **Accuracy:** Tumpak (Spot On), Malinis na Layag (Clean Voyage), Asintado (Sharpshooter).
  - **Improvement:** Hangin sa Layag (Wind in the Sails).
  - **Practice:** Tripulante ng Miyerkules (Wednesday Crew), Mahabang Paglalakbay (Long Voyage).
- Badge shelf with next goals on Profile and the Manage page, speed titles on the leaderboard, "New badges this week" on the dashboard.

### Crew card *(an early piece of the Step 15 skill profile)*
- A card on Home and Profile: codename, track, **typing skill** (level, stage, best WPM, accuracy) and **coding skill**
  (rank by islands cleared: Bagong Tripulante → Mananagwan → Piloto → Kapitan, lessons done, the 11 islands as dots).
- **⬇ Download card**: a 1080 × 1350 PNG (4:5, fits Facebook and Instagram feeds) drawn on the server with PHP GD and
  the fonts in `resources/fonts` (OFL). Codename only: no real name, section or leaderboard rank, because it may be posted publicly.
- The adviser downloads one member's card from the Manage page, or **all cards as a ZIP** (optionally one grade) from Members.
- **Member dashboard** on Home: next lesson and next typing goal, stat tiles (lessons, typing level, best speed, badges,
  active weeks), the voyage strip, a WPM line chart of the last 10 tests (with the next level's target and a table view),
  the 3 closest badges, and recent activity.

---

## 4. Next steps

### Step 13: Learning path *(lessons in the member's track)*
A voyage map of islands, one unit per island, in the member's track (Python or C++). It follows the order on
NOI.PH's Prepare page: **learn to program → math and algorithms → first contests**, and solve real problems early.

| Leg | Islands |
|---|---|
| 1. Learn to program | 1 Output and variables · 2 Input and arithmetic · 3 Conditions · 4 Loops · 5 Lists/arrays and strings · 6 Functions |
| 2. Math and algorithms | 7 Sorting and searching · 8 Math for contests · 9 Prefix sums and speed |
| 3. First-time competitor | 10 Contest format · 11 Your first NOI.PH problem |

Each lesson: **▶ Watch** (an animated code tracer: variables as boxes, a highlighted line, output) → **💡 How it works** →
**🧩 Fill in the blanks** (hints, show answer, checked on the server) → **Check yourself** quiz → **🔥 Stretch**.
Lessons are PHP files in `resources/lessons/` with Python and C++ versions side by side, and they unlock in order.

- **13a (done):** the `lesson_progress` table, the voyage map (`/learn`), lesson pages, the unlock order, lessons 1.1 and 1.2.
- **13b (done):** fill-in-the-blank engine. Blanks are written in the lesson's code as `[?answer?]`, with an optional
  `also` list of other answers that count. Answers are checked on the server and never sent to the page. Check works
  without JavaScript; `public/js/lesson.js` checks without reloading. Hints fold open; **Show answer** appears after
  2 wrong checks. Progress is kept in the session (signing out clears it) until 13d.
- **13c:** animation player and the code tracer (**▶ Watch it run**). Each lesson's `trace` lists its example's steps
  by hand (line, boxes set, line printed, note); no code is run anywhere. The test checks every trace's lines and
  that its prints add up to the example's output.
  - **13c-1 (done):** the tracer without JavaScript: highlighted line, variable boxes (old value crossed out),
    output so far, a note per step, and Restart / Back / Step links (`?step=3#watch`). Traces for lessons 1.1 and 1.2.
  - **13c-2 (done):** `public/js/tracer.js`: steps without reloading, ▶ Play / ⏸ Pause, Slow / Normal / Fast.
    The server draws every step and hides all but one; the script only shows a different step and keeps
    `?step=N` in the address. Play and the speed choice stay hidden without JavaScript, and one `aria-live`
    area reads each step's note to screen readers.
- **13d (done):** quiz, finishing a lesson only after its exercises, lesson progress on the adviser's Manage page.
  - **Decided:** an exercise solved after **Show answer** still counts, so the lesson can be finished, but it is
    marked **"with help"**. Solving it again later without opening the answer makes it "on your own".
  - **13d-1 (done):** exercise progress is saved in the database instead of the session (`lesson_exercises`:
    member, lesson, exercise, answers, marks, wrong checks, `started_at`, `shown_at`, `solved_at`, `solo_at`), so it
    stays after signing out. "With help" = `solved_at` set and no `solo_at`; the card says **✓ Solved with help**
    and offers **🔁 Try again on your own** (empty boxes, wrong checks back to 0, `shown_at` cleared). Solving it
    then without Show answer sets `solo_at`.
  - **13d-2 (done):** a lesson can be finished only after all its exercises are solved (with help counts; a lesson
    without exercises can always be finished, and lessons finished before this rule stay finished). The finish card
    (`learn/finish.blade.php`) says "1 of 2 exercises solved" until then, and `lesson.js` swaps in a fresh one after
    every check, so the button appears as soon as the last exercise is solved.
  - **13d-3 (done):** the 🧠 Check yourself quiz: 2–3 multiple-choice questions per lesson, written in the lesson
    file (`quiz`: question, optional code, choices, `answer`, `why`; the answer can differ per track). The answer and
    explanation stay on the server. The **first answer is saved for good** (`lesson_quiz_answers`: `first_choice`,
    `first_right`, `last_choice`) for the skill profile; a wrong answer can be tried again, and the explanation shows
    only after the right answer. It does **not** block finishing the lesson. `lesson.js` checks without reloading.
  - **13d-4 (done):** lesson progress for the adviser. Each member's Manage page has a **Learning path** card
    (lessons finished, exercises solved and with help, help rate, quiz first tries, and a row per lesson), and the
    All members table has **Lessons** and **Help rate** columns. Above 40% (after 4 solves) shows **⚑ Worth a talk**
    (see Coding badges below).
- **13e (done):** a Resources page and "Keep sailing" links at the end of every island.
  - **Resources page:** courses, online judges, the NOI.PH Discord, the NOI.PH tutorial, the video
    "Tutorial: Introduction to Competitive Programming" (where it fits is decided after the adviser watches it),
    the free **Competitive Programmer's Handbook** (CPH), and the **NOI.PH past problems archive**.
  - **NOI.PH archive** (Eliminations and Finals, 2014–2026, no editorials): start with the Eliminations, Finals later.
    2014–2019 are on HackerRank (statements readable; some old judge data is broken, so treat them as reading and
    offline practice), 2020–2021 on Codeforces (the 2021 Eliminations need the NOI.PH group), later years as PDFs.
    NOI.PH is moving all of it to its new judge, Hurado (practice.noi.ph); link there when a problem has moved.
  - **📖 Read more** per island, from the CPH:

    | Island | CPH chapter |
    |---|---|
    | 1–2 Output, variables, input, arithmetic | 1 Introduction (input/output, numbers, maths) |
    | 5 Lists/arrays and strings | 4 Data structures |
    | 7 Sorting and searching | 3 Sorting (with binary search) |
    | 8 Math for contests | 21 Number theory |
    | 9 Prefix sums and speed | 2 Time complexity, 9 Range queries |
    | After the islands (Step 17 topics) | 5 Complete search, 6 Greedy, 7 DP, 8 Amortized analysis (two pointers), 10 Bits, 11–13 Graphs |

  - **Keep sailing:** matching CSES problems (the CPH's own problem set) at the end of every island, and for
    Islands 10–11 easy NOI.PH Eliminations problems.
  - **Done (13e):** the **Resources** page (`/resources`, in both navbars; links in `resources/lessons/resources.php`),
    each island's Handbook chapter (`read`) and CSES problems (`practice`, from Island 4: they all need loops) in
    `pathway.php`, shown on the voyage map, and a **📖 Read more** section at the end of every lesson (the lesson's
    Handbook section, `read` in the lesson file) with **🧭 Keep sailing** on each island's last lesson.
    Still to add: the NOI.PH Discord (needs the invite link) and the NOI.PH problems for Islands 10–11 (with 13f).
- **13f-1 (done):** an **Input** panel in ▶ Watch it run. A lesson's example can have `input` (what the judge
  types), and a trace step `'read' => 1` uses up the next input line. The panel shows lines already read (dimmed,
  ✓), the line this step just read (yellow) and lines still waiting, with "X of N lines read". Exercises with
  `input` show it beside the expected output. A test checks that every trace reads exactly the example's input lines.
- **13f-2 (done): Island 2, Input and arithmetic** (3 lessons, CPH sections 1.2–1.3):
  - **2.1 Reading input:** `input()` / `int(input())`, `cin >>`, several values on one line; no prompts in contests.
  - **2.2 Arithmetic:** `/` vs `//` (Python) and integer division (C++), `%` (even/odd, last digit, minutes),
    order of operations, how negative numbers divide in each language.
  - **2.3 Contest input: fast and big:** reading the Input section and constraints, fast input (`sys.stdin.readline`;
    `ios::sync_with_stdio(0); cin.tie(0);`), `long long` (C++) and Python's big integers, testing with the sample.
  - Each lesson has a traced example with input, 2 exercises with input, a 3-question quiz and a 📖 Read more.
    Island 2 has no CSES `practice` (every CSES problem needs loops; they start at Island 4).
- **13f and later:** lesson content, one island per step. **Every new lesson uses the resources, not only links to them:**
  - a `read` pointing to its Handbook **section**;
  - contest tips from the Handbook where they belong (Island 2: fast input, `ios::sync_with_stdio(0); cin.tie(0);`
    in C++ and `sys.stdin` in Python; Island 8: answers "modulo 10⁹+7"; Island 9: which input size allows which
    time complexity);
  - NOI.PH-style practice: Islands 10–11 walk through a real, easy NOI.PH Eliminations problem (described in our own
    words, linking to the original), and some quiz questions ask what output a NOI.PH-style statement expects;
  - the island's `practice` CSES problems checked on cses.fi before adding them.

### Step 14: Logic quiz *(the second half of the skill profile)*
Trains the conceptual and computational-thinking parts of ICSC, HKICO and NOI.PH.

- **14a: Question bank (adviser).** The adviser adds and edits questions.
  - **Question types:** multiple choice, short answer (a number or word), and "what does this code print?" shown in Python or C++ to match the member's track.
  - **Categories:** Logic and patterns · Code tracing · Algorithms (sorting, searching, recursion) · Data structures (arrays, stacks, queues, trees, graphs) · Math for CS (binary, modulo, counting).
  - **Difficulty:** 1–5. Each question has an explanation shown after answering.
- **14b: Taking a quiz (member).** Short timed quiz sets (for example 10 questions in 15 minutes), mixing categories, with the timer kept on the server as in the typing test.
- **14c: Results and review.** A score per category, review of wrong answers with explanations, quiz history, and the adviser's view of each member's results.
- **Open decisions:** who writes the first questions (the adviser, or a starter set we prepare together); whether quizzes adapt to the member's level like typing does.

### Step 15: Skill profile
Combines everything into one picture per member.

- Typing (level, best WPM, accuracy) plus logic (score per category) plus coding (exercise points) shown as bars,
  with **strengths and focus areas**.
- **Exercise points:** solved on your own = **1**, solved "with help" (after Show answer) = **0.5**, not solved = 0.
  When two members have the same points, the one with fewer "with help" solves ranks higher.
  The numbers are constants in the service, so they can be changed in one place.
- Suggestions such as "Practice Code tracing" or "Typing: work on accuracy at the Symbols stage".
- Progress over time (month by month). The adviser sees every member's profile and a club-wide view of weak spots.
- **Open decision:** how the overall score is weighted (for example typing 30%, logic 70%).

### Step 16: Leaderboard and reward extras
- Leaderboard tabs: **Typing · Coding · Logic · Overall**. Typing and coding are ranked separately, so neither
  score swallows the other.
- "Most improved this month", so beginners have something to win.
- Logic badges (for example a category mastered) in the same both-names style.
- **Coding badges**, separate from the typing badges (Speed, Levels, Accuracy, Improvement, Practice stay typing-only):
  - New families such as ⚓ Islands (finish an island) and 🧭 Exercises (solo solves), saved in the same
    `user_badges` table with their own keys (for example `island-3`). The badge shelf shows two sections:
    ⌨️ Typing and 💻 Coding.
  - **Help ceiling:** an island or lesson badge needs every exercise solved, with **at most 25% "with help"**.
    Over that, the lesson is still finished but the badge waits, and the shelf says which exercises to solve again
    on your own. Badges, once earned, are never taken away.
  - **Adviser:** each member's help rate is shown, and anyone **above 40%** is flagged for a talk, not a penalty
    (only after **at least 4 solved exercises**, so one early "Show answer" doesn't flag a beginner).
- Coder-bot unlocks at certain ranks (colors and small accessories).

### Step 17: Coding exercises 🎯 *(the target of this roadmap)*
Contest-style problems: read input, print output, pass the tests.

- **17a: Problem bank.**
  - The adviser writes problems with: statement, input format, output format, **constraints**, sample input and output, explanation.
  - Each problem gets topic tags based on the **IOI syllabus**, difficulty, and which competition it's like (NOI.PH, ICSC, HKICO).
  - Optional links to similar past problems on outside judges for extra practice, especially the NOI.PH past problems
    archive (the "real contest" practice: Eliminations first, Finals later) and CSES.
- **17b: Checking answers.** Members paste their output for the test inputs the hub gives them (an "output-only" check, as some contest tasks do) and the hub compares answers. **No member code runs on our server**, so it's safe for the lab.
- **17c: Hidden tests and subtasks.** Each problem has several test groups. Small inputs are worth some points and large inputs the rest, matching NOI.PH / IOI partial scoring. Members see which groups they passed.
- **17d (optional, needs approval): Running real code.** A sandboxed judge that compiles and runs Python 3 and C++ with time and memory limits. This needs extra software and careful security review on the school server, so **we decide this together before any work starts** (see Open decisions).
- **17e: Editorials.** After solving (or giving up), members can read the adviser's solution explanation.

**Suggested topic order for Grades 7–10** (following the IOI syllabus from the start):

| Order | Topic | Example problem |
|---|---|---|
| 1 | Input/output and arithmetic | Read two numbers and print their sum |
| 2 | Conditions | Is the year a leap year? |
| 3 | Loops | Sum of 1 to n; print a pattern |
| 4 | Arrays and strings | Largest number; is it a palindrome? |
| 5 | Sorting and searching | Find the k-th smallest; binary search |
| 6 | Math for contests | GCD, primes, remainders (modulo) |
| 7 | Prefix sums and two pointers | Sums of many ranges quickly |
| 8 | Brute force and recursion | Try every combination of small inputs |
| 9 | Greedy | Fewest coins; activity selection |
| 10 | Intro dynamic programming | Ways to climb stairs; knapsack (small) |
| 11 | Graphs: BFS and DFS | Shortest path in a grid maze |

### Step 18: Practice contests
- Timed sets of problems (from Step 17) and quiz questions (from Step 14) that the adviser schedules, for example every Wednesday.
- A live scoreboard (codenames only), penalties like real contests, and a results page afterwards.

---

## 5. Open decisions

| # | Decision | When |
|---|---|---|
| 1 | Confirm each competition's current rules (rounds, question types, languages, time limits) | Before Step 14 |
| 2 | Who writes the first quiz questions and coding problems | Before Steps 14a and 17a |
| 3 | Overall skill-profile weighting (typing vs logic vs coding) | Step 15 |
| 4 | Whether to run member code on the server (Step 17d): which sandbox, security review, what needs installing | Before Step 17d |
| 5 | Java support, or Python 3 and C++ only (the NOI.PH Final allows only C++ and Python 3) | Step 17 |

---

## 6. Rules for every step

- Controllers stay thin, school rules live in `app/Services/CodeBarkadaService.php`, views only display.
- Database changes only through new migrations. Never edit one that has already run.
- Load relationships with `with()` / `load()` so a page never runs one query per row (tested for the dashboard).
- Members' real names, birthdays and addresses are seen only by the member and the adviser, **never** on leaderboards or scoreboards.
- Leaderboards and scoreboards rank **everyone together**: no grade filters, no grade column, no separate boards by grade.
  Same levels and same rules for all, so ranks reward real skill. (The adviser's own grade tools, like the dashboard breakdown, stay.)
- Balangay colors from the CSS variables only. Every text color pair must reach 4.5:1 contrast.
- Pages must still work with JavaScript off.

---

## 7. Sources

- NOI.PH rules (languages, IOI syllabus, reference materials): <https://noi.ph/?p=15>
- NOI.PH 2019 Eliminations on HackerRank: <https://www.hackerrank.com/noi-ph-2019>
- NOI.PH Prepare page (learning order, courses, online judges, books): <https://noi.ph/prepare/>
- NOI.PH Eliminations and Finals archive (2014–2026): <https://noi.ph/elims-finals-archive/>; new judge Hurado:
  <https://practice.noi.ph/sets/archive>
- Antti Laaksonen, *Competitive Programmer's Handbook* (free PDF, draft 2018): <https://cses.fi/book/book.pdf>;
  its problem set: <https://cses.fi/problemset/>
- Video "Tutorial: Introduction to Competitive Programming": <https://www.youtube.com/watch?v=bKpcu-IeRKw>
- Lesson style (fill-in-the-blank exercises, step-by-step animations): <https://trainingmaterial.in/pshs-full-stack/index.html>
- IOI regulations and syllabus: <https://ioinformatics.org/files/regulations24.pdf>
- ICSC overview (third-party listing, to confirm): <https://borderless.so/extracurricular-programs/ics-competition/international-computer-science-competition>
- HKICO in the Philippines (news, to confirm with the organizer):
  <https://www.iacademy.edu.ph/story_details?id=1450>,
  <https://mb.com.ph/2021/8/11/pisay-students-bag-awards-at-hong-kong-intl-science-computational-olympiads>,
  <https://cbzrc.pshs.edu.ph/2024/05/07/>
