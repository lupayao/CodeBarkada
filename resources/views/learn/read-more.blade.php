{{--
    📖 Read more, at the end of a lesson: this lesson's part of the Competitive Programmer's Handbook,
    and, on an island's last lesson, 🧭 Keep sailing: the island's CSES problems to solve on a real judge.
    Needs $lesson (from CodeBarkadaService::lesson) and $handbookUrl. Links open in a new tab.
--}}
<section id="more" class="mb-4">
    <h2 class="h4 mb-3"><span class="lesson-num">{{ $lesson['sections']['more']['number'] }}</span>{{ $lesson['sections']['more']['title'] }}</h2>
    <div class="card p-3 d-grid gap-3">
        @if ($lesson['read'])
            <div class="resource-link">
                <a class="fw-bold" href="{{ $handbookUrl }}" target="_blank" rel="noopener noreferrer">
                    Competitive Programmer's Handbook<span aria-hidden="true"> ↗</span><span class="visually-hidden"> (opens in a new tab)</span>
                </a>
                <p class="mb-0 mt-1">{!! $lesson['read'] !!}</p>
            </div>
        @endif

        @if ($lesson['island']['isLast'])
            <div class="resource-link">
                <h3 class="h6 mb-1">🧭 Keep sailing after Island {{ $lesson['island']['number'] }}</h3>
                @if ($lesson['island']['practice'])
                    <p class="mb-2">Solve these on CSES, a real online judge that checks your code:</p>
                    <ul class="mb-0">
                        @foreach ($lesson['island']['practice'] as $problem)
                            <li>
                                <a href="{{ $problem['url'] }}" target="_blank" rel="noopener noreferrer">
                                    {{ $problem['name'] }}<span aria-hidden="true"> ↗</span><span class="visually-hidden"> (opens in a new tab)</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-0 text-body-secondary">
                        Judge practice on CSES starts at Island 4: every CSES problem needs loops.
                        Until then, look around the <a href="{{ route('resources') }}">Resources</a> page.
                    </p>
                @endif
            </div>
        @endif
    </div>
</section>
