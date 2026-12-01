{{--
    A member's crew card: codename, track, typing skill, coding skill and badges.
    The numbers come from CodeBarkadaService::crewCard(); this only shows them.
    Use it like: <x-crew-card :member="$member" :card="$card" :download="route('card.download')" />
    (leave out :download to hide the download button)
--}}
@props(['member', 'card', 'download' => null])

<div {{ $attributes->merge(['class' => 'card crew-card p-4']) }}>
    {{-- Who --}}
    <div class="d-flex align-items-center gap-3 mb-4">
        <x-avatar :user="$member" size="72" />
        <div class="min-w-0">
            <div class="kicker">Crew card</div>
            <h2 class="h3 mb-1 text-truncate">{{ $card['codename'] }}</h2>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge tone-sun">{{ $card['track'] }}</span>
                @if ($card['typing']['title'])
                    <span class="small text-body-secondary">Speed title: <b class="text-body">{{ $card['typing']['title'] }}</b></span>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Typing skill --}}
        <div class="col-md-6">
            <div class="crew-skill h-100">
                <div class="d-flex justify-content-between align-items-baseline gap-2">
                    <span class="stat-label">⌨ Typing</span>
                    <b class="crew-level">Level {{ $card['typing']['level'] }}</b>
                </div>
                <div class="small text-body-secondary mb-2">{{ $card['typing']['stage'] }} stage · step {{ $card['typing']['stageStep'] }} of 5</div>
                <div class="stat-bar-track mb-2" role="progressbar" aria-label="Progress through the {{ $card['typing']['stage'] }} stage"
                     aria-valuenow="{{ $card['typing']['stagePercent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="stat-bar-fill" style="width: {{ $card['typing']['stagePercent'] }}%"></div>
                </div>
                <div class="small">
                    @if ($card['typing']['bestWpm'] !== null)
                        Best <b>{{ $card['typing']['bestWpm'] }} WPM</b> · {{ $card['typing']['bestAccuracy'] }}% accuracy
                    @else
                        No ranked typing test yet
                    @endif
                </div>
            </div>
        </div>

        {{-- Coding skill: rank and the islands cleared --}}
        <div class="col-md-6">
            <div class="crew-skill h-100">
                <div class="d-flex justify-content-between align-items-baseline gap-2">
                    <span class="stat-label">💻 Coding</span>
                    <b class="crew-level">{{ $card['coding']['rank']['name'] }}</b>
                </div>
                <div class="small text-body-secondary mb-2">
                    {{ $card['coding']['rank']['english'] }} · {{ $card['coding']['lessonsDone'] }} of {{ $card['coding']['lessonsTotal'] }} lessons
                </div>
                <ol class="crew-islands mb-2" aria-label="{{ $card['coding']['islandsCleared'] }} of {{ count($card['coding']['islands']) }} islands cleared">
                    @foreach ($card['coding']['islands'] as $island)
                        <li class="crew-dot crew-dot-{{ $island['state'] }}" title="Island {{ $island['number'] }}"></li>
                    @endforeach
                </ol>
                <div class="small">
                    @if ($card['coding']['rank']['next'])
                        Clear {{ $card['coding']['rank']['next']['islands'] }} islands to become <b>{{ $card['coding']['rank']['next']['name'] }}</b>
                    @else
                        Highest rank reached!
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Badges, and the download button --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="stat-label me-1">{{ $card['badges']['count'] }} {{ Str::plural('badge', $card['badges']['count']) }}</span>
            @foreach ($card['badges']['recent'] as $badge)
                <span class="d-inline-flex align-items-center gap-1 small">
                    <x-medal :badge="$badge" size="24" /> {{ $badge['name'] }}
                </span>
            @endforeach
        </div>
        @if ($download)
            <a class="btn btn-primary btn-sm" href="{{ $download }}" download>⬇ Download card</a>
        @endif
    </div>
</div>
