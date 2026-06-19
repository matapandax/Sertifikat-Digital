<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page }} - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => $page])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">{{ $title }}</p>
                    <h1>{{ $description }}</h1>
                </div>
                <a class="danger-btn" href="{{ route('credentials.index') }}">Browse Credentials</a>
            </section>

            <section class="simple-board">
                @foreach ($items as $item)
                    <article>
                        <strong>{{ $item['title'] }}</strong>
                        <span>{{ $item['meta'] }}</span>
                        <a class="ghost-btn" href="{{ route('credentials.index') }}">Open</a>
                    </article>
                @endforeach
            </section>
        </main>
    </div>
</body>
</html>
