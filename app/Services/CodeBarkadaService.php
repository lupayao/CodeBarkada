<?php

namespace App\Services;

use App\Models\LessonExercise;
use App\Models\TypingResult;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * All CodeBarkada school rules live here: typing speed scores,
 * quiz scoring, skill profiles, rankings.
 * Controllers ask this class; views only show the answers.
 */
class CodeBarkadaService
{
    /**
     * The club's one-line description, shown on the home page.
     */
    public function tagline(): string
    {
        return 'Practice typing, sharpen your coding logic, and get ready for CS competitions.';
    }

    /**
     * School rule: every account must use a school email (@crc.pshs.edu.ph).
     * Capital letters don't matter, so "Ana@CRC.pshs.edu.ph" is fine too.
     */
    public function isSchoolEmail(string $email): bool
    {
        $email = Str::lower(trim($email));
        $domain = config('codebarkada.email_domain');

        // Something must come before the @, e.g. "ana@crc.pshs.edu.ph".
        return Str::endsWith($email, $domain) && Str::length($email) > Str::length($domain);
    }

    /**
     * Where each kind of user lands after signing in (a route name).
     */
    public function homeRouteFor(User $user): string
    {
        return $user->isAdviser() ? 'adviser.home' : 'home';
    }

    /**
     * Rules for a new password: at least 8 characters, typed twice
     * (the second box is "password_confirmation"), and not the same as the old one.
     */
    public function newPasswordRules(): array
    {
        return ['required', 'confirmed', 'different:current_password', Password::min(8)];
    }

    /**
     * The learning tracks a member can choose.
     */
    public function tracks(): array
    {
        return [
            'py' => ['name' => 'Python', 'about' => 'Friendly syntax, great for ICSC conceptual + coding problems.'],
            'cpp' => ['name' => 'C++', 'about' => 'The speed language of NOI.PH and olympiad judges.'],
        ];
    }

    /**
     * The coder-bot colors (hue numbers on the color wheel, 0–360).
     */
    public function botColors(): array
    {
        return [45, 12, 200, 160, 280, 330, 100, 230];
    }

    /**
     * How a bot avatar is saved in the "avatar" column, e.g. "bot-200".
     */
    public function botAvatar(int $color): string
    {
        return 'bot-'.$color;
    }

    /**
     * A member must finish the welcome setup before using the hub:
     * a codename, plus their birthday, sex and address.
     */
    public function needsProfile(User $user): bool
    {
        return $user->isMember()
            && (blank($user->codename) || blank($user->birthday) || blank($user->sex) || blank($user->address));
    }

    /**
     * School rule: the club is for Grades 7 to 10.
     */
    public function grades(): array
    {
        return ['7', '8', '9', '10'];
    }

    /**
     * The choices for "sex" (saved value => label).
     */
    public function sexes(): array
    {
        return ['female' => 'Female', 'male' => 'Male'];
    }

    /**
     * Rules for birthday, sex and address.
     * $required: members must fill them in; the adviser may leave them empty.
     */
    public function personalRules(bool $required = true): array
    {
        $need = $required ? 'required' : 'nullable';

        return [
            // A real date in the past, and no older than 100 years.
            'birthday' => [$need, 'date', 'before:today', 'after:'.now()->subYears(100)->toDateString()],
            'sex' => [$need, Rule::in(array_keys($this->sexes()))],
            'address' => [$need, 'string', 'max:255'],
        ];
    }

