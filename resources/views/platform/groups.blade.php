<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Groups - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Groups'])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">Groups</p>
                    <h1>Browse course groups and credential volume</h1>
                </div>
                <a class="danger-btn" href="{{ route('credentials.index') }}">Create Credentials</a>
            </section>

            <section class="data-panel">
                <table>
                    <thead>
                        <tr>
                            <th>Group ID</th>
                            <th>Group Identifier</th>
                            <th>Group Name</th>
                            <th>Credentials</th>
                            <th>Updated</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            <tr>
                                <td>{{ $group->external_id }}</td>
                                <td><a class="course-link" href="{{ route('credentials.index', ['group' => $group->id]) }}">{{ $group->identifier }}</a></td>
                                <td>{{ $group->name }}</td>
                                <td>{{ $group->credentials_count }}</td>
                                <td>{{ $group->last_synced_at?->format('M j, Y') ?? 'Not synced' }}</td>
                                <td><a class="ghost-btn" href="{{ route('credentials.index', ['group' => $group->id]) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>
