<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Select a Certificate Design</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Designs'])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">Select a Certificate Design</p>
                    <h1>Start from a template, then customize it in the editor</h1>
                </div>
                <div class="head-actions">
                    <a class="ghost-btn" href="{{ route('designs.index') }}">Back</a>
                </div>
            </section>

            <section class="design-grid">
                @foreach ($templates as $template)
                    <article class="design-card">
                        <div class="certificate-preview template-preview {{ $template['border'] ?? 'classic' }}" style="--design-accent: {{ $template['accent'] }}; --preview-text: {{ $template['text'] ?? '#44464d' }}; --preview-muted: {{ $template['muted'] ?? '#8a8d94' }}; background: {{ $template['background'] ?? '#ffffff' }}">
                            @if (($template['border'] ?? 'classic') === 'classic')
                                <span class="ribbon left"></span>
                                <span class="ribbon right"></span>
                            @endif
                            <strong>{{ $template['content']['title'] ?? 'SERTIFIKAT' }}</strong>
                            <p>{{ $template['content']['program'] ?? 'PROGRAM MICRO CREDENTIAL' }}</p>
                            <h2>&lt;SURNAME&gt;</h2>
                            <small>{{ $template['paper'] }}</small>
                        </div>
                        <div class="design-card-body">
                            <strong>{{ $template['name'] }}</strong>
                            <span>{{ $template['paper'] }}</span>
                            <a class="danger-btn" href="{{ route('designs.editor', ['template' => $template['key']]) }}">Use Template</a>
                        </div>
                    </article>
                @endforeach
            </section>
        </main>
    </div>
</body>
</html>
