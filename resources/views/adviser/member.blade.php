@extends('layouts.app')

@section('title', 'Manage '.$member->fullName())

@section('content')
    <div class="mb-4">
        <a href="{{ route('adviser.members.index') }}" class="small">&larr; Back to members</a>
        <h1 class="mt-2">Manage member</h1>
    </div>

    <div class="row g-4">
        {{-- 1. Profile --}}
        <div class="col-lg-5">
            <div class="card p-4 h-100">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <x-avatar :user="$member" size="64" />
                    <div>
                        <h2 class="h4 mb-1">{{ $member->displayName() }}</h2>
                        <span class="badge rounded-pill tone-{{ $status['tone'] }}">{{ $status['label'] }}</span>
                    </div>
                </div>

                {{-- The member's crew card as a PNG (members get one after the welcome setup) --}}
                @if ($member->codename)
                    <a class="btn btn-outline-light btn-sm mb-3" href="{{ route('adviser.cards.show', $member) }}" download>⬇ Download crew card</a>
                @endif

                <dl class="row mb-0 small">
                    <dt class="col-4 text-body-secondary fw-normal">Name</dt>
                    <dd class="col-8">{{ $member->fullName() }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Email</dt>
                    <dd class="col-8 text-break">{{ $member->email }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Codename</dt>
                    <dd class="col-8">{{ $member->codename ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Grade level</dt>
                    <dd class="col-8">{{ $member->grade ? 'Grade '.$member->grade : '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Section</dt>
                    <dd class="col-8">{{ $member->section ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Birthday</dt>
                    <dd class="col-8">{{ $member->birthday?->format('M j, Y') ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Age</dt>
                    <dd class="col-8">{{ $member->age() ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Sex</dt>
                    <dd class="col-8">{{ $sexes[$member->sex] ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Address</dt>
                    <dd class="col-8 text-break">{{ $member->address ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Track</dt>
                    <dd class="col-8">{{ $tracks[$member->track]['name'] ?? '–' }}</dd>

                    <dt class="col-4 text-body-secondary fw-normal">Added</dt>
                    <dd class="col-8 mb-0">{{ $member->created_at->format('M j, Y') }}</dd>
                </dl>
            </div>
        </div>

        <div class="col-lg-7 d-flex flex-column gap-4">
            {{-- 2. Edit details --}}
            <div class="card p-4">
                <h2 class="h5">Edit details</h2>
                <p class="small text-body-secondary">
                    The member fills in birthday, sex and address at first sign-in; you can fix them here.
                </p>

                <form method="POST" action="{{ route('adviser.members.update', $member) }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="first_name">First name</label>
                            <input id="first_name" name="first_name" type="text" maxlength="50" required
                                   value="{{ old('first_name', $member->first_name) }}"
                                   @class(['form-control', 'is-invalid' => $errors->has('first_name')])>
                            @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="last_name">Last name</label>
                            <input id="last_name" name="last_name" type="text" maxlength="50" required
                                   value="{{ old('last_name', $member->last_name) }}"
                                   @class(['form-control', 'is-invalid' => $errors->has('last_name')])>
                            @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="grade">Grade level</label>
                            <select id="grade" name="grade" @class(['form-select', 'is-invalid' => $errors->has('grade')])>
                                <option value="">–</option>
                                @foreach ($grades as $grade)
                                    <option value="{{ $grade }}" @selected(old('grade', $member->grade) === $grade)>Grade {{ $grade }}</option>
                                @endforeach
                            </select>
                            @error('grade') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="section">Section name</label>
                            <input id="section" name="section" type="text" maxlength="50"
                                   value="{{ old('section', $member->section) }}" placeholder="e.g. Ruby"
                                   @class(['form-control', 'is-invalid' => $errors->has('section')])>
                            @error('section') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        @include('partials.personal-fields', ['required' => false])
                    </div>

                    <button class="btn btn-primary" type="submit">Save details</button>
                </form>
            </div>

            {{-- 3. Reset password --}}
            <div class="card p-4">
                <h2 class="h5">Reset password</h2>
                <p class="small text-body-secondary">
                    Sets a new default password. {{ $member->fullName() }} must change it at the next sign-in,
                    and is signed out on every device right away.
                </p>

                <form method="POST" action="{{ route('adviser.members.password', $member) }}" novalidate>
                    @csrf
                    @method('PUT')

                    <label class="form-label" for="default_password">New default password</label>
                    <div class="input-group has-validation">
                        <input id="default_password" name="default_password" type="text" autocomplete="off" spellcheck="false" required
                               aria-describedby="reset-help"
                               @class(['form-control', 'is-invalid' => $errors->has('default_password')])>
                        <button class="btn btn-primary" type="submit">Reset password</button>
                        @error('default_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div id="reset-help" class="form-text">At least 8 characters.</div>
                </form>
            </div>

            {{-- 4. Delete member --}}
            <div class="card p-4 danger-zone">
                <h2 class="h5">Delete member</h2>
                <p class="small text-body-secondary">Removes the account and all of the member's data.</p>

                <form method="POST" action="{{ route('adviser.members.destroy', $member) }}" novalidate>
                    @csrf
                    @method('DELETE')

                    <div class="form-check mb-3">
                        <input id="confirm" name="confirm" type="checkbox" value="1" required
                               @class(['form-check-input', 'is-invalid' => $errors->has('confirm')])>
                        <label class="form-check-label" for="confirm">
                            Yes, delete {{ $member->fullName() }} and all their data. This can't be undone.
                        </label>
                        @error('confirm')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button class="btn btn-danger" type="submit">Delete member</button>
                </form>
            </div>
        </div>
    </div>

    {{-- 5. Typing results --}}
    <div class="card p-4 mt-4">
        <h2 class="h5 mb-3">Typing results</h2>

        @if ($typing['count'] === 0)
            <p class="text-body-secondary mb-0">No typing tests yet.</p>
        @else
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Best WPM</span>
                    <span class="stat-value">{{ $typing['best']?->wpm ?? '–' }}</span>
                    <span class="small text-body-secondary d-block">
                        {{ $typing['best'] ? $typing['best']->accuracy.'% accuracy' : 'No test at '.$minAccuracy.'%+ accuracy yet' }}
                    </span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Average (last 5)</span>
                    <span class="stat-value">{{ $typing['averageWpm'] }}</span>
                    <span class="small text-body-secondary d-block">WPM at {{ $typing['averageAccuracy'] }}% accuracy</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Level</span>
                    <span class="stat-value">{{ $typing['level']['level'] }}</span>
                    <span class="small text-body-secondary d-block">{{ $typing['level']['reached'] }} passed · {{ $typing['count'] }} tests</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Last test</span>
                    <span class="d-block mt-2">{{ $typing['lastTestedAt']->format('M j, Y') }}</span>
                    <span class="small text-body-secondary">{{ $typing['lastTestedAt']->diffForHumans() }}</span>
                </div>
            </div>

            <h3 class="h6">Last {{ $typing['recent']->count() }} tests</h3>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Level</th>
                            <th scope="col">Passage</th>
                            <th scope="col" class="text-end">WPM</th>
                            <th scope="col" class="text-end">Accuracy</th>
                            <th scope="col" class="text-end">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($typing['recent'] as $result)
                            <tr>
                                <td class="text-nowrap">{{ $result->created_at->format('M j, Y g:i A') }}</td>
                                <td>
                                    {{ $result->level ?: 'Practice' }}
                                    @if ($result->passed) <span class="badge rounded-pill tone-good ms-1">Passed</span> @endif
                                </td>
                                <td class="font-monospace small">{{ $result->passage }}</td>
                                <td class="text-end">{{ $result->wpm }}</td>
                                <td class="text-end">{{ $result->accuracy }}%</td>
                                <td class="text-end">{{ $result->duration_seconds }} s</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 6. Learning path: lessons, exercises (with help) and Check yourself first tries --}}
    <div class="card p-4 mt-4" id="learning">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 mb-0">Learning path</h2>
            @if ($learning['flagged'])
                <span class="badge tone-coral">⚑ Worth a talk: {{ $learning['helpRate'] }}% solved with help</span>
            @endif
        </div>

        @if ($learning['finished'] === 0 && $learning['solved'] === 0 && $learning['answered'] === 0)
            <p class="text-body-secondary mb-0">No lessons started yet.</p>
        @else
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Lessons finished</span>
                    <span class="stat-value">{{ $learning['finished'] }}</span>
                    <span class="small text-body-secondary d-block">of {{ $learning['total'] }}</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Exercises solved</span>
                    <span class="stat-value">{{ $learning['solved'] }}</span>
                    <span class="small text-body-secondary d-block">of {{ $learning['exercises'] }} · {{ $learning['withHelp'] }} with help</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Help rate</span>
                    <span class="stat-value">{{ $learning['helpRate'] === null ? '–' : $learning['helpRate'].'%' }}</span>
                    <span class="small text-body-secondary d-block">flagged above {{ $helpFlagPercent }}% (after {{ $helpFlagMinSolved }} solves)</span>
                </div>
                <div class="col-6 col-md-3">
                    <span class="stat-label d-block">Quiz, first try</span>
                    <span class="stat-value">{{ $learning['firstRight'] }}</span>
                    <span class="small text-body-secondary d-block">right of {{ $learning['answered'] }} answered</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Lesson</th>
                            <th scope="col">Finished</th>
                            <th scope="col" class="text-end">Exercises</th>
                            <th scope="col" class="text-end">Quiz, first try</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($learning['lessons'] as $lesson)
                            <tr>
                                <td><span class="text-body-secondary">{{ $lesson['label'] }}</span> {{ $lesson['title'] }}</td>
                                <td class="text-nowrap">
                                    @if ($lesson['finishedAt'])
                                        {{ $lesson['finishedAt']->format('M j, Y') }}
                                    @elseif ($lesson['started'])
                                        <span class="text-body-secondary">In progress</span>
                                    @else
                                        <span class="text-body-secondary">Not started</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $lesson['solved'] }} of {{ $lesson['exercises'] }}
                                    @if ($lesson['withHelp'])
                                        <span class="badge rounded-pill tone-sky ms-1">{{ $lesson['withHelp'] }} with help</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    {{ $lesson['answered'] ? $lesson['firstRight'].' of '.$lesson['answered'] : '–' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 7. Badges --}}
    <div class="mt-4">
        @include('partials.badge-shelf')
    </div>
@endsection
