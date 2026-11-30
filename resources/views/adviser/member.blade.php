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
@endsection
