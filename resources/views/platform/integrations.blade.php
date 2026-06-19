<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Integrations - E-Certificate</title>
    @include('partials.assets')
</head>
<body>
    <div class="app-shell">
        @include('partials.topbar', ['activePage' => 'Integrations'])

        <main class="workspace">
            <section class="page-head">
                <div>
                    <p class="section-kicker">Integrations</p>
                    <h1>Connect certificate issuing, sharing, and event delivery</h1>
                </div>
                <a class="ghost-btn" href="{{ route('credentials.create') }}">Create Credentials</a>
            </section>

            @if (session('status'))
                <p class="status-message">{{ session('status') }}</p>
            @endif

            @if (session('integration_error'))
                <p class="error-message">{{ session('integration_error') }}</p>
            @endif

            @if ($errors->any())
                <div class="error-message">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="integration-grid">
                @foreach ($integrations as $integration)
                    <article class="integration-card">
                        <header>
                            <div>
                                <strong>{{ $integration->name }}</strong>
                                <span class="{{ $integration->status === 'enabled' ? 'connected' : '' }}">
                                    {{ $integration->status === 'enabled' ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                            <form action="{{ route('integrations.test', $integration) }}" method="POST">
                                @csrf
                                <button class="ghost-btn" type="submit">Test</button>
                            </form>
                        </header>

                        <form class="integration-form" action="{{ route('integrations.update', $integration) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <label class="toggle-row">
                                <input name="status" value="enabled" type="checkbox" @checked($integration->status === 'enabled')>
                                Enable integration
                            </label>

                            @if ($integration->key === 'openedx')
                                <label>Open edX Base URL
                                    <input name="settings[base_url]" value="{{ $integration->settings['base_url'] ?? '' }}" placeholder="https://lms.example.edu">
                                </label>
                                <label>Client ID
                                    <input name="settings[client_id]" value="{{ $integration->settings['client_id'] ?? '' }}" placeholder="certificate-service">
                                </label>
                                <label>Client Secret
                                    <input name="settings[client_secret]" value="{{ $integration->settings['client_secret'] ?? '' }}" placeholder="secret-token">
                                </label>
                                <label class="toggle-row">
                                    <input name="settings[auto_issue]" value="1" type="checkbox" @checked($integration->settings['auto_issue'] ?? false)>
                                    Auto issue credential from Open edX completion data
                                </label>
                            @endif

                            @if ($integration->key === 'linkedin')
                                <label>Organization ID
                                    <input name="settings[organization_id]" value="{{ $integration->settings['organization_id'] ?? '' }}" placeholder="123456">
                                </label>
                                <label class="toggle-row">
                                    <input name="settings[share_enabled]" value="1" type="checkbox" @checked($integration->settings['share_enabled'] ?? false)>
                                    Enable LinkedIn profile sharing
                                </label>
                            @endif

                            @if ($integration->key === 'webhook')
                                <label>Endpoint URL
                                    <input name="settings[endpoint_url]" value="{{ $integration->settings['endpoint_url'] ?? '' }}" placeholder="https://example.com/webhook">
                                </label>
                                <label>Signing Secret
                                    <input name="settings[secret]" value="{{ $integration->settings['secret'] ?? '' }}" placeholder="secret-token">
                                </label>
                                <label>Events
                                    <input name="settings[events]" value="{{ implode(',', $integration->settings['events'] ?? ['credential.issued']) }}" placeholder="credential.issued,credential.revoked">
                                </label>
                            @endif

                            @if ($integration->last_tested_at)
                                <p class="integration-test-result">
                                    Last test {{ $integration->last_tested_at->format('M j, Y H:i') }}:
                                    {{ $integration->last_test_result }}
                                </p>
                            @endif

                            <button class="danger-btn" type="submit">Save {{ $integration->name }}</button>
                        </form>
                    </article>
                @endforeach
            </section>
        </main>
    </div>
</body>
</html>
