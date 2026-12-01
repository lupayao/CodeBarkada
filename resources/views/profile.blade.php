@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <div class="mb-4">
        <span class="kicker">Member</span>
        <h1 class="mt-2">My profile</h1>
    </div>

    {{-- The crew card, with a button to save it as an image for social media --}}
    <x-crew-card :member="$member" :card="$card" :download="route('card.download')" class="mb-4" />

    <div class="row g-4">
        <div class="col-lg-4 d-flex flex-column gap-4">
            {{-- 1. Details the adviser manages (read only) --}}
            <div class="card p-4">
                <h2 class="h5 mb-3">My details</h2>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-body-secondary fw-normal">First name</dt>
                    <dd class="col-7">{{ $member->first_name }}</dd>

                    <dt class="col-5 text-body-secondary fw-normal">Last name</dt>
                    <dd class="col-7">{{ $member->last_name ?? '–' }}</dd>

                    <dt class="col-5 text-body-secondary fw-normal">Email</dt>
                    <dd class="col-7 text-break">{{ $member->email }}</dd>

                    <dt class="col-5 text-body-secondary fw-normal">Grade level</dt>
                    <dd class="col-7">{{ $member->grade ? 'Grade '.$member->grade : '–' }}</dd>

                    <dt class="col-5 text-body-secondary fw-normal">Section</dt>
                    <dd class="col-7">{{ $member->section ?? '–' }}</dd>

                    <dt class="col-5 text-body-secondary fw-normal">Age</dt>
                    <dd class="col-7 mb-0">{{ $member->age() ?? '–' }}</dd>
                </dl>
                <p class="form-text mb-0 mt-3">Something wrong here? Ask the club adviser to fix it.</p>
            </div>

            {{-- 3. Password --}}
            <div class="card p-4">
                <h2 class="h5">Password</h2>
                <p class="small text-body-secondary">Changing it signs you out on your other devices.</p>
                <div>
                    <a class="btn btn-outline-light" href="{{ route('password.edit') }}">Change password</a>
                </div>
            </div>
        </div>

        {{-- 2. Codename, track and coder bot (same fields as the welcome page) --}}
        <div class="col-lg-8">
            <form method="POST" action="{{ route('profile.update') }}" novalidate>
                @csrf
                @method('PUT')

                @include('partials.profile-fields')

                {{-- Birthday, sex and address (only you and the adviser can see these) --}}
                <div class="card p-4 mb-4">
                    <h2 class="h4 mb-1">Personal details</h2>
                    <p class="small text-body-secondary">Only you and the club adviser can see these.</p>
                    @include('partials.personal-fields')
                </div>

                <button class="btn btn-primary" type="submit">Save changes</button>
            </form>
        </div>
    </div>

    {{-- 4. Badges --}}
    <div class="mt-4">
        @include('partials.badge-shelf')
    </div>
@endsection
