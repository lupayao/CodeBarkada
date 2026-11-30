@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
    <div class="mb-4">
        <span class="kicker">First sign-in</span>
        <h1 class="mt-2">Welcome to the barkada!</h1>
        <p class="text-body-secondary">Pick a codename, a learning track and a coder bot, and fill in your personal details. You can change these later in Profile.</p>
    </div>

    <form method="POST" action="{{ route('welcome.update') }}" novalidate>
        @csrf
        @method('PUT')

        {{-- Codename, track and coder bot (shared with the Profile page) --}}
        @include('partials.profile-fields')

        {{-- Birthday, sex and address (only you and the adviser can see these) --}}
        <div class="card p-4 mb-4">
            <h2 class="h4 mb-1">Personal details</h2>
            <p class="small text-body-secondary">Only you and the club adviser can see these.</p>
            @include('partials.personal-fields')
        </div>

        <button class="btn btn-primary btn-lg" type="submit">Save and open the hub</button>
    </form>
@endsection
