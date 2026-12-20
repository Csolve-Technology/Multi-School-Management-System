<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Education inbox · {{ $school === null ? 'City office' : 'School ' . $school }}</title>
    <style>
        {{ cityBrandCss() }}
        * { box-sizing: border-box; }
        body { margin: 0; color: var(--aio-ink); background: var(--aio-surface); font: 1rem/1.5 "IBM Plex Sans", "Segoe UI", system-ui, sans-serif; }
        main { width: min(58rem, 100% - 2rem); margin: 2.5rem auto; overflow-wrap: anywhere; }
        header, nav, .actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
        header, nav { justify-content: space-between; }
        header { margin-bottom: 1.5rem; }
        h1, p { margin: 0; }
        h1 { color: var(--aio-navy-deep); font-size: clamp(1.6rem, 4vw, 2rem); }
        a, button { color: var(--aio-navy); font-weight: 600; }
        a { text-underline-offset: .2em; padding: .625rem 0; }
        a:hover { color: var(--aio-teal); }
        :focus-visible { outline: 3px solid var(--aio-blue); outline-offset: 3px; }
        details, .message { background: var(--aio-white); border: 1px solid var(--aio-line); border-radius: var(--aio-radius); margin-bottom: .875rem; }
        details[open] { box-shadow: var(--aio-shadow); }
        summary { display: grid; grid-template-columns: 1fr auto auto; align-items: center; gap: 1rem; padding: 1.25rem; cursor: pointer; border-radius: inherit; }
        summary::-webkit-details-marker { display: none; }
        summary:hover { background: var(--aio-blue-soft); }
        summary::after { content: ""; border: solid var(--aio-navy); border-width: 0 2px 2px 0; width: .5rem; height: .5rem; transform: rotate(45deg); }
        details[open] summary::after { transform: rotate(225deg); }
        strong { display: block; font-size: 1.125rem; margin: .2rem 0; }
        small, nav { color: var(--aio-muted); font-size: .9rem; }
        .status { padding: .25rem .75rem; border-radius: 1rem; color: var(--aio-navy); background: var(--aio-blue-soft); font-size: .875rem; font-weight: 600; }
        [data-status="In progress"] { color: #754400; background: var(--aio-gold-soft); }
        [data-status="Acknowledged"] { color: var(--aio-ink); background: var(--aio-surface); }
        [data-status="Completed"], .success { color: var(--aio-teal); background: var(--aio-teal-soft); }
        .message { padding: 1rem 1.25rem; }
        .error { color: #862525; background: #fff1ee; }
        .body { padding: 0 1.25rem 1.25rem; }
        .body p { white-space: pre-wrap; }
        .latest, form { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--aio-line); }
        label { display: block; font-weight: 600; }
        textarea, button { font: inherit; border: 1px solid var(--aio-blue); border-radius: .5rem; }
        textarea { display: block; width: 100%; resize: vertical; padding: .75rem; margin: .5rem 0 1rem; color: inherit; border-color: var(--aio-muted); }
        button { padding: .625rem 1rem; background: var(--aio-white); cursor: pointer; font-weight: 600; }
        button:first-child { color: var(--aio-white); background: var(--aio-blue); }
        button:hover { color: var(--aio-white); background: var(--aio-navy-deep); }
        nav { margin-top: 1.5rem; }
        @media (max-width: 36rem) {
            main { margin: 1rem auto; }
            summary { padding: 1rem; grid-template-columns: 1fr auto; gap: .75rem; }
            summary::after { grid-column: 2; grid-row: 1; }
            .status { justify-self: start; }
            .body { padding: 0 1rem 1rem; }
            button { width: 100%; }
        }
    </style>
</head>
<body>
<main>
    <header>
        <div>
            <small>{{ $school === null ? 'City education office' : 'School ' . $school }}</small>
            <h1>Education inbox</h1>
        </div>
        <a href="{{ url('/admin-dashboard') }}">Back to dashboard</a>
    </header>

    @if (session('inbox_error'))
        <p class="message error" role="alert">{{ session('inbox_error') }}</p>
    @elseif (session('inbox_success'))
        <p class="message success" role="status">{{ session('inbox_success') }}</p>
    @endif

    @forelse ($items as $item)
        <details id="item-{{ $item['id'] }}" @if (session('inbox_item') === $item['id']) open @endif>
            <summary>
                <span>
                    <small>{{ $item['kind'] }} · {{ $item['year'] }} · Version {{ $item['version'] }}</small>
                    <strong>{{ $item['title'] }}</strong>
                    <small>{{ $item['school'] === null ? 'City office' : 'School ' . $item['school'] }} · Received {{ $item['received_at'] }} UTC</small>
                </span>
                <span class="status" data-status="{{ $item['status'] }}">{{ $item['status'] }}</span>
            </summary>
            <div class="body">
                <p>{{ $item['body'] }}</p>
                @if ($item['note'] !== null && $item['note'] !== '')
                    <div class="latest">
                        <small>Latest note</small>
                        <p>{{ $item['note'] }}</p>
                    </div>
                @endif
                @if ($item['status'] !== 'Completed')
                    <form method="post" action="{{ route($school === null ? 'education-inbox.office' : 'education-inbox.school', ['id' => $item['id'], 'page' => $page]) }}">
                        @csrf
                        <label for="note-{{ $item['id'] }}">Status note</label>
                        <small id="hint-{{ $item['id'] }}">Required for progress and completion. Up to {{ $noteLimit }} characters. Status updates do not change marks or counts.</small>
                        <textarea id="note-{{ $item['id'] }}" name="note" rows="3" required maxlength="{{ $noteLimit }}" aria-describedby="hint-{{ $item['id'] }}"></textarea>
                        <div class="actions">
                            @if ($item['status'] === 'Received')
                                <button type="submit" name="status" value="Acknowledged" formnovalidate>Acknowledge</button>
                            @endif
                            <button type="submit" name="status" value="In progress">Send progress</button>
                            <button type="submit" name="status" value="Completed">Mark completed</button>
                        </div>
                    </form>
                @endif
            </div>
        </details>
    @empty
        <p class="message">{{ $page === 1 ? 'No items have been routed to this inbox yet.' : 'No more items on this page.' }}</p>
    @endforelse

    @if ($page > 1 || $more)
        <nav aria-label="Inbox pages">
            @if ($page > 1)
                <a rel="prev" href="{{ route('education-inbox', ['page' => $page - 1]) }}">Previous</a>
            @endif
            <span>Page {{ $page }}</span>
            @if ($more)
                <a rel="next" href="{{ route('education-inbox', ['page' => $page + 1]) }}">Next</a>
            @endif
        </nav>
    @endif
</main>
</body>
</html>
