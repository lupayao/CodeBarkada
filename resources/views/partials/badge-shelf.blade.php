{{--
    A member's badges: earned ones, then the next goal in each family.
    Needs: $shelf from CodeBarkadaService::badgeShelf(). Used on the Profile page and the adviser's Manage page.
--}}
<div class="card p-4">
    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0">Badges ({{ $shelf['earned']->count() }})</h2>
        @if ($shelf['title'])
            <span class="small text-body-secondary">Title: <b class="text-body">{{ $shelf['title'] }}</b></span>
        @endif
    </div>

    @if ($shelf['earned']->isEmpty())
        <p class="text-body-secondary">No badges yet. Finish typing tests to earn your first one!</p>
    @else
        <ul class="list-unstyled row g-3 mb-4">
            @foreach ($shelf['earned'] as $badge)
                <li class="col-sm-6 col-xl-4 d-flex align-items-center gap-3">
                    <x-medal :badge="$badge" />
                    <span class="min-w-0">
                        <b class="d-block">{{ $badge['fullName'] }}</b>
                        <span class="small text-body-secondary d-block">{{ $badge['detail'] }}</span>
                        <span class="small text-body-secondary">Earned {{ $badge['earnedAt']->format('M j, Y') }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif

    <h3 class="h6">Next goals</h3>
    <ul class="list-unstyled row g-3 mb-0">
        @foreach ($shelf['next'] as $goal)
            <li class="col-sm-6 col-xl-4 d-flex align-items-center gap-3">
                <x-medal :badge="$goal" locked />
                <span class="flex-grow-1 min-w-0">
                    <b class="d-block">{{ $goal['fullName'] }}</b>
                    <span class="small text-body-secondary d-block">{{ $goal['detail'] }}</span>
                    <x-stat-bar :label="$goal['unit']" :count="$goal['current'].' / '.$goal['goal']" :percent="$goal['percent']" />
                </span>
            </li>
        @endforeach
    </ul>
</div>
