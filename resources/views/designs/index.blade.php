<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Designs - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Designs'])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">Designs</p>
                    <h1>Create and manage reusable certificate designs</h1>
                </div>
                <div class="head-actions">
                    <a class="danger-btn" href="{{ route('designs.create') }}">Create Design</a>
                </div>
            </section>

            @if (session('status'))
                <p class="status-message">{{ session('status') }}</p>
            @endif

            <section class="design-grid">
                @foreach ($designs as $design)
                    <article class="design-card">
                        <div class="certificate-preview template-preview {{ $design->settings['border'] ?? 'classic' }}" style="--design-accent: {{ $design->settings['accent'] ?? '#ed1c2a' }}; --preview-text: {{ $design->settings['text'] ?? '#44464d' }}; --preview-muted: {{ $design->settings['muted'] ?? '#8a8d94' }}; background: {{ $design->settings['background'] ?? '#ffffff' }}">
                            @if (($design->settings['border'] ?? 'classic') === 'classic')
                                <span class="ribbon left"></span>
                                <span class="ribbon right"></span>
                            @endif
                            <strong>{{ $design->settings['content']['title'] ?? 'SERTIFIKAT' }}</strong>
                            <p>{{ $design->settings['content']['recipient_label'] ?? 'Diberikan kepada' }}</p>
                            <h2>{{ $design->settings['content']['recipient_name'] ?? '<SURNAME>' }}</h2>
                            <small>{{ $design->paper_size }} {{ $design->orientation }}</small>
                        </div>
                        <div class="design-card-body">
                            <strong>{{ $design->name }}</strong>
                            <span>{{ $design->template_key }} · updated {{ $design->updated_at->format('M j, Y') }}</span>
                            <div class="design-card-actions">
                                <a class="ghost-btn" href="{{ route('designs.edit', $design) }}">Edit Design</a>
                                <form action="{{ route('designs.destroy', $design) }}" method="POST" onsubmit="return confirm('Delete this certificate design?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="soft-danger-btn" type="submit">Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        </main>
    </div>
</body>
</html>