    /**
     * Rules for the details only the adviser can change (plus birthday, sex and address).
     */
    public function memberDetailsRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'grade' => ['nullable', Rule::in($this->grades())],
            'section' => ['nullable', 'string', 'max:50'],
        ] + $this->personalRules(required: false);
    }

    /**
     * Rules for the welcome and profile forms (codename, track, bot color,
     * and the member's own birthday, sex and address).
     * The database compares codenames without caring about capital letters,
     * so "ByteBayani" and "bytebayani" count as the same codename.
     */
    public function profileRules(User $user): array
    {
        return [
            'codename' => ['required', 'string', 'min:3', 'max:18', Rule::unique('users', 'codename')->ignore($user->id)],
            'track' => ['required', Rule::in(array_keys($this->tracks()))],
            'color' => ['required', 'integer', Rule::in($this->botColors())],
        ] + $this->personalRules();
    }

    /**
     * Rules for the default password the adviser gives new members.
     */
    public function defaultPasswordRules(): array
    {
        return ['required', 'string', Password::min(8)];
    }

    /**
     * Read the adviser's pasted member list.
     * One member per line: email, first name, last name, grade, section
     * (separated by commas, tabs or semicolons; only the email is required).
     *
     * Gives back three groups:
     *   toAdd    - new members, ready to save
     *   existing - emails that already have an account (or appear twice in the paste)
     *   refused  - lines that are not a school email
     */
    public function parseMemberList(string $text): array
    {
        $toAdd = [];
        $existing = [];
        $refused = [];

        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)));

        foreach ($lines as $line) {
            $parts = array_map('trim', preg_split('/\t|,|;/', $line));
            $email = Str::lower($parts[0]);

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $this->isSchoolEmail($email)) {
                $refused[] = $parts[0];

                continue;
            }

            if (isset($toAdd[$email])) {
                $existing[] = $email;   // the same email twice in one paste

                continue;
            }

            $grade = $parts[3] ?? '';

            $toAdd[$email] = [
                'email' => $email,
                // No first name given? Use the part before the @ (e.g. "ana").
                'first_name' => Str::limit(($parts[1] ?? '') !== '' ? $parts[1] : Str::before($email, '@'), 50, ''),
                'last_name' => ($parts[2] ?? '') !== '' ? Str::limit($parts[2], 50, '') : null,
                // Only Grades 7 to 10 are accepted; anything else is left empty.
                'grade' => in_array($grade, $this->grades(), true) ? $grade : null,
                'section' => ($parts[4] ?? '') !== '' ? Str::limit($parts[4], 50, '') : null,
            ];
        }

        // One database query for all the emails, not one per line.
        $taken = User::whereIn('email', array_keys($toAdd))->pluck('email')->all();

        foreach ($taken as $email) {
            $existing[] = $email;
            unset($toAdd[$email]);
        }

        return [
            'toAdd' => array_values($toAdd),
            'existing' => $existing,
            'refused' => $refused,
        ];
    }

    /**
     * Add the pasted members with the default password.
     * Every new member must change the password at first sign-in.
     * Gives back a short summary for the adviser.
     */
    public function addMembers(string $text, string $defaultPassword): string
    {
        $list = $this->parseMemberList($text);

        // All or nothing: if one save fails, none are saved.
        DB::transaction(function () use ($list, $defaultPassword) {
            foreach ($list['toAdd'] as $member) {
                User::create($member + [
                    'password' => $defaultPassword,
                    'role' => User::ROLE_MEMBER,
                    'must_change_password' => true,
                ]);
            }
        });

        $count = count($list['toAdd']);
        $summary = [$count === 1 ? 'Added 1 member.' : "Added {$count} members."];

        if ($list['existing']) {
            $summary[] = 'Already added: '.implode(', ', $list['existing']).'.';
        }
        if ($list['refused']) {
            $summary[] = 'Refused (not a '.config('codebarkada.email_domain').' email): '.implode(', ', $list['refused']).'.';
        }

        return implode(' ', $summary);
    }

    /**
     * Everything the adviser dashboard shows, worked out from the list of members.
     * The page only displays these numbers; all counting happens here.
     *
     * @param  Collection<int, User>  $members
     */
    public function dashboard(Collection $members): array
    {
        $total = $members->count();

        // Percent of a whole, rounded to a whole number (0 when there is nothing to count).
        $percent = fn (int $count, int $of) => $of > 0 ? (int) round($count / $of * 100) : 0;

        // 1. Sign-up status, in a fixed order: Active, Needs setup, Needs password change.
        $statusOf = $members->mapWithKeys(fn (User $m) => [$m->id => $this->memberStatus($m)]);
        $statuses = [];
        foreach (['good' => 'Active', 'sun' => 'Needs setup', 'coral' => 'Needs password change'] as $tone => $label) {
            $count = $statusOf->where('tone', $tone)->count();
            $statuses[] = ['label' => $label, 'tone' => $tone, 'count' => $count, 'percent' => $percent($count, $total)];
        }

        // 2. Tracks: only members who finished setup have picked one.
        $withTrack = $members->whereNotNull('track');
        $tracks = [];
        foreach ($this->tracks() as $key => $track) {
            $count = $withTrack->where('track', $key)->count();
            $tracks[] = ['label' => $track['name'], 'count' => $count, 'percent' => $percent($count, $withTrack->count())];
        }

        // 3. Grades 7 to 10, then members without a grade.
        $grades = [];
        foreach ($this->grades() as $grade) {
            $count = $members->where('grade', $grade)->count();
            $grades[] = ['label' => "Grade {$grade}", 'count' => $count, 'percent' => $percent($count, $total)];
        }
        $noGrade = $members->whereNull('grade')->count();
        $grades[] = ['label' => 'No grade', 'count' => $noGrade, 'percent' => $percent($noGrade, $total)];

        // 4. Members who still need to change their password or finish setup, oldest first.
        $unfinished = $members
            ->filter(fn (User $m) => $statusOf[$m->id]['tone'] !== 'good')
            ->sortBy([['created_at', 'asc'], ['id', 'asc']]);

        return [
            'total' => $total,
            'statuses' => $statuses,
            'tracks' => $tracks,
            'tracksTotal' => $withTrack->count(),
            'grades' => $grades,
            'needsAttention' => $unfinished->take(8)->map(fn (User $m) => ['member' => $m, 'status' => $statusOf[$m->id]])->values(),
            'needsAttentionCount' => $unfinished->count(),
            'recent' => $members->sortBy([['created_at', 'desc'], ['id', 'desc']])->take(5)->values(),
            'typing' => $this->typingDashboard($members),
        ];
    }

    /**
     * The adviser may manage (reset, delete) club members only, never the adviser account.
     */
    public function isManageable(User $user): bool
    {
        return $user->isMember();
    }

    /**
     * Give a member a new default password (e.g. they forgot theirs).
     * They must change it at their next sign-in, and every device they are
     * signed in on is signed out right away.
     */
    public function resetMemberPassword(User $member, string $newDefault): void
    {
        DB::transaction(function () use ($member, $newDefault) {
            $member->forceFill([
                'password' => $newDefault,
                'must_change_password' => true,
                'remember_token' => null,   // "Keep me signed in" stops working
            ])->save();

            // Remove their saved sign-in sessions, so open tabs are signed out too.
            DB::table('sessions')->where('user_id', $member->id)->delete();
        });
    }

    /**
     * Delete a member and their sign-in sessions.
     * (Later, their scores will be deleted with them by the database.)
     */
    public function deleteMember(User $member): void
    {
        DB::transaction(function () use ($member) {
            DB::table('sessions')->where('user_id', $member->id)->delete();
            $member->delete();
        });
    }

    /**
     * Where a member is in the sign-up process, for the adviser's table.
     * "tone" picks the pill color in the CSS.
     */
    public function memberStatus(User $member): array
    {
        if ($member->must_change_password) {
            return ['label' => 'Needs password change', 'tone' => 'coral'];
        }

        if ($this->needsProfile($member)) {
            return ['label' => 'Needs setup', 'tone' => 'sun'];
        }

        return ['label' => 'Active', 'tone' => 'good'];
    }

    // ---------------------------------------------------------------------
    // Typing test: endless levels
    // ---------------------------------------------------------------------

    /** School rule: a typing speed above this is treated as pasted, not typed. */
    public const MAX_WPM = 200;

    /** A new content stage starts every this many levels. */
    public const LEVELS_PER_STAGE = 5;

    /**
     * The content stages, easiest first. Each stage adds something new to type.
     * The last stage (code) goes on forever, with longer passages and higher targets.
     */
    public function typingStages(): array
    {
        $stages = [
            'words' => ['name' => 'Words', 'about' => 'Short lowercase words.'],
            'punctuation' => ['name' => 'Punctuation', 'about' => 'Sentences with capitals, commas and periods.'],
            'numbers' => ['name' => 'Numbers', 'about' => 'Numbers and operators like x = 42 + y.'],
            'keywords' => ['name' => 'Keywords', 'about' => 'Code words like for, while, return and int.'],
            'symbols' => ['name' => 'Symbols', 'about' => 'Brackets and symbols like a[i], {}, != and &&.'],
            'code' => ['name' => 'Code', 'about' => 'Real lines of code in your track. This stage never ends.'],
        ];

        // Add each stage's levels, e.g. "1–5", "6–10", … "26+".
        $i = 0;
        foreach ($stages as $key => $stage) {
            $from = $i * self::LEVELS_PER_STAGE + 1;
            $stages[$key]['levels'] = $key === 'code' ? "{$from}+" : $from.'–'.($from + self::LEVELS_PER_STAGE - 1);
            $i++;
        }

        return $stages;
    }

    /** Which stage a level belongs to (levels 1–5: words, 6–10: punctuation, … 26 and up: code). */
    public function stageForLevel(int $level): string
    {
        $keys = array_keys($this->typingStages());
        $index = min(intdiv(max(1, $level) - 1, self::LEVELS_PER_STAGE), count($keys) - 1);

        return $keys[$index];
    }

    /**
     * The target for a level.
     *  - WPM rises fast at first, then more slowly, but never stops:
     *    15 + 60 × ln(1 + level ÷ 10) gives about 21 at level 1, 57 at level 10, 123 at level 50.
     *  - Accuracy needed: 85% (levels 1–10), 90% (11–25), 95% (26–50), 98% (51 and up).
     */
    public function levelTarget(int $level): array
    {
        $accuracy = match (true) {
            $level <= 10 => 85,
            $level <= 25 => 90,
            $level <= 50 => 95,
            default => 98,
        };

        return [
            'wpm' => (int) round(15 + 60 * log(1 + $level / 10)),
            'accuracy' => $accuracy,
        ];
    }

    /**
     * Where a member is in the levels, worked out from all their tests.
     *  - level: the level they are on now (highest passed level + 1). You never go down.
     *  - target: what this test must reach. The WPM is the level's target or, if higher,
     *    your recent average at this stage + 2, so you always have to beat yourself.
     *
     * @param  Collection<int, TypingResult>  $results  all of the member's tests
     */
    public function typingLevel(Collection $results): array
    {
        $reached = (int) $results->where('passed', true)->max('level');
        $level = $reached + 1;
        $stage = $this->stageForLevel($level);
        $target = $this->levelTarget($level);

        // Your last 5 tests at this stage. With at least 3 of them, beat their average by 2.
        $atStage = $results
            ->filter(fn (TypingResult $r) => $r->level > 0 && $this->stageForLevel($r->level) === $stage)
            ->sortBy([['created_at', 'desc'], ['id', 'desc']])
            ->take(5);
        if ($atStage->count() >= 3) {
            $target['wpm'] = max($target['wpm'], (int) round($atStage->avg('wpm')) + 2);
        }
        $target['wpm'] = min($target['wpm'], self::MAX_WPM);

        $stageIndex = array_search($stage, array_keys($this->typingStages()), true);
        $lastStage = $stageIndex === count($this->typingStages()) - 1;

        return [
            'level' => $level,
            'reached' => $reached,
            'stage' => $stage,
            'target' => $target,
            // Progress through the current stage, e.g. level 13 is the 3rd of 5 in "numbers".
            // The code stage never ends, so it counts in blocks of 5 levels instead.
            'stageStep' => $step = ($level - 1) % self::LEVELS_PER_STAGE + 1,
            'stagePercent' => (int) round(($step - 1) / self::LEVELS_PER_STAGE * 100),
            'levelsToNextStage' => self::LEVELS_PER_STAGE - $step + 1,
            'nextStage' => $lastStage ? null : array_keys($this->typingStages())[$stageIndex + 1],
        ];
    }

    /**
     * Make a new, never-repeating passage for a level.
     * Higher levels are longer (60 + 6 characters per level, up to 320) and use more kinds of characters.
     * One line only, so no Tab or Enter key is needed.
     */
    public function generatePassage(int $level, ?string $track = null): string
    {
        $stage = $this->stageForLevel($level);
        $length = min(60 + 6 * $level, 320);

        $words = ['the', 'code', 'runs', 'loop', 'data', 'list', 'input', 'output', 'test', 'case', 'fast', 'team',
            'club', 'array', 'value', 'print', 'read', 'line', 'word', 'key', 'sort', 'find', 'sum', 'max', 'min',
            'count', 'start', 'end', 'step', 'next', 'last', 'first', 'check', 'add', 'keep', 'try', 'again', 'each',
            'item', 'grid', 'path', 'node', 'tree', 'graph', 'solve', 'task', 'time', 'limit', 'answer', 'and', 'then'];
        $vars = ['a', 'b', 'n', 'x', 'y', 'i', 'k', 'sum', 'total', 'ans', 'count'];
        $pick = fn (array $list) => $list[array_rand($list)];
        // Fill a pattern: every {v} gets its own random variable and every {n} its own number 0–99.
        $fill = fn (string $pattern) => preg_replace_callback(
            '/\{v\}|\{n\}/',
            fn ($m) => $m[0] === '{v}' ? $pick($vars) : (string) random_int(0, 99),
            $pattern
        );

        // One "piece" of text, depending on the stage. Later stages mix in the earlier kinds too.
        $piece = function () use ($stage, $track, $words, $pick, $fill): string {
            $roll = random_int(1, 100);

            if ($stage === 'code') {
                return $fill($this->codeLine($track, $pick));
            }
            if ($stage === 'symbols' && $roll <= 35) {
                return $fill($pick([
                    'a[{v}]', '({v} + {n})', 'f({v})', '{v} != {n}', '{v} <= {n}', '{v} >= {n}', '{v} == {n}',
                    '{v}++', '{v}--', 'a[i][j]', '{v} && {v}', '{v} || {v}', '{ {v} }', '"ok"', "'a'", '{v} % 2',
                ]));
            }
            if (in_array($stage, ['keywords', 'symbols'], true) && $roll <= 60) {
                return $fill($pick([
                    'if {v} > {n}', 'else', 'for each {v}', 'while {v} < {n}', 'return {v}', 'break', 'continue',
                    'int {v}', 'def solve', 'true', 'false', 'import math', 'class Node', 'elif {v} == {n}',
                ]));
            }
            if (in_array($stage, ['numbers', 'keywords', 'symbols'], true) && $roll <= 80) {
                return $fill($pick([
                    '{v} = {n}', '{n} + {n}', '{v} * {n}', '{v} - {n}', '{v} = {v} + {n}', '{n} / {n}', '{n}',
                ]));
            }

            return $pick($words);
        };

        $text = '';
        $sentence = 0;   // words in the current sentence (for capitals and periods)
        while (mb_strlen($text) < $length) {
            $next = $piece();

            if ($stage !== 'words' && $stage !== 'code') {
                // Sentences: a capital letter at the start (on plain words only, so code stays as it is),
                // a period after 4 to 7 pieces, and sometimes a comma.
                if ($sentence === 0 && in_array($next, $words, true)) {
                    $next = ucfirst($next);
                }
                $sentence++;
                if ($sentence >= random_int(4, 7)) {
                    $next .= '.';
                    $sentence = 0;
                } elseif (random_int(1, 6) === 1) {
                    $next .= ',';
                }
            }

            $text .= ($text === '' ? '' : ' ').$next;
        }

        // Words and sentences end neatly with a period; code ends where the line ends.
        $text = rtrim($text, ',');

        return in_array($stage, ['words', 'code'], true) || str_ends_with($text, '.') ? $text : $text.'.';
    }

    /** One random line of code for the "code" stage, in the member's track (Python, C++, or a mix). */
    private function codeLine(?string $track, callable $pick): string
    {
        $python = [
            'for i in range({n}):', 'total += a[i]', 'if {v} % 2 == 0:', 'print(max(a))', 'n, k = map(int, input().split())',
            'a = list(map(int, input().split()))', 'ans = min(ans, {v})', 'while lo < hi:', 'mid = (lo + hi) // 2',
            'return {v} * {n}', 'seen = set()', 'count[{v}] = count.get({v}, 0) + 1', 'a.sort(reverse=True)',
            'print(" ".join(map(str, a)))', 'def solve({v}):', 'dp[i] = dp[i - 1] + dp[i - 2]',
        ];
        $cpp = [
            'for (int i = 0; i < n; i++) {', 'sum += a[i];', 'if ({v} % 2 == 0) {', 'cin >> n >> k;',
            'cout << ans << endl;', 'vector<int> a(n);', 'ans = min(ans, {v});', 'while (lo < hi) {',
            'int mid = (lo + hi) / 2;', 'return {v} * {n};', 'sort(a.begin(), a.end());', 'long long total = 0;',
            '#include <bits/stdc++.h>', 'map<int, int> cnt;', 'dp[i] = dp[i - 1] + dp[i - 2];', '}',
        ];
        $lines = match ($track) {
            'py' => $python,
            'cpp' => $cpp,
            default => array_merge($python, $cpp),
        };

        return $pick($lines);
    }

    /**
     * Score a typing test.
     *  - Characters are compared one by one with the passage (capitals and spaces count).
     *  - accuracy = correct characters ÷ characters typed (extra characters count as wrong).
     *  - wpm = (correct characters ÷ 5) ÷ minutes, so mistakes lower the speed too.
     *  - complete: the whole passage was typed (a few perfect characters can't win).
     */
    public function typingScore(string $passage, string $typed, int $seconds): array
    {
        // Windows sends Enter as "\r\n"; treat line breaks as spaces, and ignore spaces at the very end.
        $typed = rtrim(str_replace(["\r\n", "\n", "\r"], ' ', $typed));

        $want = mb_str_split($passage);
        $got = mb_str_split($typed);

        $correct = 0;
        foreach ($got as $i => $char) {
            if (isset($want[$i]) && $want[$i] === $char) {
                $correct++;
            }
        }

        $seconds = max(1, $seconds);   // never divide by zero

        return [
            'wpm' => (int) round(($correct / 5) / ($seconds / 60)),
            'accuracy' => count($got) === 0 ? 0 : (int) round($correct / count($got) * 100),
            'seconds' => $seconds,
            'typed' => count($got),
            'length' => count($want),
            'complete' => count($got) >= count($want),
        ];
    }

    /**
     * Accuracy from the keys pressed while typing: correct keys ÷ all keys, rounded down.
     * Mistakes fixed with Backspace still count, so a test that ends 100% correct can still be 96%.
     * The numbers come from typing.js. Null when they're missing or impossible (then the
     * final text decides the accuracy, as before). Faking them can only lower your own score.
     */
    public function keystrokeAccuracy(?int $keystrokes, ?int $mistakes, int $passageLength): ?int
    {
        if ($keystrokes === null || $mistakes === null || $keystrokes < $passageLength || $mistakes > $keystrokes) {
            return null;
        }

        return (int) floor(($keystrokes - $mistakes) / $keystrokes * 100);
    }

    /**
     * Score a finished level test, save it, check for new badges, and give back the message for the member.
     * $test is what TypingController kept in the session: text, level, target, started_at.
     * $keystrokes / $mistakes: keys pressed and wrong keys pressed, counted by typing.js (null without JavaScript).
     * Nothing is saved when the passage wasn't finished or the speed is impossible.
     */
    public function finishTypingTest(User $member, array $test, string $typed, int $seconds, ?int $keystrokes = null, ?int $mistakes = null): string
    {
        $score = $this->typingScore($test['text'], $typed, $seconds);

        if (! $score['complete']) {
            return "Not saved: type the whole passage before you submit (you typed {$score['typed']} of {$score['length']} characters).";
        }
        if ($score['wpm'] > self::MAX_WPM) {
            return 'That was too fast to be typed by hand. Please type the passage yourself.';
        }

        // The lower of the two accuracies counts: mistakes left in the text, or wrong keys pressed on the way.
        $keyAccuracy = $this->keystrokeAccuracy($keystrokes, $mistakes, $score['length']);
        $accuracy = $keyAccuracy === null ? $score['accuracy'] : min($score['accuracy'], $keyAccuracy);

        $target = $test['target'];
        $passed = $score['wpm'] >= $target['wpm'] && $accuracy >= $target['accuracy'];

        $member->typingResults()->create([
            'passage' => $this->stageForLevel($test['level']),
            'level' => $test['level'],
            'wpm' => $score['wpm'],
            'accuracy' => $accuracy,
            'mistakes' => $keyAccuracy === null ? null : $mistakes,
            'duration_seconds' => min($score['seconds'], 65535),   // fits the database column
            'target_wpm' => $target['wpm'],
            'target_accuracy' => $target['accuracy'],
            'passed' => $passed,
        ]);

        $got = "{$score['wpm']} WPM at {$accuracy}% accuracy";
        $message = $passed
            ? "Level {$test['level']} passed with {$got}! Level ".($test['level'] + 1).' unlocked.'
            : "Not yet: Level {$test['level']} needs {$target['wpm']} WPM at {$target['accuracy']}% accuracy. You got {$got}. Try again!";

        // New badges? Add them to the message.
        $newBadges = $this->syncBadges($member);
        if ($newBadges->isNotEmpty()) {
            $message .= ' 🏅 New '.($newBadges->count() === 1 ? 'badge' : 'badges').': '
                .$newBadges->map(fn (array $badge) => $badge['fullName'])->implode(', ').'!';
        }

        return $message;
    }

    // ---------------------------------------------------------------------
    // Typing lesson
    // ---------------------------------------------------------------------

    /** School rule: every member reads the typing lesson once, before their first typing test. */
    public function needsTypingLesson(User $user): bool
    {
        return $user->isMember() && $user->typing_lesson_seen_at === null;
    }

    /** The member has read the lesson. Reading it again later doesn't change the date. */
    public function markTypingLessonSeen(User $user): void
    {
        if ($user->typing_lesson_seen_at === null) {
            $user->forceFill(['typing_lesson_seen_at' => now()])->save();
        }
    }

    /**
     * The fingers, in order from the left pinky to the right pinky.
     * "tone" picks the key color in school.css (both hands use the same color for the same finger).
     */
    public function fingers(): array
    {
        return [
            'l-pinky' => ['name' => 'Left pinky', 'tone' => 'pinky'],
            'l-ring' => ['name' => 'Left ring', 'tone' => 'ring'],
            'l-middle' => ['name' => 'Left middle', 'tone' => 'middle'],
            'l-index' => ['name' => 'Left index', 'tone' => 'index'],
            'thumbs' => ['name' => 'Thumbs', 'tone' => 'thumb'],
            'r-index' => ['name' => 'Right index', 'tone' => 'index'],
            'r-middle' => ['name' => 'Right middle', 'tone' => 'middle'],
            'r-ring' => ['name' => 'Right ring', 'tone' => 'ring'],
            'r-pinky' => ['name' => 'Right pinky', 'tone' => 'pinky'],
        ];
    }

    /**
     * A US QWERTY keyboard (the layout used in Philippine schools), row by row.
     * Each key: label, the symbol you get with Shift (if any), which finger presses it,
     * how wide it is (1 = a normal key), and whether it is a home-row key or has a bump (F and J).
     */
    public function keyboardFingers(): array
    {
        // 'key' => [shift symbol, finger, width]
        $rows = [
            ['`' => ['~', 'l-pinky'], '1' => ['!', 'l-pinky'], '2' => ['@', 'l-ring'], '3' => ['#', 'l-middle'],
                '4' => ['$', 'l-index'], '5' => ['%', 'l-index'], '6' => ['^', 'r-index'], '7' => ['&', 'r-index'],
                '8' => ['*', 'r-middle'], '9' => ['(', 'r-ring'], '0' => [')', 'r-pinky'], '-' => ['_', 'r-pinky'],
                '=' => ['+', 'r-pinky'], 'Backspace' => [null, 'r-pinky', 2]],
            ['Tab' => [null, 'l-pinky', 1.5], 'Q' => [null, 'l-pinky'], 'W' => [null, 'l-ring'], 'E' => [null, 'l-middle'],
                'R' => [null, 'l-index'], 'T' => [null, 'l-index'], 'Y' => [null, 'r-index'], 'U' => [null, 'r-index'],
                'I' => [null, 'r-middle'], 'O' => [null, 'r-ring'], 'P' => [null, 'r-pinky'], '[' => ['{', 'r-pinky'],
                ']' => ['}', 'r-pinky'], '\\' => ['|', 'r-pinky', 1.5]],
            ['Caps' => [null, 'l-pinky', 1.75], 'A' => [null, 'l-pinky'], 'S' => [null, 'l-ring'], 'D' => [null, 'l-middle'],
                'F' => [null, 'l-index'], 'G' => [null, 'l-index'], 'H' => [null, 'r-index'], 'J' => [null, 'r-index'],
                'K' => [null, 'r-middle'], 'L' => [null, 'r-ring'], ';' => [':', 'r-pinky'], "'" => ['"', 'r-pinky'],
                'Enter' => [null, 'r-pinky', 2.25]],
            ['Shift' => [null, 'l-pinky', 2.25], 'Z' => [null, 'l-pinky'], 'X' => [null, 'l-ring'], 'C' => [null, 'l-middle'],
                'V' => [null, 'l-index'], 'B' => [null, 'l-index'], 'N' => [null, 'r-index'], 'M' => [null, 'r-index'],
                ',' => ['<', 'r-middle'], '.' => ['>', 'r-ring'], '/' => ['?', 'r-pinky'], 'Shift ' => [null, 'r-pinky', 2.75]],
            ['Space' => [null, 'thumbs', 6]],
        ];

        $home = ['A', 'S', 'D', 'F', 'J', 'K', 'L', ';'];
        $fingers = $this->fingers();

        return array_map(fn (array $row) => array_map(
            fn (string $key, array $info) => [
                'label' => trim($key),   // "Shift " has a space only to keep the two Shift keys apart
                'shift' => $info[0],
                'finger' => $info[1],
                'tone' => $fingers[$info[1]]['tone'],
                'width' => $info[2] ?? 1,
                'home' => in_array($key, $home, true),
                'bump' => in_array($key, ['F', 'J'], true),
            ],
            array_keys($row),
            $row
        ), $rows);
    }

    /**
     * The same keyboard, listed finger by finger, for the table under the picture.
     * Gives back finger key => ['name', 'tone', 'keys' => ['Q', 'A', …]].
     */
    public function fingerGuide(): array
    {
        $guide = array_map(fn (array $finger) => $finger + ['keys' => []], $this->fingers());

        foreach ($this->keyboardFingers() as $row) {
            foreach ($row as $key) {
                $guide[$key['finger']]['keys'][] = $key['shift'] ? "{$key['label']} {$key['shift']}" : $key['label'];
            }
        }

        return $guide;
    }

    // ---------------------------------------------------------------------
    // Typing results and leaderboard
    // ---------------------------------------------------------------------

    /** School rule: only tests with at least this accuracy (percent) count as a member's best. */
    public const MIN_RANKED_ACCURACY = 85;

    /**
     * A member's best test: the highest WPM among tests with enough accuracy.
     * Ties go to the higher accuracy, then to the test that was taken first.
     * Null when no test is accurate enough yet.
     *
     * @param  Collection<int, TypingResult>  $results
     */
    public function bestTypingResult(Collection $results): ?TypingResult
    {
        return $results
            ->where('accuracy', '>=', self::MIN_RANKED_ACCURACY)
            ->sortBy([['wpm', 'desc'], ['accuracy', 'desc'], ['created_at', 'asc'], ['id', 'asc']])
            ->first();
    }

    /**
     * Everything the Manage page shows about one member's typing.
     * Averages use the last 5 tests (any accuracy), so they show how the member is doing lately.
     *
     * @param  Collection<int, TypingResult>  $results  all of the member's tests
     */
    public function typingSummary(Collection $results): array
    {
        $newestFirst = $results->sortBy([['created_at', 'desc'], ['id', 'desc']])->values();
        $lastFive = $newestFirst->take(5);

        return [
            'count' => $results->count(),
            'level' => $this->typingLevel($results),
            'best' => $this->bestTypingResult($results),
            'averageWpm' => $lastFive->isEmpty() ? null : (int) round($lastFive->avg('wpm')),
            'averageAccuracy' => $lastFive->isEmpty() ? null : (int) round($lastFive->avg('accuracy')),
            'lastTestedAt' => $newestFirst->first()?->created_at,
            'recent' => $newestFirst->take(10),
        ];
    }

    /**
     * The typing leaderboard. Members are ranked by the highest level they passed,
     * then by their best test (see bestTypingResult). Members without an
     * accurate-enough test are left out.
     *
     * @param  Collection<int, User>  $members  members with their typingResults loaded
     * @param  User|null  $viewer  the person looking, to find "your rank"
     * @return array{rows: Collection, mine: ?array, total: int}
     */
    public function typingLeaderboard(Collection $members, ?User $viewer = null, int $limit = 20): array
    {
        $ranked = $members
            ->map(fn (User $m) => [
                'member' => $m,
                'best' => $this->bestTypingResult($m->typingResults),
                'level' => (int) $m->typingResults->where('passed', true)->max('level'),
            ])
            ->map(fn (array $row) => $row + ['title' => $this->speedTitle($row['best']?->wpm)])
            ->filter(fn (array $row) => $row['best'] !== null)
            ->sortBy([
                fn ($a, $b) => $b['level'] <=> $a['level'],
                fn ($a, $b) => $b['best']->wpm <=> $a['best']->wpm,
                fn ($a, $b) => $b['best']->accuracy <=> $a['best']->accuracy,
                fn ($a, $b) => $a['best']->created_at <=> $b['best']->created_at,
                fn ($a, $b) => $a['best']->id <=> $b['best']->id,
            ])
            ->values()
            ->map(fn (array $row, int $i) => $row + ['rank' => $i + 1]);

        return [
            'rows' => $ranked->take($limit),
            'mine' => $viewer ? $ranked->first(fn (array $row) => $row['member']->is($viewer)) : null,
            'total' => $ranked->count(),
        ];
    }

    /**
     * The typing numbers on the adviser dashboard.
     *
     * @param  Collection<int, User>  $members  members with their typingResults loaded
     */
    private function typingDashboard(Collection $members): array
    {
        $ranked = $this->typingLeaderboard($members, limit: PHP_INT_MAX)['rows'];

        return [
            'tested' => $members->filter(fn (User $m) => $m->typingResults->isNotEmpty())->count(),
            // The club average is the average of each ranked member's best WPM.
            'averageBestWpm' => $ranked->isEmpty() ? null : (int) round($ranked->avg(fn (array $row) => $row['best']->wpm)),
            'top' => $ranked->take(5),
        ];
    }

    // ---------------------------------------------------------------------
    // Badges
    // ---------------------------------------------------------------------

    /**
     * Speed ranks: best WPM (at 85%+ accuracy) => [Filipino name, English name].
     * After Bagyo, a new star every 10 WPM: Bagyo ★2 at 130, ★3 at 140, … with no end.
     */
    private const SPEED_RANKS = [
        15 => ['Sagwan', 'Paddle'],
        25 => ['Bangkero', 'Boatman'],
        35 => ['Mandaragat', 'Sailor'],
        45 => ['Timonel', 'Helmsman'],
        55 => ['Manlalayag', 'Navigator'],
        70 => ['Kapitan', 'Captain'],
        85 => ['Datu ng Dagat', 'Chief of the Sea'],
        100 => ['Habagat', 'Monsoon Wind'],
        120 => ['Bagyo', 'Typhoon'],
    ];

    /** School rule: accuracy needed for a test to count in a "Malinis na Layag" streak. */
    public const STREAK_ACCURACY = 95;

    /**
     * The badge families, in the order they're shown. "tone" picks the medal color in school.css.
     */
    public function badgeFamilies(): array
    {
        return [
            'speed' => ['name' => 'Speed', 'tone' => 'sun'],
            'level' => ['name' => 'Levels', 'tone' => 'sky'],
            'accuracy' => ['name' => 'Accuracy', 'tone' => 'good'],
            'improvement' => ['name' => 'Improvement', 'tone' => 'coral'],
            'practice' => ['name' => 'Practice', 'tone' => 'red'],
        ];
    }

    /**
     * Thresholds that never end: the listed ones first, then one every $step after the last.
     * Gives back every threshold up to $value, e.g. tiers([50, 100, 250, 500], 500, 1200) = 50, 100, 250, 500, 1000.
     */
    private function tiers(array $start, int $step, int $value): array
    {
        $reached = array_values(array_filter($start, fn (int $t) => $t <= $value));
        for ($t = end($start) + $step; $t <= $value; $t += $step) {
            $reached[] = $t;
        }

        return $reached;
    }

    /** The first threshold above $value, using the same never-ending list as tiers(). */
    private function nextTier(array $start, int $step, int $value): int
    {
        foreach ($start as $t) {
            if ($t > $value) {
                return $t;
            }
        }

        return end($start) + $step * (intdiv($value - end($start), $step) + 1);
    }

    /**
     * The numbers the badge rules look at, worked out from all of a member's tests.
     *
     * @param  Collection<int, TypingResult>  $results
     */
    public function badgeStats(Collection $results): array
    {
        $inOrder = $results->sortBy([['created_at', 'asc'], ['id', 'asc']])->values();
        $best = $this->bestTypingResult($results)?->wpm ?? 0;
        $first = $inOrder->first()?->wpm;

        // The longest run of tests in a row at 95%+ accuracy.
        $streak = 0;
        $run = 0;
        foreach ($inOrder as $result) {
            $run = $result->accuracy >= self::STREAK_ACCURACY ? $run + 1 : 0;
            $streak = max($streak, $run);
        }

        // "No mistakes" needs the mistake count, which older tests don't have.
        $perfect = $results->filter(fn (TypingResult $r) => $r->mistakes === 0);

        return [
            'bestWpm' => $best,
            'reached' => (int) $results->where('passed', true)->max('level'),
            'perfect' => $perfect->count(),
            'perfectCode' => $perfect->contains(fn (TypingResult $r) => $r->level >= 26),
            'streak' => $streak,
            'gain' => $first === null ? 0 : max(0, $best - $first),
            'weeks' => $results->map(fn (TypingResult $r) => $r->created_at->format('o-W'))->unique()->count(),
            'tests' => $results->count(),
        ];
    }

    /** Every badge key the member has earned with these numbers (see badgeInfo for what each key means). */
    public function earnedBadgeKeys(array $stats): array
    {
        // Speed ranks, then a Bagyo star every 10 WPM.
        $keys = $this->speedKeys($stats['bestWpm']);

        // Levels: clear each of the first 5 stages, then a Parola every 25 levels from 50.
        foreach (array_slice(array_keys($this->typingStages()), 0, 5) as $i => $stage) {
            if ($stats['reached'] >= ($i + 1) * self::LEVELS_PER_STAGE) {
                $keys[] = "stage-{$stage}";
            }
        }
        for ($level = 50; $level <= $stats['reached']; $level += 25) {
            $keys[] = "parola-{$level}";
        }

        // Accuracy
        foreach ($this->tiers([1, 10, 25, 50, 100], 50, $stats['perfect']) as $n) {
            $keys[] = "perfect-{$n}";
        }
        foreach ($this->tiers([5, 10, 25, 50], 25, $stats['streak']) as $n) {
            $keys[] = "streak-{$n}";
        }
        if ($stats['perfectCode']) {
            $keys[] = 'asintado';
        }

        // Improvement: every +10 WPM over your first test.
        for ($gain = 10; $gain <= $stats['gain']; $gain += 10) {
            $keys[] = "improve-{$gain}";
        }

        // Practice
        foreach ($this->tiers([4], 4, $stats['weeks']) as $n) {
            $keys[] = "weeks-{$n}";
        }
        foreach ($this->tiers([50, 100, 250, 500], 500, $stats['tests']) as $n) {
            $keys[] = "tests-{$n}";
        }

        return $keys;
    }

    /**
     * Everything a page needs to show one badge, from its key (e.g. "speed-45").
     * fullName is both names together, e.g. "Timonel (Helmsman)".
     */
    public function badgeInfo(string $key): array
    {
        [$kind, $n] = array_pad(explode('-', $key, 2), 2, null);
        $num = is_numeric($n) ? (int) $n : 0;

        [$family, $name, $english, $detail] = match ($kind) {
            'speed' => isset(self::SPEED_RANKS[$num])
                ? ['speed', ...self::SPEED_RANKS[$num], "{$num} WPM"]
                : ['speed', 'Bagyo ★'.(intdiv($num - 120, 10) + 1), 'Typhoon ★'.(intdiv($num - 120, 10) + 1), "{$num} WPM"],
            'stage' => ['level', ...[
                'words' => ['Salita', 'Words'],
                'punctuation' => ['Bantas', 'Punctuation'],
                'numbers' => ['Bilang', 'Numbers'],
                'keywords' => ['Susing Salita', 'Keywords'],
                'symbols' => ['Simbolo', 'Symbols'],
            ][$n], 'Cleared levels '.($this->typingStages()[$n]['levels'] ?? '')],
            'parola' => ['level', 'Parola', 'Lighthouse', "Passed level {$num}"],
            'perfect' => ['accuracy', 'Tumpak', 'Spot On', $num === 1 ? 'A test with no mistakes' : "{$num} tests with no mistakes"],
            'streak' => ['accuracy', 'Malinis na Layag', 'Clean Voyage', "{$num} tests in a row at ".self::STREAK_ACCURACY.'%+ accuracy'],
            'asintado' => ['accuracy', 'Asintado', 'Sharpshooter', 'No mistakes on a Code stage test (level 26+)'],
            'improve' => ['improvement', 'Hangin sa Layag', 'Wind in the Sails', "+{$num} WPM faster than your first test"],
            'weeks' => ['practice', 'Tripulante ng Miyerkules', 'Wednesday Crew', "Practiced in {$num} different weeks"],
            'tests' => ['practice', 'Mahabang Paglalakbay', 'Long Voyage', "{$num} typing tests finished"],
        };

        return [
            'key' => $key,
            'family' => $family,
            'tone' => $this->badgeFamilies()[$family]['tone'],
            'name' => $name,
            'english' => $english,
            'fullName' => "{$name} ({$english})",
            'detail' => $detail,
        ];
    }

    /** The speed badges for a best WPM, slowest first: speed-15, speed-25, … then speed-130, speed-140, … */
    private function speedKeys(int $bestWpm): array
    {
        $keys = [];
        foreach (array_keys(self::SPEED_RANKS) as $wpm) {
            if ($bestWpm >= $wpm) {
                $keys[] = "speed-{$wpm}";
            }
        }
        for ($wpm = 130; $wpm <= $bestWpm; $wpm += 10) {
            $keys[] = "speed-{$wpm}";
        }

        return $keys;
    }

    /** The speed title for a best WPM: the highest speed rank, e.g. "Timonel (Helmsman)". Null below 15 WPM. */
    public function speedTitle(?int $bestWpm): ?string
    {
        $keys = $this->speedKeys((int) $bestWpm);

        return $keys ? $this->badgeInfo(end($keys))['fullName'] : null;
    }

    /**
     * Save any badges the member has earned but doesn't have yet. Badges are never taken away.
     * Gives back the new ones (badgeInfo arrays), so the page can say "New badge!".
     */
    public function syncBadges(User $member): Collection
    {
        $earned = $this->earnedBadgeKeys($this->badgeStats($member->typingResults()->get()));
        $new = array_values(array_diff($earned, $member->badges()->pluck('badge')->all()));

        foreach ($new as $key) {
            $member->badges()->create(['badge' => $key, 'earned_at' => now()]);
        }

        return collect($new)->map(fn (string $key) => $this->badgeInfo($key));
    }

    /**
     * The member's badge shelf: earned badges (by family, oldest first) and the next goal in each family.
     * Call syncBadges() first so the shelf is up to date.
     */
    public function badgeShelf(User $member): array
    {
        $families = array_keys($this->badgeFamilies());
        $stats = $this->badgeStats($member->typingResults()->get());

        $earned = $member->badges()->orderBy('earned_at')->orderBy('id')->get()
            ->map(fn (UserBadge $b) => $this->badgeInfo($b->badge) + ['earnedAt' => $b->earned_at])
            ->sortBy(fn (array $b) => array_search($b['family'], $families, true), SORT_REGULAR)
            ->values();

        // The next goal in each family: [badge key, where you are, where you need to be, unit].
        $stageGoal = intdiv($stats['reached'], self::LEVELS_PER_STAGE) * self::LEVELS_PER_STAGE + self::LEVELS_PER_STAGE;
        $nextSpeed = collect(array_keys(self::SPEED_RANKS))->first(fn (int $w) => $w > $stats['bestWpm'])
            ?? 130 + 10 * intdiv(max(0, $stats['bestWpm'] - 120), 10);
        $goals = [
            ['speed-'.$nextSpeed, $stats['bestWpm'], $nextSpeed, 'WPM'],
            $stats['reached'] < 25
                ? ['stage-'.$this->stageForLevel($stageGoal), $stats['reached'], $stageGoal, 'levels']
                : ['parola-'.$this->nextTier([50], 25, $stats['reached']), $stats['reached'], $this->nextTier([50], 25, $stats['reached']), 'levels'],
            ['perfect-'.($p = $this->nextTier([1, 10, 25, 50, 100], 50, $stats['perfect'])), $stats['perfect'], $p, 'perfect tests'],
            ['improve-'.($g = 10 * (intdiv($stats['gain'], 10) + 1)), $stats['gain'], $g, 'WPM faster'],
            ['weeks-'.($w = $this->nextTier([4], 4, $stats['weeks'])), $stats['weeks'], $w, 'weeks'],
        ];

        $next = array_map(fn (array $goal) => $this->badgeInfo($goal[0]) + [
            'current' => $goal[1],
            'goal' => $goal[2],
            'unit' => $goal[3],
            'percent' => (int) min(100, round($goal[1] / $goal[2] * 100)),
        ], $goals);

        return [
            'earned' => $earned,
            'next' => $next,
            'title' => $this->speedTitle($stats['bestWpm']),
        ];
    }

    /**
     * Badges earned by any member in the last 7 days, newest first, for the adviser dashboard.
     */
    public function recentBadges(int $limit = 10): Collection
    {
        return UserBadge::with('user')
            ->where('earned_at', '>=', now()->subDays(7))
            ->orderByDesc('earned_at')
            ->orderByDesc('id')
            ->take($limit)
            ->get()
            ->map(fn (UserBadge $b) => ['member' => $b->user, 'badge' => $this->badgeInfo($b->badge), 'earnedAt' => $b->earned_at]);
    }

    /* ======================================================================
       Learning path: the voyage map of islands and lessons.
       The lessons are files in resources/lessons (see pathway.php there).
       ====================================================================== */

    /** The pathway file, read once per request. */
    private ?array $pathway = null;

    private function pathwayFile(): array
    {
        return $this->pathway ??= require resource_path('lessons/pathway.php');
    }

    /**
     * Text in the lesson files can be one value for both tracks, or ['py' => ..., 'cpp' => ...].
     * This picks the member's version everywhere inside $value.
     */
    public function forTrack(mixed $value, ?string $track): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $keys = array_keys($value);
        sort($keys);
        if ($keys === ['cpp', 'py']) {
            return $value[$track ?? 'py'];
        }

        return array_map(fn ($item) => $this->forTrack($item, $track), $value);
    }

    /** Every lesson on the path in order, e.g. ['1-1', '1-2', '2-1', ...]. */
    public function lessonOrder(): array
    {
        return array_merge(...array_values(array_column($this->pathwayFile()['islands'], 'lessons')));
    }

    /** Is this a real lesson on the path? (Only these names are ever turned into file paths.) */
    public function lessonExists(string $slug): bool
    {
        return in_array($slug, $this->lessonOrder(), true);
    }

    /** The Competitive Programmer's Handbook (free PDF), linked from 📖 Read more. */
    public const HANDBOOK_URL = 'https://cses.fi/book/book.pdf';

    /** 🧭 Keep sailing: CSES problems from pathway.php (task number => name) as [['name' => ..., 'url' => ...], ...]. */
    private function csesLinks(array $practice): array
    {
        $links = [];
        foreach ($practice as $task => $name) {
            $links[] = ['name' => $name, 'url' => "https://cses.fi/problemset/task/{$task}"];
        }

        return $links;
    }

    /**
     * The Resources page (Step 13e): the link groups from resources/lessons/resources.php, and the
     * Handbook chapter for each island that has one (pathway.php 'read'), with island names in the track.
     */
    public function resourcesPage(?string $track): array
    {
        $islands = [];
        foreach ($this->pathwayFile()['islands'] as $n => $island) {
            if (isset($island['read'])) {
                $islands[] = ['number' => $n, 'name' => $this->forTrack($island['name'], $track), 'read' => $island['read']];
            }
        }

        return [
            'groups' => require resource_path('lessons/resources.php'),
            'bookIslands' => $islands,
        ];
    }

    /** The lessons this member has finished, e.g. ['1-1', '1-2']. */
    public function doneLessons(User $member): array
    {
        return $member->lessonProgress()->pluck('lesson')->all();
    }

    /**
     * School rule: lessons unlock in order. The next lesson is the first one not finished yet
     * (null when every lesson so far is done).
     */
    public function nextLesson(array $done): ?string
    {
        foreach ($this->lessonOrder() as $slug) {
            if (! in_array($slug, $done, true)) {
                return $slug;
            }
        }

        return null;
    }

    /** A member may open a lesson they have finished, and the next one. */
    public function isLessonUnlocked(string $slug, array $done): bool
    {
        return in_array($slug, $done, true) || $slug === $this->nextLesson($done);
    }

    /**
     * Everything the voyage map needs: legs, their islands with a state
     * (done, current, locked or soon), each island's lessons, and the overall progress.
     */
    public function learningPath(User $member, ?array $done = null): array
    {
        $file = $this->pathwayFile();
        // $done can be passed in when the lessons are already loaded (e.g. many members at once).
        $done ??= $this->doneLessons($member);
        $next = $this->nextLesson($done);
        $order = $this->lessonOrder();

        $legs = [];
        foreach ($file['legs'] as $n => $leg) {
            $legs[$n] = $leg + ['number' => $n, 'islands' => []];
        }

        foreach ($file['islands'] as $n => $island) {
            $lessons = [];
            foreach ($island['lessons'] as $k => $slug) {
                $lessons[] = [
                    'slug' => $slug,
                    'number' => $k + 1,
                    'title' => $this->forTrack($this->lessonFile($slug)['title'], $member->track),
                    'state' => in_array($slug, $done, true) ? 'done' : ($slug === $next ? 'next' : 'locked'),
                ];
            }

            $states = array_column($lessons, 'state');
            $state = match (true) {
                $lessons === [] => 'soon',
                ! in_array('next', $states, true) && ! in_array('locked', $states, true) => 'done',
                in_array('next', $states, true) => 'current',
                default => 'locked',
            };

            $legs[$island['leg']]['islands'][] = [
                'number' => $n,
                'name' => $this->forTrack($island['name'], $member->track),
                'state' => $state,
                'lessons' => $lessons,
                // 📖 the Handbook chapter and 🧭 CSES problems: shown on every island, so members can read ahead.
                'read' => $island['read'] ?? null,
                'practice' => $this->csesLinks($island['practice'] ?? []),
            ];
        }

        $doneCount = count(array_intersect($order, $done));

        return [
            'legs' => array_values($legs),
            'track' => $this->tracks()[$member->track ?? 'py']['name'],
            'done' => $doneCount,
            'total' => count($order),
            'percent' => $order === [] ? 0 : (int) round($doneCount / count($order) * 100),
            'next' => $next,
        ];
    }

    /** One lesson file as written (both tracks). Only call it with a slug that lessonExists(). */
    private function lessonFile(string $slug): array
    {
        return require resource_path("lessons/{$slug}.php");
    }

    /**
     * One lesson in the member's track, plus where it sits on the path
     * (island, lesson number, and the next lesson's slug for the "Next" button).
     */
    public function lesson(string $slug, ?string $track): array
    {
        $lesson = $this->forTrack($this->lessonFile($slug), $track);

        foreach ($this->pathwayFile()['islands'] as $n => $island) {
            $k = array_search($slug, $island['lessons'], true);
            if ($k !== false) {
                $lesson['island'] = [
                    'number' => $n,
                    'name' => $this->forTrack($island['name'], $track),
                    'lessons' => count($island['lessons']),
                    // The island's last lesson shows 🧭 Keep sailing (its CSES problems).
                    'isLast' => $k === count($island['lessons']) - 1,
                    'read' => $island['read'] ?? null,
                    'practice' => $this->csesLinks($island['practice'] ?? []),
                ];
                $lesson['number'] = $k + 1;
            }
        }
        // 📖 Read more: this lesson's part of the Handbook (or null).
        $lesson['read'] ??= null;

        $order = $this->lessonOrder();
        $lesson['slug'] = $slug;
        $lesson['next'] = $order[array_search($slug, $order, true) + 1] ?? null;
        // One array item per line, so the page can number the lines (and the animations can point at them).
        $lesson['example']['lines'] = explode("\n", $lesson['example']['code']);
        // What the judge types for the example (null when it reads nothing), one array item per line.
        $lesson['example']['input'] ??= null;
        $lesson['example']['inputLines'] = $lesson['example']['input'] === null ? null : explode("\n", $lesson['example']['input']);
        // ▶ Watch it run: every step of the example, complete (see traceSteps).
        $lesson['trace'] = $this->traceSteps($lesson['trace'] ?? [], $lesson['example']['input']);
        $lesson['track'] = $this->tracks()[$track ?? 'py']['name'];
        // The exercises without their answers (those stay on the server).
        $lesson['exercises'] = $this->exercisesForPage($lesson['exercises'] ?? []);
        // 🧠 Check yourself, without the answers and explanations (those stay on the server).
        $lesson['quiz'] = $this->quizForPage($lesson['quiz'] ?? []);
        $lesson['sections'] = $this->lessonSections($lesson);

        return $lesson;
    }

    /**
     * The parts of a lesson page, numbered in order, for the headings and the "On this page" list.
     * Fill in the blanks and Check yourself only appear when the lesson has them.
     */
    private function lessonSections(array $lesson): array
    {
        $sections = [
            'watch' => $lesson['trace'] ? '▶ Watch it run' : 'See it in code',
            'explain' => 'How it works',
            'practice' => $lesson['exercises'] ? '🧩 Fill in the blanks' : null,
            'quiz' => $lesson['quiz'] ? '🧠 Check yourself' : null,
            'remember' => 'Remember',
            'more' => $lesson['read'] || $lesson['island']['isLast'] ? '📖 Read more' : null,
        ];

        $numbered = [];
        foreach (array_filter($sections) as $id => $title) {
            $numbered[$id] = ['number' => count($numbered) + 1, 'title' => $title];
        }

        return $numbered;
    }

    /* ----------------------------------------------------------------------
       🧠 Check yourself (Step 13d-3). Multiple-choice questions at the end of
       a lesson. The page gets the question and the choices; which choice is
       right, and why, stay here on the server.
       ---------------------------------------------------------------------- */

    /** The questions as the page shows them (already in the member's track), without 'answer' and 'why'. */
    private function quizForPage(array $quiz): array
    {
        $page = [];

        foreach (array_values($quiz) as $i => $question) {
            $page[] = [
                'number' => $i + 1,
                'total' => count($quiz),
                'question' => $question['question'],
                // Code shown above the choices, one array item per line (or null).
                'code' => isset($question['code']) ? explode("\n", $question['code']) : null,
                // true: the choices are program output, shown exactly in a code font.
                'output' => $question['output'] ?? false,
                // Each choice with its letter: [['letter' => 'A', 'text' => '...'], ...].
                'choices' => array_map(
                    fn (int $c, string $text) => ['letter' => chr(ord('A') + $c), 'text' => $text],
                    array_keys(array_values($question['choices'])),
                    array_values($question['choices']),
                ),
            ];
        }

        return $page;
    }

    /** One question as written in the lesson (with 'answer' and 'why'), in the member's track. Null if there is none. */
    private function quizQuestion(string $slug, int $number, ?string $track): ?array
    {
        if (! $this->lessonExists($slug)) {
            return null;
        }

        $quiz = array_values($this->forTrack($this->lessonFile($slug)['quiz'] ?? [], $track));

        return $quiz[$number - 1] ?? null;
    }

    /**
     * The page's questions, each with the member's answer added (all of the lesson's answers in one query):
     * 'chosen' (their latest choice, or null), 'right' (true / false / null when not answered yet),
     * and 'why', the explanation, only once they have picked the right answer.
     * A wrong answer can be tried again; the explanation would give the answer away.
     */
    public function withQuizProgress(User $member, string $slug, array $quiz): array
    {
        $rows = $member->lessonQuizAnswers()->where('lesson', $slug)->get()->keyBy('question');

        return array_map(function (array $question) use ($rows, $slug, $member) {
            $row = $rows->get($question['number']);
            $written = $this->quizQuestion($slug, $question['number'], $member->track);
            $right = $row ? $row->last_choice === $written['answer'] : null;

            return $question + [
                'chosen' => $row?->last_choice,
                'right' => $right,
                'firstRight' => $row?->first_right,
                'why' => $right ? $written['why'] : null,
            ];
        }, $quiz);
    }

    /**
     * "Check" on one question. The first answer is saved for good (first_choice, first_right);
     * later answers only change last_choice. Once answered right, the question is done.
     * Returns 'saved' => false when no choice (or no such choice) was picked,
     * or null when there is no such question.
     */
    public function answerQuiz(User $member, string $slug, int $number, ?int $choice): ?array
    {
        $question = $this->quizQuestion($slug, $number, $member->track);
        if ($question === null) {
            return null;
        }

        if ($choice === null || ! array_key_exists($choice, array_values($question['choices']))) {
            return ['saved' => false];
        }

        $right = $choice === $question['answer'];
        $row = $member->lessonQuizAnswers()->firstOrNew(['lesson' => $slug, 'question' => $number]);

        if (! $row->exists) {
            $row->fill(['first_choice' => $choice, 'first_right' => $right]);
        } elseif ($row->last_choice === $question['answer']) {
            return ['saved' => false, 'right' => true];   // already done: nothing changes
        }

        $row->last_choice = $choice;
        $row->save();

        return ['saved' => true, 'right' => $right];
    }

    /* ----------------------------------------------------------------------
       Fill in the blanks (Step 13b). In a lesson file, each blank is written
       inside the code as [?answer?]. The page gets only the code around the
       blanks and the size of each box; answers are checked here on the server.
       ---------------------------------------------------------------------- */

    /** School rule: the "Show answer" button appears after this many wrong checks, so members try first. */
    public const SHOW_ANSWER_AFTER = 2;

    /** Finds each [?answer?] in the code. The answer is the part between [? and ?]. */
    private const BLANK = '/\[\?(.+?)\?\]/';

    /**
     * The exercises as the page shows them. Each line of code is split into pieces:
     * ['text' => 'cout '] for plain code, or ['blank' => 0, 'size' => 5] for a box to type in.
     * The answers are left out on purpose.
     */
    private function exercisesForPage(array $exercises): array
    {
        $page = [];

        foreach (array_values($exercises) as $i => $exercise) {
            $answers = $this->blankAnswers($exercise);
            $blank = 0;
            $lines = [];

            foreach (explode("\n", $exercise['code']) as $line) {
                $pieces = [];
                // Splitting on the blanks gives: text, answer, text, answer, text ...
                foreach (preg_split(self::BLANK, $line, -1, PREG_SPLIT_DELIM_CAPTURE) as $k => $part) {
                    if ($k % 2 === 1) {
                        // The box fits the longest answer that counts, plus one space.
                        $longest = max(array_map('mb_strlen', $answers[$blank]));
                        $pieces[] = ['blank' => $blank, 'size' => max(3, $longest + 1)];
                        $blank++;
                    } elseif ($part !== '') {
                        $pieces[] = ['text' => $part];
                    }
                }
                $lines[] = $pieces;
            }

            $page[] = [
                'number' => $i + 1,
                'total' => count($exercises),
                'task' => $exercise['task'],
                // What the judge types (null when the program reads nothing), shown beside the expected output.
                'input' => $exercise['input'] ?? null,
                'output' => $exercise['output'] ?? null,
                'lines' => $lines,
                'blanks' => $blank,
                'hints' => $exercise['hints'] ?? [],
            ];
        }

        return $page;
    }

    /**
     * Every answer that counts, for each blank of one exercise (already in the member's track):
     * the answer written in the code first, then any listed under 'also'.
     * For example [['print'], ['"Hi"', "'Hi'"]].
     */
    private function blankAnswers(array $exercise): array
    {
        preg_match_all(self::BLANK, $exercise['code'], $found);

        return array_map(
            fn (string $answer) => array_map(
                fn ($a) => trim((string) $a),
                [$answer, ...($exercise['also'][$answer] ?? [])],
            ),
            $found[1],
        );
    }

    /** One exercise of a lesson, in the member's track. Numbers start at 1. Null if there is no such exercise. */
    private function exercise(string $slug, int $number, ?string $track): ?array
    {
        if (! $this->lessonExists($slug)) {
            return null;
        }

        $exercises = array_values($this->forTrack($this->lessonFile($slug)['exercises'] ?? [], $track));

        return $exercises[$number - 1] ?? null;
    }

    /**
     * Check a member's answers to one exercise ($typed[0] is the first blank).
     * Spaces at the start and end don't count; everything else must match exactly,
     * capital letters too, because code is case-sensitive.
     * Returns a mark for each blank (true = right) and whether every blank is right,
     * or null if the exercise doesn't exist.
     */
    public function checkExercise(string $slug, int $number, ?string $track, array $typed): ?array
    {
        $exercise = $this->exercise($slug, $number, $track);
        if ($exercise === null) {
            return null;
        }

        $marks = [];
        foreach ($this->blankAnswers($exercise) as $i => $accepted) {
            $answer = is_string($typed[$i] ?? null) ? trim($typed[$i]) : '';
            $marks[] = in_array($answer, $accepted, true);
        }

        return ['marks' => $marks, 'solved' => ! in_array(false, $marks, true)];
    }

    /** What "Show answer" fills in: the answer written in the lesson for each blank. Null if there is no such exercise. */
    public function exerciseSolution(string $slug, int $number, ?string $track): ?array
    {
        $exercise = $this->exercise($slug, $number, $track);

        return $exercise === null ? null : array_column($this->blankAnswers($exercise), 0);
    }

    /** School rule: offer "Show answer" only after SHOW_ANSWER_AFTER wrong checks. */
    public function canShowAnswer(int $wrongChecks): bool
    {
        return $wrongChecks >= self::SHOW_ANSWER_AFTER;
    }

    /*
     * A member's progress on each exercise is saved in the lesson_exercises table
     * (one LessonExercise row per member per exercise), so it stays after signing out.
     * A row is made on the first Check; before that the exercise starts fresh.
     *
     * "With help" (decided in Step 13d): an exercise solved after "Show answer" still counts
     * as solved (solved_at), but only a solve without seeing the answer in that try sets solo_at.
     * "Try again on your own" starts a new try: empty boxes, no wrong checks, shown_at cleared.
     * So shown_at always means "Show answer was pressed in this try".
     */

    /** One exercise's saved progress as the page needs it, or a fresh start when there is no row yet. */
    private function exerciseState(?LessonExercise $row): array
    {
        return [
            'answers' => $row?->answers ?? [],          // what the member typed, one per blank
            'marks' => $row?->marks ?? [],              // the last check: true = right, one per blank
            'last' => $row?->last,                      // what happened last: 'right', 'wrong', 'empty', 'shown' or 'retry'
            'wrong' => $row?->wrong ?? 0,               // checks with a wrong box in this try (for "Show answer")
            'solved' => $row?->solved_at !== null,      // every box right at least once, with or without help
            'solo' => $row?->solo_at !== null,          // solved without seeing the answer
            'withHelp' => $row?->withHelp() ?? false,   // solved, but only after "Show answer"
            'shown' => $row?->shown_at !== null,        // "Show answer" pressed in this try
            'canShowAnswer' => $row !== null && $this->mayShowAnswer($row),
        ];
    }

    /**
     * School rule: "Show answer" is offered after SHOW_ANSWER_AFTER wrong checks in this try,
     * unless it was already shown or the exercise is solved in this try (or solved on your own).
     */
    private function mayShowAnswer(LessonExercise $row): bool
    {
        return $row->solo_at === null
            && $row->last !== 'right'
            && $row->shown_at === null
            && $this->canShowAnswer($row->wrong);
    }

    /** The member's row for one exercise; a new, unsaved one (starting now) if they haven't checked it yet. */
    private function exerciseRow(User $member, string $slug, int $number): LessonExercise
    {
        return $member->lessonExercises()->firstOrNew(
            ['lesson' => $slug, 'exercise' => $number],
            ['started_at' => now(), 'wrong' => 0],
        );
    }

    /**
     * The page's exercises, each with the member's progress added: every box gets
     * its value, a mark ('right', 'wrong', 'shown' or null) and a label for screen readers;
     * plus what happened last, solved / with help / shown, and whether "Show answer" is offered.
     * All of the lesson's rows are loaded in one query.
     */
    public function withExerciseProgress(User $member, string $slug, array $exercises): array
    {
        $rows = $member->lessonExercises()->where('lesson', $slug)->get()->keyBy('exercise');

        return array_map(function (array $exercise) use ($rows) {
            $state = $this->exerciseState($rows->get($exercise['number']));

            foreach ($exercise['lines'] as $l => $line) {
                foreach ($line as $p => $piece) {
                    if (! isset($piece['blank'])) {
                        continue;
                    }
                    $i = $piece['blank'];
                    $mark = $state['marks'][$i] ?? null;
                    $exercise['lines'][$l][$p] += [
                        'value' => $state['answers'][$i] ?? '',
                        'mark' => match (true) {
                            $state['last'] === 'shown' => 'shown',
                            $mark === true => 'right',
                            $mark === false => 'wrong',
                            default => null,
                        },
                        'label' => 'Box '.($i + 1).' of '.$exercise['blanks'],
                    ];
                }
            }

            return $exercise + [
                'last' => $state['last'],
                'right' => count(array_filter($state['marks'])),
                'solved' => $state['solved'],
                'solo' => $state['solo'],
                'withHelp' => $state['withHelp'],
                'shown' => $state['shown'],
                'canShowAnswer' => $state['canShowAnswer'],
                // "Try again on your own" is offered once solved with help (not right after pressing it).
                'canRetry' => $state['withHelp'] && $state['last'] !== 'retry',
            ];
        }, $exercises);
    }


    /**
     * "Check": mark the answers and remember them. A check with a wrong box counts toward
     * "Show answer"; an empty check doesn't. Once solved, an exercise stays solved.
     * The first solve sets solved_at; a solve without "Show answer" in this try also sets solo_at.
     * Returns the saved progress, or null if there is no such exercise.
     */
    public function submitExercise(User $member, string $slug, int $number, array $typed): ?array
    {
        $result = $this->checkExercise($slug, $number, $member->track, $typed);
        if ($result === null) {
            return null;
        }

        $answers = [];
        foreach (array_keys($result['marks']) as $i) {
            $answers[] = is_string($typed[$i] ?? null) ? $typed[$i] : '';
        }
        $empty = trim(implode('', $answers)) === '';

        $row = $this->exerciseRow($member, $slug, $number);
        $row->answers = $answers;
        $row->marks = $empty ? [] : $result['marks'];
        $row->last = $empty ? 'empty' : ($result['solved'] ? 'right' : 'wrong');
        $row->wrong += $row->last === 'wrong' ? 1 : 0;

        if ($result['solved']) {
            $row->solved_at ??= now();
            if ($row->shown_at === null) {
                $row->solo_at ??= now();
            }
        }

        $row->save();

        return $this->exerciseState($row);
    }

    /**
     * "Show answer": fill the boxes with the lesson's answers, but only after enough wrong checks
     * (asking earlier changes nothing). Returns the saved progress, or null if there is no such exercise.
     */
    public function revealExercise(User $member, string $slug, int $number): ?array
    {
        $solution = $this->exerciseSolution($slug, $number, $member->track);
        if ($solution === null) {
            return null;
        }

        $row = $this->exerciseRow($member, $slug, $number);
        if ($row->exists && $this->mayShowAnswer($row)) {
            $row->fill(['answers' => $solution, 'marks' => [], 'last' => 'shown', 'shown_at' => now()])->save();
        }

        return $this->exerciseState($row->exists ? $row : null);
    }

    /**
     * "Try again on your own": after solving with help, start a new try with empty boxes.
     * Solving it now without "Show answer" sets solo_at. Only for exercises solved with help
     * (asking otherwise changes nothing). Returns the saved progress, or null if there is no such exercise.
     */
    public function retryExercise(User $member, string $slug, int $number): ?array
    {
        if ($this->exerciseSolution($slug, $number, $member->track) === null) {
            return null;
        }

        $row = $this->exerciseRow($member, $slug, $number);
        if ($row->exists && $row->withHelp()) {
            $row->fill([
                'answers' => [], 'marks' => [], 'last' => 'retry', 'wrong' => 0,
                'started_at' => now(), 'shown_at' => null,
            ])->save();
        }

        return $this->exerciseState($row->exists ? $row : null);
    }

    /* ----------------------------------------------------------------------
       ▶ Watch it run (Step 13c). A lesson's 'trace' lists, by hand, what
       happens when its example runs: which line runs, which boxes (variables)
       change, and what gets printed. No code is ever run, on the server or
       in the browser: the lesson file says what happens.
       ---------------------------------------------------------------------- */

    /**
     * The trace as the page shows it: one complete picture per step. Step 0 is "nothing has run yet";
     * step k is just after the k-th line has run. A lesson file lists only what changes at each step,
     * so here the boxes, the output and the input read so far are carried forward.
     * $input is the example's input (what the judge types, one line per input line), or null when the
     * program reads nothing. Returns [] when the lesson has no trace.
     */
    private function traceSteps(array $trace, ?string $input = null): array
    {
        if ($trace === []) {
            return [];
        }

        $total = count($trace);
        $boxes = [];    // name => value, in the order the boxes were made
        $output = [];   // one item per printed line
        $inputLines = $input === null ? null : explode("\n", $input);
        $used = 0;      // input lines read so far
        $steps = [];

        // An empty step in front of the lesson's steps is step 0.
        foreach (array_merge([[]], array_values($trace)) as $k => $step) {
            $set = $step['set'] ?? [];
            $before = $boxes;
            $usedBefore = $used;

            foreach ($set as $name => $value) {
                $boxes[$name] = (string) $value;
            }
            if (isset($step['print'])) {
                $output[] = (string) $step['print'];
            }
            // 'read' => 2: this line reads the next two lines of input.
            $used += (int) ($step['read'] ?? 0);

            $steps[] = [
                'number' => $k,
                'total' => $total,
                'line' => $step['line'] ?? null,
                'note' => $step['note'] ?? null,
                'boxes' => array_map(fn (string $name) => [
                    'name' => $name,
                    'value' => $boxes[$name],
                    'changed' => array_key_exists($name, $set),
                    // The old value, when this step replaced it (the page shows it crossed out).
                    'was' => array_key_exists($name, $set) && isset($before[$name]) && $before[$name] !== $boxes[$name]
                        ? $before[$name] : null,
                ], array_map('strval', array_keys($boxes))),
                'output' => $output,
                'printed' => isset($step['print']),
                // The input panel (null when the program reads nothing): each line is 'read' (earlier),
                // 'new' (read by this step) or 'waiting' (not read yet).
                'input' => $inputLines === null ? null : array_map(fn (int $i) => [
                    'text' => $inputLines[$i],
                    'state' => match (true) {
                        $i < $usedBefore => 'read',
                        $i < $used => 'new',
                        default => 'waiting',
                    },
                ], array_keys($inputLines)),
                'inputRead' => $used,
                // Where the Back and Step buttons go (null: the button is turned off).
                'back' => $k > 0 ? $k - 1 : null,
                'forward' => $k < $total ? $k + 1 : null,
            ];
        }

        return $steps;
    }

    /**
     * The step to show, from the address (?step=3). Numbers out of range are kept in range,
     * so ?step=99 shows the last step. Null when the lesson has no trace.
     */
    public function traceStep(array $steps, int $number): ?array
    {
        if ($steps === []) {
            return null;
        }

        return $steps[max(0, min($number, count($steps) - 1))];
    }

    /**
     * The finish card's numbers, from the page's exercises (withExerciseProgress), so no extra query:
     * how many exercises, how many solved, how many of those only with help, and whether the
     * lesson can be finished. School rule (Step 13d): every exercise must be solved; solved with
     * help counts. A lesson without exercises can always be finished.
     */
    public function lessonFinishState(array $exercises): array
    {
        $solved = array_filter($exercises, fn (array $e) => $e['solved']);

        return [
            'total' => count($exercises),
            'solved' => count($solved),
            'withHelp' => count(array_filter($solved, fn (array $e) => $e['withHelp'])),
            'canFinish' => count($solved) === count($exercises),
        ];
    }

    /** The same rule as lessonFinishState(), for one member and lesson (used when "Finish" is pressed). */
    public function canFinishLesson(User $member, string $slug): bool
    {
        $exercises = $this->withExerciseProgress($member, $slug, $this->lesson($slug, $member->track)['exercises']);

        return $this->lessonFinishState($exercises)['canFinish'];
    }

    /**
     * Mark a lesson as finished (only once) and say where to go next.
     * The controller checks canFinishLesson() first.
     * Returns the next lesson's slug, or null when there is no next lesson yet.
     */
    public function finishLesson(User $member, string $slug): ?string
    {
        $member->lessonProgress()->firstOrCreate(['lesson' => $slug], ['completed_at' => now()]);

        return $this->nextLesson($this->doneLessons($member));
    }

    /* ----------------------------------------------------------------------
       Lesson progress for the adviser (Step 13d-4).
       ---------------------------------------------------------------------- */

    /** School rule: a help rate above this percent is flagged for the adviser (a talk, not a penalty). */
    public const HELP_FLAG_PERCENT = 40;

    /** School rule: no flag until this many exercises are solved, so one early "Show answer" doesn't flag a beginner. */
    public const HELP_FLAG_MIN_SOLVED = 4;

    /** Percent of solved exercises that were solved only with help (whole number), or null when nothing is solved yet. */
    public function helpRate(int $solved, int $withHelp): ?int
    {
        return $solved === 0 ? null : (int) round($withHelp / $solved * 100);
    }

    /** Should the adviser see the "Worth a talk" flag? Only after enough solves, and above HELP_FLAG_PERCENT. */
    public function isHelpFlagged(int $solved, int $withHelp): bool
    {
        return $solved >= self::HELP_FLAG_MIN_SOLVED && $this->helpRate($solved, $withHelp) > self::HELP_FLAG_PERCENT;
    }

    /**
     * The All members table's lesson columns for one member: lessons finished, help rate and its flag.
     * Reads the counts MemberController::index adds with withCount (lessons_done, solved_count, help_count),
     * so the table runs no extra query per member.
     */
    public function memberLearningSummary(User $member): array
    {
        $solved = (int) $member->solved_count;
        $withHelp = (int) $member->help_count;

        return [
            'done' => (int) $member->lessons_done,
            'helpRate' => $this->helpRate($solved, $withHelp),
            'flagged' => $this->isHelpFlagged($solved, $withHelp),
        ];
    }

    /**
     * One member's learning path for the adviser's Manage page: a row per lesson (finished date,
     * exercises solved and with help, quiz questions right on the first try) and the totals,
     * with the help rate and its flag. Three queries, however many lessons there are.
     */
    public function memberLessonReport(User $member): array
    {
        $finished = $member->lessonProgress()->get()->keyBy('lesson');
        $exercises = $member->lessonExercises()->whereNotNull('solved_at')->get()->groupBy('lesson');
        $answers = $member->lessonQuizAnswers()->get()->groupBy('lesson');

        $lessons = [];
        foreach ($this->lessonOrder() as $slug) {
            $file = $this->lessonFile($slug);
            $solved = $exercises->get($slug, collect());
            $answered = $answers->get($slug, collect());

            $lessons[] = [
                'slug' => $slug,
                'label' => str_replace('-', '.', $slug),              // "1-2" is shown as "1.2"
                'title' => $this->forTrack($file['title'], $member->track),   // a title can differ per track
                'finishedAt' => $finished->get($slug)?->completed_at,
                'started' => $solved->isNotEmpty() || $answered->isNotEmpty(),
                'exercises' => count($file['exercises'] ?? []),
                'solved' => $solved->count(),
                'withHelp' => $solved->filter(fn ($row) => $row->withHelp())->count(),
                'questions' => count($file['quiz'] ?? []),
                'answered' => $answered->count(),
                'firstRight' => $answered->where('first_right', true)->count(),
            ];
        }

        $solved = array_sum(array_column($lessons, 'solved'));
        $withHelp = array_sum(array_column($lessons, 'withHelp'));

        return [
            'lessons' => $lessons,
            'finished' => count(array_filter(array_column($lessons, 'finishedAt'))),
            'total' => count($lessons),
            'solved' => $solved,
            'withHelp' => $withHelp,
            'exercises' => array_sum(array_column($lessons, 'exercises')),
            'answered' => array_sum(array_column($lessons, 'answered')),
            'firstRight' => array_sum(array_column($lessons, 'firstRight')),
            'helpRate' => $this->helpRate($solved, $withHelp),
            'flagged' => $this->isHelpFlagged($solved, $withHelp),
        ];
    }

    /* ======================================================================
       Crew card: the member's skill card (on Home and Profile, and as a PNG to post).
       ====================================================================== */

    /**
     * Coding ranks, by how many islands in a row from Island 1 are cleared.
     * 2 = Islands 1–2, 6 = all of Leg 1, 9 = all of Leg 2.
     */
    public const CODING_RANKS = [
        0 => ['Bagong Tripulante', 'New Crew'],
        2 => ['Mananagwan', 'Rower'],
        6 => ['Piloto', 'Navigator'],
        9 => ['Kapitan', 'Captain'],
    ];

    /** The coding rank for a number of cleared islands, and what the next rank needs. */
    public function codingRank(int $islandsCleared): array
    {
        $rank = null;
        $next = null;
        foreach (self::CODING_RANKS as $islands => [$name, $english]) {
            if ($islandsCleared >= $islands) {
                $rank = ['name' => $name, 'english' => $english, 'fullName' => "{$name} ({$english})"];
            } elseif ($next === null) {
                $next = ['name' => $name, 'english' => $english, 'islands' => $islands];
            }
        }

        return $rank + ['next' => $next];
    }

    /**
     * Everything on a member's crew card: typing skill, coding skill and badges.
     * Codename only, never the real name, because the card may be posted online.
     * Uses the loaded typingResults, badges and lessonProgress, so load them with with() for many members.
     */
    public function crewCard(User $member): array
    {
        $results = $member->typingResults;
        $level = $this->typingLevel($results);
        $best = $this->bestTypingResult($results);

        $path = $this->learningPath($member, $member->lessonProgress->pluck('lesson')->all());
        $islands = collect($path['legs'])->pluck('islands')->flatten(1);
        // Islands cleared in a row from Island 1 (a "coming soon" island stops the count).
        $cleared = 0;
        foreach ($islands as $island) {
            if ($island['state'] !== 'done') {
                break;
            }
            $cleared++;
        }

        $badges = $member->badges->sortByDesc('earned_at')->values();

        return [
            'codename' => $member->codename,
            'avatarColor' => $member->avatarColor(),
            'track' => $path['track'],
            'typing' => [
                'level' => $level['level'],
                'stage' => $this->typingStages()[$level['stage']]['name'],
                'stageStep' => $level['stageStep'],
                'stagePercent' => $level['stagePercent'],
                'tests' => $results->count(),
                'bestWpm' => $best?->wpm,
                'bestAccuracy' => $best?->accuracy,
                'title' => $this->speedTitle($best?->wpm),
            ],
            'coding' => [
                'rank' => $this->codingRank($cleared),
                'islandsCleared' => $cleared,
                'islands' => $islands->map(fn (array $i) => ['number' => $i['number'], 'state' => $i['state']])->all(),
                'lessonsDone' => $path['done'],
                'lessonsTotal' => $path['total'],
                'percent' => $path['percent'],
            ],
            'badges' => [
                'count' => $badges->count(),
                'recent' => $badges->take(3)->map(fn (UserBadge $b) => $this->badgeInfo($b->badge))->all(),
            ],
            'month' => now()->format('F Y'),
        ];
    }

    /* ======================================================================
       Member dashboard (the Home page).
       ====================================================================== */

    /**
     * Everything on the member's Home dashboard: what to do next, stat tiles,
     * the voyage strip, the WPM trend, the closest badge goals and recent activity.
     * Uses the loaded typingResults, badges and lessonProgress (load them first).
     */
    public function memberDashboard(User $member): array
    {
        $results = $member->typingResults;
        $level = $this->typingLevel($results);
        $stats = $this->badgeStats($results);
        $best = $this->bestTypingResult($results);
        $path = $this->learningPath($member, $member->lessonProgress->pluck('lesson')->all());
        $earned = $member->badges->count();

        return [
            'next' => [
                'lesson' => $path['next'] ? ['slug' => $path['next'], 'label' => $this->lessonLabel($path['next'], $member->track)] : null,
                'typing' => ['level' => $level['level'], 'stage' => $this->typingStages()[$level['stage']]['name']] + $level['target'],
            ],
            'tiles' => [
                ['label' => 'Lessons finished', 'value' => $path['done'], 'note' => "of {$path['total']} so far", 'tone' => 'sky'],
                ['label' => 'Typing level', 'value' => $level['level'], 'note' => $this->typingStages()[$level['stage']]['name'].' stage', 'tone' => 'sun'],
                ['label' => 'Best speed', 'value' => $best ? "{$best->wpm} WPM" : '–', 'note' => $best ? "{$best->accuracy}% accuracy" : 'No ranked test yet', 'tone' => 'good'],
                ['label' => 'Badges', 'value' => $earned, 'note' => $earned ? 'earned so far' : 'Earn your first!', 'tone' => 'coral'],
                ['label' => 'Active weeks', 'value' => $stats['weeks'], 'note' => 'weeks with a typing test', 'tone' => 'sky'],
            ],
            'islands' => collect($path['legs'])->pluck('islands')->flatten(1)->all(),
            'trend' => $this->wpmTrend($results, $level['target']['wpm']),
            'goals' => collect($this->badgeShelf($member)['next'])->sortByDesc('percent')->take(3)->values()->all(),
            'activity' => $this->recentActivity($member),
        ];
    }

    /** A lesson's short label, e.g. "1.2 Variables are labeled boxes". */
    public function lessonLabel(string $slug, ?string $track): string
    {
        return str_replace('-', '.', $slug).' '.$this->forTrack($this->lessonFile($slug)['title'], $track);
    }

    /**
     * The WPM of the last 10 typing tests as points for a small SVG line chart
     * (600 × 220 drawing area), plus gridlines and the current level's target line.
     * Null with fewer than 2 tests (a line needs two points).
     */
    public function wpmTrend(Collection $results, int $targetWpm): ?array
    {
        $tests = $results->sortBy([['created_at', 'desc'], ['id', 'desc']])->take(10)->reverse()->values();
        if ($tests->count() < 2) {
            return null;
        }

        // The chart area inside the 600 × 220 box: room on the left for the axis numbers.
        [$left, $top, $width, $height] = [44, 12, 540, 176];
        // The top of the scale: the highest WPM or target, rounded up to the next 10.
        $max = (int) (ceil(max($tests->max('wpm'), $targetWpm) / 10) * 10);
        $y = fn (float $wpm) => round($top + (1 - $wpm / $max) * $height, 1);
        $step = $width / ($tests->count() - 1);

        $points = $tests->map(fn (TypingResult $r, int $i) => [
            'x' => round($left + $i * $step, 1),
            'y' => $y($r->wpm),
            'wpm' => $r->wpm,
            'accuracy' => $r->accuracy,
            'level' => $r->level,
            'passed' => $r->passed,
            'date' => $r->created_at->format('M j'),
        ])->all();

        return [
            'points' => $points,
            'line' => collect($points)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' '),
            'grid' => array_map(fn (int $wpm) => ['y' => $y($wpm), 'label' => $wpm], range(0, $max, $max / 2)),
            'target' => ['y' => $y($targetWpm), 'wpm' => $targetWpm],
            'left' => $left,
            'right' => $left + $width,
            'bottom' => $top + $height,
        ];
    }

    /**
     * The member's latest finished lessons, typing tests and badges, newest first.
     * Uses the loaded typingResults, badges and lessonProgress.
     */
    public function recentActivity(User $member, int $limit = 8): array
    {
        $lessons = $member->lessonProgress
            ->filter(fn ($p) => $this->lessonExists($p->lesson))
            ->map(fn ($p) => ['when' => $p->completed_at, 'icon' => '📘', 'text' => 'Finished lesson '.$this->lessonLabel($p->lesson, $member->track)]);
        $tests = $member->typingResults
            ->map(fn (TypingResult $r) => ['when' => $r->created_at, 'icon' => '⌨', 'text' => "Typing level {$r->level}: {$r->wpm} WPM, {$r->accuracy}% accuracy".($r->passed ? ' (passed)' : '')]);
        $badges = $member->badges
            ->map(fn (UserBadge $b) => ['when' => $b->earned_at, 'icon' => '🏅', 'text' => 'Earned the '.$this->badgeInfo($b->badge)['fullName'].' badge']);

        return $lessons->concat($tests)->concat($badges)
            ->sortByDesc(fn (array $a) => $a['when']->getTimestamp())
            ->take($limit)
            ->values()
            ->all();
    }

    /** The file name for a member's card, e.g. "codebarkada-bytebayani.png". */
    public function crewCardFileName(User $member): string
    {
        return 'codebarkada-'.(Str::slug((string) $member->codename) ?: 'member-'.$member->id).'.png';
    }

    /** One member's crew card as a PNG. Load typingResults, badges and lessonProgress first. */
    public function crewCardPng(User $member): string
    {
        return app(CrewCardImage::class)->png($this->crewCard($member));
    }

    /**
     * Every given member's crew card in one ZIP file, for the adviser's bulk download.
     * Returns the path of a temporary file (the controller deletes it after sending).
     * Load typingResults, badges and lessonProgress with with() first.
     */
    public function crewCardsZip(Collection $members): string
    {
        // About 0.25 s per card, so a big club (100+ members) needs more than the usual 30 seconds.
        set_time_limit(300);

        $image = new CrewCardImage;
        $path = tempnam(sys_get_temp_dir(), 'crew-cards');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::OVERWRITE);

        $used = [];
        foreach ($members as $member) {
            $name = $this->crewCardFileName($member);
            // Two codenames can give the same file name ("Byte Bayani" and "byte-bayani"): add the id.
            if (isset($used[$name])) {
                $name = Str::replaceLast('.png', "-{$member->id}.png", $name);
            }
            $used[$name] = true;
            $zip->addFromString($name, $image->png($this->crewCard($member)));
        }
        $zip->close();

        return $path;
    }
}
