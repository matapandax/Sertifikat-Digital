<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Collections - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Collections'])

        <main class="collections-workspace">
            <section class="collections-head">
                <div class="collections-title">
                    <span class="collections-title-icon" aria-hidden="true">
                        <img src="{{ asset('flow-assets/structure.png') }}" alt="">
                    </span>
                    <h1>Collections</h1>
                </div>
                <div class="collections-actions">
                    <p>Created Collections <strong>{{ $total }}</strong> / 3 <span>ⓘ</span></p>
                    <a class="ghost-btn" href="{{ route('credentials.index') }}">View Public Collections ↗</a>
                    <a class="danger-btn" href="{{ route('credentials.create') }}">Create Collection ⌄</a>
                </div>
            </section>

            <nav class="collections-tabs" aria-label="Collection views">
                <a class="active" href="{{ route('collections.index') }}">Collections</a>
                <a href="{{ route('pathways.index') }}">Linked Collections</a>
            </nav>

            <section class="collection-filters" aria-label="Collection filters">
                <label class="collection-search">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="6"/>
                        <path d="m16 16 4 4"/>
                    </svg>
                    <input type="search" placeholder="Search collections..." />
                </label>
                <button type="button">Status⌄</button>
                <button type="button"><img src="{{ asset('flow-assets/sort.png') }}" alt="" aria-hidden="true"> Type⌄</button>
            </section>

            <section class="collection-list-meta">
                <p>Viewing 1 - {{ $total }} of {{ $total }} Collections</p>
                <div>
                    <span>Page 1 of 1</span>
                    <button type="button" aria-label="Previous page">‹</button>
                    <button type="button" aria-label="Next page">›</button>
                </div>
            </section>

            <section class="collections-table" aria-label="Collections table">
                <div class="collections-table-head">
                    <span>Collection Name</span>
                    <span>Status</span>
                    <span>Last Updated</span>
                    <span></span>
                </div>

                @foreach ($collections as $collection)
                    <article class="collection-row">
                        <div class="collection-name-cell">
                            <img class="collection-thumb" src="{{ asset('flow-assets/'.$collection['thumbnail']) }}" alt="" aria-hidden="true">
                            <div>
                                <strong>{{ $collection['name'] }}</strong>
                                <small>{{ $collection['type'] }} - {{ $collection['credentials'] }} credentials - {{ $collection['groups'] }} groups - {{ $collection['milestones'] }} milestones</small>
                            </div>
                        </div>
                        <span class="collection-status {{ $collection['status'] === 'Published' ? 'published' : 'draft' }}">{{ $collection['status'] }}</span>
                        <span class="collection-updated">{{ $collection['status'] === 'Published' ? 'Published' : 'Updated' }}: {{ $collection['updated'] }}</span>
                        <div class="collection-row-actions">
                            <a class="ghost-btn" href="{{ route('credentials.index') }}">Open</a>
                            <button type="button" aria-label="More collection actions">⋮</button>
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="collection-list-meta bottom">
                <p>Viewing 1 - {{ $total }} of {{ $total }} Collections</p>
                <div>
                    <span>Page 1 of 1</span>
                    <button type="button" aria-label="Previous page">‹</button>
                    <button type="button" aria-label="Next page">›</button>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
