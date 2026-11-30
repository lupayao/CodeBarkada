<?php

namespace App\Services;

use App\Models\TypingResult;
use App\Models\User;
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
    // Typing test
    // ---------------------------------------------------------------------

    /** School rule: a typing speed above this is treated as pasted, not typed. */
    public const MAX_WPM = 200;

    /**
     * The practice passages, with code-flavored text so members practice
     * the symbols they use in contests. One line each (no Tab key needed).
     */
    public function typingPassages(): array
    {
        return [
            'py-loop' => 'for i in range(n): total += a[i] # add every number in the list to the total',
            'py-input' => 'n, k = map(int, input().split()) reads two numbers from one line of input.',
            'py-dict' => 'count = {} then count[x] = count.get(x, 0) + 1 counts how often each x appears.',
            'cpp-loop' => 'for (int i = 0; i < n; i++) { sum += a[i]; } adds up an array in C++.',
            'cpp-io' => 'int n; cin >> n; cout << n * 2 << endl; reads a number and prints its double.',
            'logic' => 'If every test case passes on your laptop, try the edge cases: 0, 1, and the biggest n.',
        ];
    }

    /** Pick a random passage key for the next test. */
    public function pickPassage(): string
    {
        return array_rand($this->typingPassages());
    }

    /**
     * Score a typing test.
     *  - Characters are compared one by one with the passage (capitals and spaces count).
     *  - accuracy = correct characters ÷ characters typed (extra characters count as wrong).
     *  - wpm = (correct characters ÷ 5) ÷ minutes, so mistakes lower the speed too.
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
        ];
    }

    /**
     * Score a finished test and save it for the member.
     * Returns null when the speed is impossible (the text was most likely pasted).
     */
    public function recordTypingResult(User $member, string $passageKey, string $typed, int $seconds): ?TypingResult
    {
        $score = $this->typingScore($this->typingPassages()[$passageKey], $typed, $seconds);

        if ($score['wpm'] > self::MAX_WPM) {
            return null;
        }

        return $member->typingResults()->create([
            'passage' => $passageKey,
            'wpm' => $score['wpm'],
            'accuracy' => $score['accuracy'],
            'duration_seconds' => min($score['seconds'], 65535),   // fits the database column
        ]);
    }
}
